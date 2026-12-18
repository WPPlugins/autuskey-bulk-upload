<?php
/** Private, persistent workspaces. All reads and writes are scoped to the current user. */
if ( ! defined( 'ABSPATH' ) ) exit;

function atbu_batch_prefix() {
    return '_atbu_batch_' . get_current_blog_id() . '_';
}

function atbu_batch_key( $id ) {
    if ( ! is_string( $id ) || ! preg_match( '/^[a-f0-9-]{36}$/D', $id ) ) {
        throw new InvalidArgumentException( __( 'Invalid batch ID.', 'autuskey-bulk-upload' ) );
    }
    return atbu_batch_prefix() . $id;
}

/** Incomplete rows are allowed in workspaces; product validation happens before creation. */
function atbu_workspace_rows( $json ) {
    if ( ! is_string( $json ) || strlen( $json ) > 2 * 1024 * 1024 ) throw new InvalidArgumentException( __( 'Batch data is too large.', 'autuskey-bulk-upload' ) );
    $rows = json_decode( $json, true );
    if ( ! is_array( $rows ) || ! count( $rows ) || count( $rows ) > 100 || array_keys( $rows ) !== range( 0, count( $rows ) - 1 ) ) throw new InvalidArgumentException( __( 'A batch must contain between 1 and 100 products.', 'autuskey-bulk-upload' ) );
    $clean = array();
    foreach ( $rows as $row ) {
        if ( ! is_array( $row ) ) throw new InvalidArgumentException( __( 'Invalid product data.', 'autuskey-bulk-upload' ) );
        $item = array();
        foreach ( array( 'prod_name', 'prod_price', 'prod_desc', 'prod_sku', 'prod_stock', 'prod_discount', 'category', 'prod_shipping', 'featured' ) as $field ) {
            if ( isset( $row[$field] ) && ! is_string( $row[$field] ) ) throw new InvalidArgumentException( __( 'Invalid product data.', 'autuskey-bulk-upload' ) );
            $value = isset( $row[$field] ) ? $row[$field] : '';
            $item[$field] = 'prod_desc' === $field ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
        }
        $images = isset( $row['images'] ) ? $row['images'] : array();
        if ( ! is_array( $images ) || count( $images ) > 100 || count( array_filter( $images, 'is_string' ) ) !== count( $images ) ) throw new InvalidArgumentException( __( 'Invalid image data.', 'autuskey-bulk-upload' ) );
        $item['images'] = array_values( array_map( 'sanitize_text_field', $images ) );
        $clean[] = $item;
    }
    return $clean;
}

function atbu_workspace_list() {
    $batches = array();
    foreach ( get_user_meta( get_current_user_id() ) as $key => $values ) {
        if ( 0 !== strpos( $key, atbu_batch_prefix() ) ) continue;
        $batch = get_user_meta( get_current_user_id(), $key, true );
        if ( ! is_array( $batch ) || 'editing' !== $batch['state'] ) continue;
        $batches[] = array( 'id' => substr( $key, strlen( atbu_batch_prefix() ) ), 'name' => $batch['name'], 'updated' => $batch['updated'], 'count' => count( $batch['rows'] ) );
    }
    usort( $batches, function ( $a, $b ) { return $b['updated'] <=> $a['updated']; } );
    return $batches;
}

add_action( 'wp_ajax_atbu_workspace', function () {
    if ( ! atbu_can_upload() || ! class_exists( 'WC_Product_Simple' ) ) wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autuskey-bulk-upload' ) ), 403 );
    check_ajax_referer( 'atbu_workspace', 'nonce' );
    $data = wp_unslash( $_POST );
    try {
        $op = isset( $data['operation'] ) && is_string( $data['operation'] ) ? $data['operation'] : '';
        if ( 'list' === $op ) wp_send_json_success( atbu_workspace_list() );
        if ( 'validate' === $op ) {
            $rows = atbu_workspace_rows( isset( $data['rows'] ) ? $data['rows'] : '' );
            $status = isset( $data['status'] ) && is_string( $data['status'] ) ? $data['status'] : 'draft';
            $result = atbu_save_rows( $rows, $status, true );
            wp_send_json_success( array( 'errors' => $result['row_errors'] ) );
        }
        $key = atbu_batch_key( isset( $data['id'] ) ? $data['id'] : '' );
        $old = get_user_meta( get_current_user_id(), $key, true );
        if ( 'load' === $op ) {
            if ( ! is_array( $old ) || 'editing' !== $old['state'] ) throw new InvalidArgumentException( __( 'This saved batch is unavailable.', 'autuskey-bulk-upload' ) );
            wp_send_json_success( $old );
        }
        if ( ! in_array( $op, array( 'save', 'delete' ), true ) ) throw new InvalidArgumentException( __( 'Invalid operation.', 'autuskey-bulk-upload' ) );
        $revision = isset( $data['revision'] ) && is_string( $data['revision'] ) && ctype_digit( $data['revision'] ) ? (int) $data['revision'] : -1;
        if ( ( is_array( $old ) && ( 'editing' !== $old['state'] || $old['revision'] !== $revision ) ) || ( ! is_array( $old ) && 0 !== $revision ) ) {
            wp_send_json_error( array( 'message' => __( 'This batch changed in another tab. Reload it before making more changes.', 'autuskey-bulk-upload' ), 'conflict' => true ), 409 );
        }
        if ( 'delete' === $op ) {
            // Keep a small tombstone so a stale autosave cannot recreate a deleted batch.
            if ( is_array( $old ) ) {
                $deleted = array( 'state' => 'deleted', 'revision' => $revision + 1 );
                if ( ! update_user_meta( get_current_user_id(), $key, wp_slash( $deleted ), $old ) ) throw new RuntimeException( __( 'Could not delete the batch. Reload and try again.', 'autuskey-bulk-upload' ) );
            }
            wp_send_json_success();
        }
        if ( ! is_array( $old ) && count( atbu_workspace_list() ) >= 20 ) throw new InvalidArgumentException( __( 'You can keep 20 unfinished batches. Delete or finish a batch first.', 'autuskey-bulk-upload' ) );
        $status = isset( $data['status'] ) && is_string( $data['status'] ) ? $data['status'] : 'draft';
        if ( ! in_array( $status, array( 'draft', 'publish' ), true ) || ( 'publish' === $status && ! current_user_can( 'publish_products' ) ) ) throw new InvalidArgumentException( __( 'You cannot use this product status.', 'autuskey-bulk-upload' ) );
        $name = isset( $data['name'] ) && is_string( $data['name'] ) ? sanitize_text_field( $data['name'] ) : '';
        preg_match( '/^.{0,150}/us', $name, $name_match );
        $batch = array(
            'name' => isset( $name_match[0] ) ? $name_match[0] : '',
            'rows' => atbu_workspace_rows( isset( $data['rows'] ) ? $data['rows'] : '' ),
            'status' => $status, 'revision' => $revision + 1, 'updated' => time(), 'state' => 'editing',
        );
        $saved = is_array( $old ) ? update_user_meta( get_current_user_id(), $key, wp_slash( $batch ), $old ) : add_user_meta( get_current_user_id(), $key, wp_slash( $batch ), true );
        if ( ! $saved ) wp_send_json_error( array( 'message' => __( 'The batch could not be saved. Reload it to check for changes.', 'autuskey-bulk-upload' ), 'conflict' => true ), 409 );
        wp_send_json_success( array( 'revision' => $batch['revision'], 'updated' => $batch['updated'] ) );
    } catch ( Exception $e ) {
        wp_send_json_error( array( 'message' => $e->getMessage() ), 400 );
    }
} );
