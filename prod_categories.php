<?php

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

require_once '../../../wp-load.php';

global $wpdb;

if ( isset( $_POST['_ajax_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_ajax_nonce'] ) ), 'bulk_uploader_nonce_action' ) ) {

    if ( isset( $_POST['parent_cat'] ) && ! empty( $_POST['parent_cat'] ) ) {
        // Sanitize the input
        $category_slug = isset( $_POST['parent_cat'] ) ? sanitize_text_field( wp_unslash( $_POST['parent_cat'] ) ) : '';

        // Get the term by slug
        $term = get_term_by( 'slug', $category_slug, 'product_cat' );

        if ( $term && ! is_wp_error( $term ) ) {
            $product_cat_id = $term->term_id;

            // Define arguments for fetching subcategories
            $args = [
                'hierarchical' => true,
                'hide_empty'   => false,
                'parent'       => $product_cat_id,
                'taxonomy'     => 'product_cat',
            ];

            // Fetch subcategories
            $subcategories = get_categories( $args );

            // Start outputting the options
            echo '<option value="">' . esc_html__( 'Select Sub Category', 'autuskey-bulk-upload' ) . '</option>';

            if ( ! empty( $subcategories ) ) {
                foreach ( $subcategories as $subcategory ) {
                    echo '<option value="' . esc_attr( $subcategory->slug ) . '">' . esc_html( $subcategory->name ) . '</option>';
                }
            }
        }
    }
} else {
    // Invalid nonce
    wp_die( esc_html__( 'Invalid nonce.', 'autuskey-bulk-upload' ) );
}

?>
