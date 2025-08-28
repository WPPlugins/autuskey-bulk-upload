<?php
/**
 * Plugin Name: Autuskey Bulk Upload – WooCommerce Product Import & Bulk Upload Tool
 * Description: Upload multiple products from a single page in WooCommerce. The fastest, easiest way to bulk import simple products and manage your store efficiently — no CSV required!
 * Version: 1.0.1
 * Author: Autuskey
 * Author URI: http://autuskey.com
 * Text Domain: autuskey-bulk-upload
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}


define( 'ATBU_VERSION', '1.0.1' );

/**
 * Register admin menu pages.
 */
add_action( 'admin_menu', 'atbu_autuskey_bulk_upload_page' );

if ( ! function_exists( 'atbu_autuskey_bulk_upload_page' ) ) {
    function atbu_autuskey_bulk_upload_page() {
        add_menu_page(
            __( 'Bulk Product Uploader', 'autuskey-bulk-upload' ),
            __( 'Bulk Product Uploader', 'autuskey-bulk-upload' ),
            'manage_options',
            'bulk-uploader',
            'atbu_autuskey_bulk_upload_callback',
            'dashicons-upload'
        );

        add_submenu_page(
            'bulk-uploader',
            __( 'Settings', 'autuskey-bulk-upload' ),
            __( 'Bulk Upload Settings', 'autuskey-bulk-upload' ),
            'manage_options',
            'bulk-uploader-settings',
            'atbu_autuskey_bulk_upload_settings_callback'
        );
    }
}

/**
 * Callback for Bulk Upload Page.
 */
if ( ! function_exists( 'atbu_autuskey_bulk_upload_callback' ) ) {
    function atbu_autuskey_bulk_upload_callback() {
        include 'bulk-uploader.php';
    }
}

/**
 * Callback for Settings Page.
 */
if ( ! function_exists( 'atbu_autuskey_bulk_upload_settings_callback' ) ) {
    function atbu_autuskey_bulk_upload_settings_callback() {
        include 'bulk-uploader-settings.php';
    }
}

/**
 * Enqueue admin scripts and styles.
 */
add_action( 'admin_enqueue_scripts', 'atbu_enqueue_admin_styles_scripts' );

if ( ! function_exists( 'atbu_enqueue_admin_styles_scripts' ) ) {
    function atbu_enqueue_admin_styles_scripts() {
        wp_enqueue_media();
        wp_enqueue_style(
            'bulk_upload_css',
            plugins_url( '/css/bulk-upload.css', __FILE__ ),
            array(),
            ATBU_VERSION
        );

        wp_enqueue_script(
            'bulk_upload_js',
            plugins_url( '/js/bulk-upload.js', __FILE__ ),
            array(),
            ATBU_VERSION,
            true
        );

        wp_localize_script( 'bulk_upload_js', 'bulk_uploader_url', array(
            'url'   => plugins_url( '', __FILE__ ),
            'nonce' => wp_create_nonce( 'bulk_uploader_nonce_action' ), // Add nonce
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'loading_text' => __( 'Loading...', 'autuskey-bulk-upload' ),
            'error_text' => __( 'Unable to load', 'autuskey-bulk-upload' ),
        ) );
    }
}

/**
 * AJAX handler to return subcategories for a parent category.
 */
add_action( 'wp_ajax_ab_get_subcategories', 'ab_get_subcategories' );
if ( ! function_exists( 'ab_get_subcategories' ) ) {
    function ab_get_subcategories() {
        // Verify nonce
        check_ajax_referer( 'bulk_uploader_nonce_action', 'nonce' );

        $parent_cat = isset( $_POST['parent_cat'] ) ? sanitize_text_field( wp_unslash( $_POST['parent_cat'] ) ) : '';

        if ( empty( $parent_cat ) ) {
            wp_send_json_error( __( 'No category specified', 'autuskey-bulk-upload' ) );
        }

        $term = get_term_by( 'slug', $parent_cat, 'product_cat' );
        if ( ! $term || is_wp_error( $term ) ) {
            wp_send_json_error( __( 'Invalid category', 'autuskey-bulk-upload' ) );
        }

        $product_cat_id = $term->term_id;

        $args = array(
            'hierarchical' => true,
            'hide_empty'   => false,
            'parent'       => $product_cat_id,
            'taxonomy'     => 'product_cat',
        );

        $subcats = get_categories( $args );

        $options = '<option value="">' . esc_html__( 'Select Sub Category', 'autuskey-bulk-upload' ) . '</option>';
        if ( ! empty( $subcats ) && ! is_wp_error( $subcats ) ) {
            foreach ( $subcats as $sc ) {
                $options .= '<option value="' . esc_attr( $sc->slug ) . '">' . esc_html( $sc->name ) . '</option>';
            }
        }

        wp_send_json_success( $options );
    }
}

/**
 * Process product data and add products.
 */
if ( ! function_exists( 'atbu_process_post_products' ) ) {
    function atbu_process_post_products() {
        if ( isset( $_POST['bulk_product_import_nonce'] ) ) {
            $nonce = sanitize_text_field( wp_unslash( $_POST['bulk_product_import_nonce'] ) );
            
            if ( ! wp_verify_nonce( $nonce, 'bulk_product_import_action' ) ) {
                wp_die( esc_html__( 'Security check failed. Please try again.', 'autuskey-bulk-upload' ) );
            }
        }
        $category           = isset( $_POST['category'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['category'] ) ) : array();
        $subcategory_1      = isset( $_POST['category_level_1'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['category_level_1'] ) ) : array();
        $subcategory_2      = isset( $_POST['category_level_2'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['category_level_2'] ) ) : array();
        $prod_name          = isset( $_POST['prod_name'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['prod_name'] ) ) : array();
        $prod_sku           = isset( $_POST['prod_sku'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['prod_sku'] ) ) : array();
        $prod_price         = isset( $_POST['prod_price'] ) ? array_map( 'floatval', wp_unslash( $_POST['prod_price'] ) ) : array();
        $prod_sell_price    = isset( $_POST['prod_sell_price'] ) ? array_map( 'floatval', wp_unslash( $_POST['prod_sell_price'] ) ) : array();
        $prod_desc          = isset( $_POST['prod_desc'] ) ? array_map( 'sanitize_textarea_field', wp_unslash( $_POST['prod_desc'] ) ) : array();
        $prod_stock         = isset( $_POST['prod_stock'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['prod_stock'] ) ) : array();
        $prod_stock         = array_map( function ( $value ) {
            return $value === '' || $value === null ? -1 : intval( $value );
        }, $prod_stock );
        $prod_weight        = isset( $_POST['prod_weight'] ) ? array_map( 'floatval', wp_unslash( $_POST['prod_weight'] ) ) : array();
        $prod_length        = isset( $_POST['prod_length'] ) ? array_map( 'floatval', wp_unslash( $_POST['prod_length'] ) ) : array();
        $prod_width         = isset( $_POST['prod_width'] ) ? array_map( 'floatval', wp_unslash( $_POST['prod_width'] ) ) : array();
        $prod_height        = isset( $_POST['prod_height'] ) ? array_map( 'floatval', wp_unslash( $_POST['prod_height'] ) ) : array();
        $prod_shipping      = isset( $_POST['prod_shipping'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['prod_shipping'] ) ) : array();    

        if ( ! empty( $prod_name ) ) {
            foreach ( $prod_name as $k => $v ) {
                $prod_gallery_index = 'gallery_img_' . $k;
                $featured_img_index = 'featured_img_' . $k;

                $prod_gallery = isset( $_POST[$prod_gallery_index] ) ? implode( ',', array_map( 'sanitize_text_field', wp_unslash( $_POST[$prod_gallery_index] ) ) ) : '';
                $featured_img = isset( $_POST[ $featured_img_index ] ) ? sanitize_text_field( wp_unslash( $_POST[$featured_img_index] ) ) : '';

                $post_id = wp_insert_post( array(
                    'post_title'   => $prod_name[$k],
                    'post_content' => $prod_desc[$k],
                    'post_excerpt' => $prod_desc[$k],
                    'post_status'  => 'publish',
                    'post_type'    => 'product',
                ) );

                if ( ! empty( $category[$k] ) ) {
                    // Check if the parent category exists; create if not
                    $parent_term = term_exists( sanitize_text_field( wp_unslash( $category[$k] ) ), 'product_cat' );
                    if ( ! $parent_term || is_wp_error( $parent_term ) ) {
                        $parent_term = wp_insert_term(
                            sanitize_text_field( wp_unslash( $category[$k] ) ),
                            'product_cat'
                        );
                    }
                    $parent_term_id = is_array( $parent_term ) ? $parent_term['term_id'] : $parent_term;
                
                    // Assign the parent category to the product
                    wp_set_object_terms( $post_id, sanitize_text_field( wp_unslash( $category[$k] ) ), 'product_cat', true );
                }
                
                if ( ! empty( $subcategory_1[$k] ) ) {
                    // Check if Sub-Category 1 exists; create if not
                    $child_term = term_exists( sanitize_text_field( wp_unslash( $subcategory_1[$k] ) ), 'product_cat' );
                    if ( ! $child_term || is_wp_error( $child_term ) ) {
                        $child_term = wp_insert_term(
                            sanitize_text_field( wp_unslash( $subcategory_1[$k] ) ),
                            'product_cat',
                            [ 'parent' => $parent_term_id ]
                        );
                    }
                    $child_term_id = is_array( $child_term ) ? $child_term['term_id'] : $child_term;
                
                    // Assign Sub-Category 1 to the product
                    wp_set_object_terms( $post_id, sanitize_text_field( wp_unslash( $subcategory_1[$k] ) ), 'product_cat', true );
                }
                
                if ( ! empty( $subcategory_2[$k] ) ) {
                    // Check if Sub-Category 2 exists; create if not
                    $grandchild_term = term_exists( sanitize_text_field( wp_unslash( $subcategory_2[$k] ) ), 'product_cat' );
                    if ( ! $grandchild_term || is_wp_error( $grandchild_term ) ) {
                        $grandchild_term = wp_insert_term(
                            sanitize_text_field( wp_unslash( $subcategory_2[$k] ) ),
                            'product_cat',
                            [ 'parent' => $child_term_id ]
                        );
                    }
                    $grandchild_term_id = is_array( $grandchild_term ) ? $grandchild_term['term_id'] : $grandchild_term;
                
                    // Assign Sub-Category 2 to the product
                    wp_set_object_terms( $post_id, sanitize_text_field( wp_unslash( $subcategory_2[$k] ) ), 'product_cat', true );
                }            

                wp_set_object_terms( $post_id, 'simple', 'product_type' );
                update_post_meta( $post_id, '_visibility', 'visible' );
                update_post_meta( $post_id, '_regular_price', $prod_price[$k] );

                if ( isset( $prod_sell_price[$k] ) ) {
                    update_post_meta( $post_id, '_sale_price', $prod_sell_price[$k] );
                } 
                
                update_post_meta( $post_id, '_price', ! empty( $prod_sell_price[$k] ) ? $prod_sell_price[$k] : $prod_price[$k] );

                if ( isset( $prod_sku[$k] ) ) {
                    update_post_meta( $post_id, '_sku', $prod_sku[$k] );
                }
                
                set_post_thumbnail( $post_id, $featured_img );
                update_post_meta( $post_id, '_product_image_gallery', $prod_gallery );

                if ( isset( $prod_stock[$k] ) && $prod_stock[$k] >= 0 ) {
                    update_post_meta( $post_id, '_manage_stock', 'yes' );
                    update_post_meta( $post_id, '_stock', $prod_stock[$k] );
                }

                if ( isset( $prod_weight[$k] ) ) {
                    update_post_meta( $post_id, '_weight', $prod_weight[$k] );
                }

                if ( isset( $prod_length[$k] ) ) {
                    update_post_meta( $post_id, '_length', $prod_length[$k] );
                }

                if ( isset( $prod_width[$k] ) ) {
                    update_post_meta( $post_id, '_width', $prod_width[$k] );
                }

                if ( isset( $prod_height[$k] ) ) {
                    update_post_meta( $post_id, '_height', $prod_height[$k] );
                }

                if ( isset( $prod_shipping[$k] ) ) {
                    wp_set_object_terms( $post_id, $prod_shipping[$k], 'product_shipping_class', true );
                }
            }
        }
    }
}

/**
 * Set post data for bulk submissions.
 */
if ( ! function_exists( 'atbu_set_post_data' ) ) {
    function atbu_set_post_data( $field_name, $array, $index ) {
        for ( $count = 1; $count < count( $array ); $count++ ) {
            $_POST[$field_name][$count] = isset( $array[$count][$index] ) ? $array[$count][$index] : '';
        }
    }
}

/**
 * Register settings for the plugin.
 */
add_action( 'admin_init', 'atbu_autuskey_bulk_upload_settings' );

if ( ! function_exists( 'atbu_autuskey_bulk_upload_settings' ) ) {
    function atbu_autuskey_bulk_upload_settings() {

        register_setting( 'bulk-upload-settings', 'atbu_op1', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => NULL,
        ) );

        register_setting( 'bulk-upload-settings', 'atbu_op2', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => NULL,
        ) );

        register_setting( 'bulk-upload-settings', 'atbu_op3', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => NULL,
        ) );

        register_setting( 'bulk-upload-settings', 'atbu_op4', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => NULL,
        ) );

        register_setting( 'bulk-upload-settings', 'atbu_op5', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => NULL,
        ) );
    }
}

/**
 * Recursively deletes a directory and its contents.
 *
 * @param string $dir Directory path.
 * @return bool True on success, false on failure.
 */
if ( ! function_exists( 'atbu_delete_directory' ) ) {
    function atbu_delete_directory( $dir ) {
        global $wp_filesystem;

        // Initialize the WP_Filesystem API
        if ( ! function_exists( 'WP_Filesystem' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        if ( ! WP_Filesystem() ) {
            return false; // If the filesystem cannot be initialized, return false
        }

        // Check if the directory exists
        if ( ! $wp_filesystem->exists( $dir ) ) {
            return true;
        }

        // If it's not a directory, delete the file
        if ( ! $wp_filesystem->is_dir( $dir ) ) {
            return wp_delete_file( $dir );
        }

        // Loop through directory contents and recursively delete
        $contents = $wp_filesystem->dirlist( $dir );

        foreach ( $contents as $file => $info ) {
            $file_path = trailingslashit( $dir ) . $file;

            if ( $info['type'] === 'f' ) {
                // Delete file
                wp_delete_file( $file_path );
            } elseif ( $info['type'] === 'd' ) {
                // Recursively delete directory
                atbu_delete_directory( $file_path );
            }
        }

        // Remove the directory itself
        return $wp_filesystem->rmdir( $dir );
    }
}
