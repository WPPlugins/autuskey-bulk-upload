<?php
/**
 * Plugin Name: Autuskey Bulk Upload – WooCommerce Product Import & Bulk Upload Tool
 * Description: Upload multiple products from a single page in WooCommerce. The fastest, easiest way to bulk import simple products and manage your store efficiently — no CSV required!
 * Version: 1.1.0
 * Author: Autuskey
 * Author URI: http://autuskey.com
 * Text Domain: autuskey-bulk-upload
 * Requires at least: 6.5
 * Requires Plugins: woocommerce
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) exit;
define( 'ATBU_VERSION', '1.1.0' );

function atbu_can_upload() {
    return current_user_can( 'edit_products' );
}

add_action( 'admin_notices', function () {
    if ( current_user_can( 'manage_options' ) && ! class_exists( 'WC_Product_Simple' ) ) {
        echo '<div class="notice notice-error"><p>' . esc_html__( 'Autuskey Bulk Upload requires WooCommerce to be active.', 'autuskey-bulk-upload' ) . '</p></div>';
    }
} );

add_action( 'admin_menu', function () {
    if ( ! class_exists( 'WC_Product_Simple' ) || ! atbu_can_upload() ) return;
    add_menu_page( __( 'Bulk Product Uploader', 'autuskey-bulk-upload' ), __( 'Bulk Product Uploader', 'autuskey-bulk-upload' ), 'edit_products', 'bulk-uploader', function () {
        if ( ! atbu_can_upload() ) wp_die( esc_html__( 'Permission denied.', 'autuskey-bulk-upload' ) );
        include __DIR__ . '/bulk-uploader.php';
    }, 'dashicons-upload' );
    add_submenu_page( 'bulk-uploader', __( 'Settings', 'autuskey-bulk-upload' ), __( 'Bulk Upload Settings', 'autuskey-bulk-upload' ), 'manage_options', 'bulk-uploader-settings', function () {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Permission denied.', 'autuskey-bulk-upload' ) );
        include __DIR__ . '/bulk-uploader-settings.php';
    } );
} );

/** Read only results belonging to this user and this submission. */
function atbu_result() {
    static $result;
    if ( isset( $result ) ) return $result;
    $key = isset( $_GET['atbu_result'] ) && is_string( $_GET['atbu_result'] ) ? sanitize_key( wp_unslash( $_GET['atbu_result'] ) ) : '';
    $result = $key ? get_transient( 'atbu_' . get_current_user_id() . '_' . $key ) : false;
    return is_array( $result ) ? $result : array();
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
    if ( 'toplevel_page_bulk-uploader' !== $hook || ! class_exists( 'WC_Product_Simple' ) || ! atbu_can_upload() ) return;
    wp_enqueue_media();
    wp_enqueue_style( 'bulk_upload_css', plugins_url( 'css/bulk-upload.css', __FILE__ ), array(), ATBU_VERSION );
    wp_enqueue_script( 'bulk_upload_js', plugins_url( 'js/bulk-upload.js', __FILE__ ), array( 'jquery' ), ATBU_VERSION, true );
    $result = atbu_result();
    wp_localize_script( 'bulk_upload_js', 'atbu', array(
        'messages' => array(
            'unavailable' => __( 'Saved value (review required)', 'autuskey-bulk-upload' ),
            'requestFailed' => __( 'The request failed. Your changes are not saved. Check your connection and try again.', 'autuskey-bulk-upload' ),
            'chooseBatch' => __( 'Choose a batch', 'autuskey-bulk-upload' ),
            'untitled' => __( 'Untitled batch', 'autuskey-bulk-upload' ),
            'conflict' => __( 'This batch changed in another tab. Resume the saved batch or start a new batch.', 'autuskey-bulk-upload' ),
            'savingBatch' => __( 'Saving batch…', 'autuskey-bulk-upload' ),
            'batchSaved' => __( 'Batch saved at', 'autuskey-bulk-upload' ),
            'unsaved' => __( 'Unsaved changes…', 'autuskey-bulk-upload' ),
            'selected' => __( 'selected', 'autuskey-bulk-upload' ),
            'checking' => __( 'Checking products…', 'autuskey-bulk-upload' ),
            'correctErrors' => __( 'Correct the highlighted fields, then review again.', 'autuskey-bulk-upload' ),
            'reviewPublish' => __( 'products will be published and visible to customers immediately.', 'autuskey-bulk-upload' ),
            'reviewDraft' => __( 'products will be created as drafts for review.', 'autuskey-bulk-upload' ),
            'publishProducts' => __( 'Publish products', 'autuskey-bulk-upload' ),
            'createDrafts' => __( 'Create draft products', 'autuskey-bulk-upload' ),
            'discardChanges' => __( 'Discard your unsaved changes in this tab?', 'autuskey-bulk-upload' ),
            'batchLoaded' => __( 'Saved batch restored.', 'autuskey-bulk-upload' ),
            'newBatch' => __( 'New batch ready.', 'autuskey-bulk-upload' ),
            'deleteBatch' => __( 'Delete this saved batch? Any unsaved edits to this batch in this tab will also be discarded. Products already created are unaffected.', 'autuskey-bulk-upload' ),
            'batchDeleted' => __( 'Saved batch deleted.', 'autuskey-bulk-upload' ),
            'category' => __( 'Category', 'autuskey-bulk-upload' ),
            'shipping' => __( 'Shipping class', 'autuskey-bulk-upload' ),
            'discount' => __( 'Discount (%)', 'autuskey-bulk-upload' ),
            'stock' => __( 'Stock (blank disables stock management)', 'autuskey-bulk-upload' ),
            'selectFields' => __( 'Select products and check at least one field to apply.', 'autuskey-bulk-upload' ),
            'updated' => __( 'products updated in this batch.', 'autuskey-bulk-upload' ),
        ),
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce' => wp_create_nonce( 'atbu_workspace' ),
        'status' => isset( $result['status'] ) ? $result['status'] : 'draft',
        'batchName' => isset( $result['batch_name'] ) ? $result['batch_name'] : '',
        'batchId' => ! empty( $result['retry'] ) && isset( $result['batch_id'] ) ? $result['batch_id'] : '',
        'revision' => ! empty( $result['retry'] ) && isset( $result['revision'] ) ? $result['revision'] : 0,
        'rowErrors' => isset( $result['row_errors'] ) ? $result['row_errors'] : array(),
        'decimals' => wc_get_price_decimals(),
        'currency' => get_woocommerce_currency(),
        'retry' => isset( $result['retry'] ) ? $result['retry'] : array(),
        'product' => __( 'Product', 'autuskey-bulk-upload' ),
        'save' => __( 'Review All Products', 'autuskey-bulk-upload' ),
        'saving' => __( 'Saving…', 'autuskey-bulk-upload' ),
        'invalid' => __( 'Please check the required fields and prices.', 'autuskey-bulk-upload' ),
        'images' => __( 'Choose product images', 'autuskey-bulk-upload' ),
        'featured' => __( 'Use as featured image', 'autuskey-bulk-upload' ),
        'remove' => __( 'Remove image', 'autuskey-bulk-upload' ),
    ) );
} );

/** Validate raw decimal input before WooCommerce normalizes it. */
function atbu_decimal( $value ) {
    $value = trim( $value );
    if ( ! preg_match( '/^\d+(?:[.,]\d+)?$/D', $value ) ) {
        throw new InvalidArgumentException( __( 'Enter a valid non-negative price.', 'autuskey-bulk-upload' ) );
    }
    $value = str_replace( ',', '.', $value );
    if ( ! is_finite( (float) $value ) ) throw new InvalidArgumentException( __( 'Price is too large.', 'autuskey-bulk-upload' ) );
    return wc_format_decimal( $value, wc_get_price_decimals() );
}

function atbu_term_id( $value, $taxonomy ) {
    if ( '' === $value || '0' === $value ) return 0;
    if ( ! ctype_digit( $value ) || ! get_term_by( 'id', (int) $value, $taxonomy ) ) {
        throw new InvalidArgumentException( __( 'The selected category or shipping class no longer exists.', 'autuskey-bulk-upload' ) );
    }
    return (int) $value;
}

/** Validate every row before writing; report save failures individually. */
function atbu_save_rows( $rows, $status = 'publish', $validate_only = false ) {
    $result = array( 'saved' => 0, 'errors' => array(), 'retry' => array(), 'row_errors' => array(), 'status' => $status );
    $prepared = array();
    $skus = array();
    foreach ( $rows as $index => $row ) {
        $field = 'prod_name';
        try {
            if ( ! in_array( $status, array( 'draft', 'publish' ), true ) || ( 'publish' === $status && ! current_user_can( 'publish_products' ) ) ) {
                throw new InvalidArgumentException( __( 'You cannot use this product status.', 'autuskey-bulk-upload' ) );
            }
            $name = trim( $row['prod_name'] );
            if ( '' === $name ) throw new InvalidArgumentException( __( 'Product name is required.', 'autuskey-bulk-upload' ) );
            $field = 'prod_price';
            $price = atbu_decimal( $row['prod_price'] );
            $field = 'prod_discount';
            $discount = $row['prod_discount'];
            if ( '' === $discount ) $discount = '0';
            if ( ! is_numeric( $discount ) || ! is_finite( (float) $discount ) || $discount < 0 || $discount > 100 ) {
                throw new InvalidArgumentException( __( 'Discount must be between 0 and 100.', 'autuskey-bulk-upload' ) );
            }
            $sale = (float) $discount > 0 ? wc_format_decimal( (float) $price * ( 1 - (float) $discount / 100 ), wc_get_price_decimals() ) : '';
            $field = 'prod_sku';
            $sku = trim( $row['prod_sku'] );
            $sku_key = strtolower( $sku );
            if ( '' !== $sku && ( isset( $skus[$sku_key] ) || wc_get_product_id_by_sku( $sku ) ) ) {
                throw new InvalidArgumentException( __( 'SKU already exists or is repeated in this batch.', 'autuskey-bulk-upload' ) );
            }
            if ( '' !== $sku ) $skus[$sku_key] = true;
            $field = 'prod_stock';
            $stock = $row['prod_stock'];
            if ( '' !== $stock && ( ! ctype_digit( $stock ) || (float) $stock > PHP_INT_MAX ) ) {
                throw new InvalidArgumentException( __( 'Stock must be a non-negative whole number, or blank to disable stock management.', 'autuskey-bulk-upload' ) );
            }
            $field = 'category';
            $category = atbu_term_id( $row['category'], 'product_cat' );
            $field = 'prod_shipping';
            $shipping = atbu_term_id( $row['prod_shipping'], 'product_shipping_class' );
            $field = 'images';
            $images = array();
            foreach ( $row['images'] as $image ) {
                if ( ! ctype_digit( (string) $image ) || ! wp_attachment_is_image( (int) $image ) || ! current_user_can( 'read_post', (int) $image ) ) {
                    throw new InvalidArgumentException( __( 'Choose valid images from the media library.', 'autuskey-bulk-upload' ) );
                }
                $images[] = (int) $image;
            }
            $images = array_values( array_unique( $images ) );
            $featured = (int) $row['featured'];
            if ( ! in_array( $featured, $images, true ) ) $featured = $images ? $images[0] : 0;
            $product = new WC_Product_Simple();
            $product->set_name( $name );
            $product->set_description( $row['prod_desc'] );
            $product->set_short_description( $row['prod_desc'] );
            $product->set_status( $status );
            $product->set_catalog_visibility( 'visible' );
            $product->set_regular_price( $price );
            $product->set_sale_price( $sale );
            $product->set_price( '' !== $sale ? $sale : $price );
            $product->set_sku( $sku );
            $product->set_manage_stock( '' !== $stock );
            $product->set_stock_quantity( '' !== $stock ? (int) $stock : null );
            $product->set_stock_status( '' !== $stock && 0 === (int) $stock ? 'outofstock' : 'instock' );
            $product->set_category_ids( $category ? array_merge( array( $category ), get_ancestors( $category, 'product_cat', 'taxonomy' ) ) : array() );
            $product->set_shipping_class_id( $shipping );
            $product->set_image_id( $featured );
            $product->set_gallery_image_ids( array_values( array_diff( $images, array( $featured ) ) ) );
            $prepared[$index] = $product;
        } catch ( Exception $e ) {
            $result['row_errors'][$index] = array( 'field' => $field, 'message' => $e->getMessage() );
            $result['errors'][] = sprintf( __( 'Product %1$d: %2$s', 'autuskey-bulk-upload' ), $index + 1, $e->getMessage() );
        }
    }
    if ( $result['errors'] ) {
        $result['retry'] = $rows;
        return $result;
    }
    if ( $validate_only ) return $result;
    foreach ( $prepared as $index => $product ) {
        try {
            if ( ! $product->save() ) throw new RuntimeException( __( 'Could not save product.', 'autuskey-bulk-upload' ) );
            $result['saved']++;
        } catch ( Exception $e ) {
            $result['errors'][] = sprintf( __( 'Product %1$d: %2$s', 'autuskey-bulk-upload' ), $index + 1, $e->getMessage() );
            // A hook may fail after insertion. Do not offer that row for creation again.
            if ( ! $product->get_id() ) {
                $result['row_errors'][count( $result['retry'] )] = array( 'field' => 'prod_name', 'message' => $e->getMessage() );
                $result['retry'][] = $rows[$index];
            }
            else $result['errors'][] = sprintf( __( 'Product ID %d was created before the error. Review it in Products before retrying.', 'autuskey-bulk-upload' ), $product->get_id() );
        }
    }
    return $result;
}

add_action( 'admin_post_atbu_save_products', function () {
    if ( ! atbu_can_upload() || ! class_exists( 'WC_Product_Simple' ) ) wp_die( esc_html__( 'Permission denied or WooCommerce unavailable.', 'autuskey-bulk-upload' ) );
    check_admin_referer( 'bulk_product_import_action', 'bulk_product_import_nonce' );
    $data = wp_unslash( $_POST );
    $fields = array( 'prod_name', 'prod_price', 'prod_desc', 'prod_sku', 'prod_stock', 'prod_discount', 'category', 'prod_shipping' );
    $names = isset( $data['prod_name'] ) ? $data['prod_name'] : null;
    if ( ! is_array( $names ) || ! count( $names ) || count( $names ) > 100 || ! isset( $data['atbu_complete'] ) ) {
        wp_die( esc_html__( 'Incomplete submission. Submit between 1 and 100 products and check your server input limits.', 'autuskey-bulk-upload' ) );
    }
    $rows = array();
    foreach ( $names as $index => $name ) {
        if ( ! is_int( $index ) || $index < 0 ) wp_die( esc_html__( 'Invalid product data.', 'autuskey-bulk-upload' ) );
        $row = array();
        foreach ( $fields as $field ) {
            if ( isset( $data[$field] ) && ( ! is_array( $data[$field] ) || ! array_key_exists( $index, $data[$field] ) || ! is_string( $data[$field][$index] ) ) ) {
                wp_die( esc_html__( 'Invalid product data.', 'autuskey-bulk-upload' ) );
            }
            $value = isset( $data[$field][$index] ) ? $data[$field][$index] : '';
            $row[$field] = 'prod_desc' === $field ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
        }
        $images = isset( $data['gallery_img_' . $index] ) ? $data['gallery_img_' . $index] : array();
        if ( ! is_array( $images ) || count( array_filter( $images, 'is_string' ) ) !== count( $images ) ) wp_die( esc_html__( 'Invalid image data.', 'autuskey-bulk-upload' ) );
        $row['images'] = array_map( 'sanitize_text_field', $images );
        $featured = isset( $data['featured_img_' . $index] ) ? $data['featured_img_' . $index] : '';
        if ( ! is_string( $featured ) ) wp_die( esc_html__( 'Invalid image data.', 'autuskey-bulk-upload' ) );
        $row['featured'] = sanitize_text_field( $featured );
        $rows[] = $row;
    }
    $token = isset( $data['atbu_token'] ) && is_string( $data['atbu_token'] ) ? $data['atbu_token'] : '';
    if ( ! preg_match( '/^[a-f0-9-]{36}$/D', $token ) ) wp_die( esc_html__( 'Invalid submission token.', 'autuskey-bulk-upload' ) );
    $status = isset( $data['atbu_status'] ) && is_string( $data['atbu_status'] ) ? $data['atbu_status'] : 'draft';
    if ( ! in_array( $status, array( 'draft', 'publish' ), true ) || ( 'publish' === $status && ! current_user_can( 'publish_products' ) ) ) wp_die( esc_html__( 'Permission denied for this product status.', 'autuskey-bulk-upload' ) );
    // Atomic claim prevents double clicks and concurrent retries from creating duplicates.
    $claim = 'atbu_claim_' . get_current_user_id() . '_' . $token;
    if ( ! add_option( $claim, time(), '', false ) ) wp_die( esc_html__( 'This submission was already processed. Return to the uploader to review its results.', 'autuskey-bulk-upload' ) );
    wp_schedule_single_event( time() + DAY_IN_SECONDS, 'atbu_release_claim', array( $claim ) );
    $batch_key = '';
    $batch = null;
    if ( ! empty( $data['atbu_batch_id'] ) ) {
        try { $batch_key = atbu_batch_key( $data['atbu_batch_id'] ); }
        catch ( InvalidArgumentException $e ) { wp_die( esc_html( $e->getMessage() ) ); }
        $batch = get_user_meta( get_current_user_id(), $batch_key, true );
        if ( ! is_array( $batch ) || 'editing' !== $batch['state'] || ! isset( $data['atbu_revision'] ) || (string) $batch['revision'] !== $data['atbu_revision'] ) wp_die( esc_html__( 'This batch changed in another tab. Reload the saved batch before submitting.', 'autuskey-bulk-upload' ) );
        $locked = $batch;
        $locked['state'] = 'processing';
        if ( ! update_user_meta( get_current_user_id(), $batch_key, wp_slash( $locked ), $batch ) ) wp_die( esc_html__( 'This batch is already being processed.', 'autuskey-bulk-upload' ) );
        $batch = $locked;
    }
    $result = atbu_save_rows( $rows, $status );
    if ( $batch_key ) {
        $batch['rows'] = $result['retry'];
        $batch['state'] = $result['retry'] ? 'editing' : 'completed';
        $batch['status'] = $status;
        $batch['revision']++;
        $batch['updated'] = time();
        update_user_meta( get_current_user_id(), $batch_key, wp_slash( $batch ) );
        $result['batch_id'] = substr( $batch_key, strlen( atbu_batch_prefix() ) );
        $result['revision'] = $batch['revision'];
        $result['batch_name'] = $batch['name'];
    }
    set_transient( 'atbu_' . get_current_user_id() . '_' . $token, $result, HOUR_IN_SECONDS );
    wp_safe_redirect( add_query_arg( array( 'page' => 'bulk-uploader', 'atbu_result' => $token ), admin_url( 'admin.php' ) ) );
    exit;
} );
add_action( 'atbu_release_claim', function ( $claim ) {
    if ( 0 === strpos( $claim, 'atbu_claim_' ) ) delete_option( $claim );
} );

add_action( 'admin_init', function () {
    foreach ( array( 'atbu_op1', 'atbu_op2', 'atbu_op3', 'atbu_op5' ) as $option ) {
        register_setting( 'bulk-upload-settings', $option, array(
            'type' => 'string', 'default' => '',
            'sanitize_callback' => function ( $value ) { return 'on' === $value ? 'on' : ''; },
        ) );
    }
} );

require_once __DIR__ . '/includes/workspace.php';
