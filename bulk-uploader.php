<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

if ( isset( $_POST['form-action'] ) && $_POST['form-action'] === 'submit-form' ) {
    // Verify the nonce before processing the form
    if ( isset( $_POST['bulk_product_import_nonce'] ) ) {
        $nonce = sanitize_text_field( wp_unslash( $_POST['bulk_product_import_nonce'] ) );
        
        if ( wp_verify_nonce( $nonce, 'bulk_product_import_action' ) ) {
            atbu_process_post_products();
        }
    } else {
        wp_die( esc_html__( 'Security check failed. Please try again.', 'autuskey-bulk-upload' ) );
    }
}

// Get product categories
$cat = get_terms(
    array(
        'taxonomy'   => 'product_cat',
        'post_type'  => 'product',
        'hide_empty' => false,
        'parent'     => 0,
    )
);

// Ensure categories retrieval was successful
if ( is_wp_error( $cat ) ) {
    $cat = [];
}

/* Get and sanitize settings */
$op1 = sanitize_text_field( get_option( 'atbu_op1' ) );
$op2 = sanitize_text_field( get_option( 'atbu_op2' ) );
$op3 = sanitize_text_field( get_option( 'atbu_op3' ) );
$op4 = sanitize_text_field( get_option( 'atbu_op4' ) );
$op5 = sanitize_text_field( get_option( 'atbu_op5' ) );

?>
<div class="widefat">
    <h1><?php echo esc_html__( 'Bulk Product Uploader', 'autuskey-bulk-upload' ); ?></h1>
    <hr />
    <div class="clearfix"></div>
    <hr />
    <?php if ( isset( $_POST['form-action'] ) && $_POST['form-action'] === 'submit-form' ) : ?>
        <p class="alert alert-success"><?php echo esc_html__( 'All products have been added successfully.', 'autuskey-bulk-upload' ); ?></p>
    <?php endif; ?>

    <form name="bulk product" class="jsProdForm" method="POST">
        <ul class="jsProdFormList prod-list">
            <li>
                <span class="dashicons dashicons-no-alt jsRemoveBlock"></span>
                <div class="prod-list-one">
                    <div class="prod_details_block">
                        <div class="form-group">
                            <label><?php echo esc_html__( 'Product Name:', 'autuskey-bulk-upload' ); ?></label>
                            <input type="text" name="prod_name[]" class="form-control jsProdName" placeholder="<?php echo esc_html__( 'Product Name', 'autuskey-bulk-upload' ); ?>" />
                        </div>
                    </div>
                    <div class="price-data">
                        <div class="prod_details_block">
                            <div class="form-group">
                                <label><?php echo esc_html__( 'Product Price:', 'autuskey-bulk-upload' ); ?></label>
                                <input type="text" name="prod_price[]" class="form-control jsProdPrice jsDecimal" placeholder="<?php echo esc_html__( 'Product Price', 'autuskey-bulk-upload' ); ?>" />
                            </div>
                        </div>
                        <?php if ( $op1 == 'on' ) { ?>
                            <div class="prod_details_block_disc">
                                <div class="form-group">
                                    <label><?php echo esc_html__( 'Discount:', 'autuskey-bulk-upload' ); ?></label>
                                    <select type="text" class="form-control jsProdDisc" title="<?php echo esc_html__( 'Select Discount', 'autuskey-bulk-upload' ); ?>">
                                        <option value="0">0</option>
                                        <option value="5">5%</option>
                                        <option value="10">10%</option>
                                        <option value="12">12%</option>
                                        <option value="15">15%</option>
                                        <option value="20">20%</option>
                                        <option value="25">25%</option>
                                        <option value="30">30%</option>
                                        <option value="50">50%</option>
                                    </select>
                                </div>
                            </div>
                            <div class="prod_details_block">
                                <div class="form-group">
                                    <label><?php echo esc_html__( 'Sell Price:', 'autuskey-bulk-upload' ); ?></label>
                                    <input type="text" name="prod_sell_price[]" class="form-control jsProdSellPrice" readonly title="<?php echo esc_html__( 'Sell Price', 'autuskey-bulk-upload' ); ?>" placeholder="<?php echo esc_html__( 'Sell Price', 'autuskey-bulk-upload' ); ?>" />
                                </div>
                            </div>
                        <?php } if ( $op2 == 'on' ) { ?>
                            <div class="prod_details_block">
                                <div class="form-group">
                                    <label><?php echo esc_html__( 'SKU:', 'autuskey-bulk-upload' ); ?></label>
                                    <input type="text" name="prod_sku[]" class="form-control jsProdSKU" placeholder="<?php echo esc_html__( 'Product SKU', 'autuskey-bulk-upload' ); ?>" maxlength="10" />
                                </div>
                            </div>
                        <?php } if ( $op3 == 'on' ) { ?>
                            <div class="prod_details_block_disc">
                                <div class="form-group">
                                    <label><?php echo esc_html__( 'Stock:', 'autuskey-bulk-upload' ); ?></label>
                                    <input type="number" name="prod_stock[]" class="form-control jsStock" value="0" />
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                    <div class="category-data">
                        <?php if ( $op4 == 1 || $op4 == 2 || $op4 == 3 ) { ?>
                            <div class="prod_details_block">
                                <div class="form-group">
                                    <label><?php echo esc_html__( 'Category:', 'autuskey-bulk-upload' ); ?></label>
                                    <select name="category[]" class="form-control jsProdCat">
                                    <?php
                                        if ( ! empty( $cat ) && is_array( $cat ) ) {
                                            foreach ( $cat as $k => $v ) {
                                                echo '<option value="' . esc_attr( $v->slug ) . '">' . esc_html( $v->name ) . '</option>';

                                                // Set the first category's term ID if not already set
                                                if ( $k === 0 ) {
                                                    $id_by_slug = get_term_by( 'slug', $v->slug, 'product_cat' );
                                                    if ( $id_by_slug && ! is_wp_error( $id_by_slug ) ) {
                                                        $product_cat_id = $id_by_slug->term_id;
                                                    } else {
                                                        $product_cat_id = null; // Fallback if the term is invalid
                                                    }
                                                }
                                            }
                                        }
                                    ?>
                                    </select>
                                </div>
                            </div>
                        <?php }
                        if ( $op4 == 2 || $op4 == 3 ) { ?>
                            <div class="prod_details_block">
                                <div class="form-group">
                                    <label><?php echo esc_html__( 'Sub-Category 1:', 'autuskey-bulk-upload' ); ?></label>
                                    <select name="category_level_1[]" class="form-control jsProdCat1">
                                        <option value=""><?php echo esc_html__( 'Select Sub Category', 'autuskey-bulk-upload' ); ?></option>
                                        <?php
                                            $args = array(
                                                'hierarchical' => true,
                                                'hide_empty'   => false,
                                                'parent'       => $product_cat_id,
                                                'taxonomy'     => 'product_cat',
                                            );

                                            $subcats = get_categories( $args );

                                            if ( ! empty( $subcats ) && ! is_wp_error( $subcats ) ) {
                                                foreach ( $subcats as $sc ) {
                                                    echo '<option value="' . esc_attr( $sc->slug ) . '">' . esc_html( $sc->name ) . '</option>';
                                                }
                                            }
                                        ?>
                                    </select>
                                </div>
                            </div>
                        <?php }
                        if ( $op4 == 3 ) { ?>
                            <div class="prod_details_block">
                                <div class="form-group">
                                    <label><?php echo esc_html__( 'Sub-Category 2:', 'autuskey-bulk-upload' ); ?></label>
                                    <select name="category_level_2[]" class="form-control jsProdCat2">
                                        <option value=""><?php echo esc_html__( 'Select Sub Category', 'autuskey-bulk-upload' ); ?></option>
                                    </select>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                    <?php if ($op5 == 'on') { ?>
                        <div class="prod_details_block">
                            <div class="form-group">
                                <label><?php echo esc_html__( 'Shipping Class:', 'autuskey-bulk-upload' ); ?></label>
                                <select name="prod_shipping[]" class="form-control">
                                    <option value="-1"><?php echo esc_html__( 'No Shipping Class', 'autuskey-bulk-upload' ); ?></option>
                                    <?php
                                        $shipping_classes = get_terms(
                                            array(
                                                'taxonomy'   => 'product_shipping_class',
                                                'hide_empty' => false,
                                            )
                                        );

                                        if ( ! empty( $shipping_classes ) && ! is_wp_error( $shipping_classes ) ) {
                                            foreach ( $shipping_classes as $class ) {
                                                echo '<option value="' . esc_attr( $class->slug ) . '">' . esc_html( $class->name ) . '</option>';
                                            }
                                        } else {
                                            echo '<option value="-1">' . esc_html__( 'No Shipping Classes Available', 'autuskey-bulk-upload' ) . '</option>';
                                        }
                                    ?>
                                </select>
                            </div>
                        </div>
                    <?php } ?>
                </div>
                <div class="prod-list-two">
                    <?php if ( $op5 == 'on' ) { ?>
                        <div class="shipping_data">
                            <div class="prod_details_block_disc">
                                <div class="form-group">
                                    <label><?php echo esc_html__( 'Weight (kg):', 'autuskey-bulk-upload' ); ?></label>
                                    <input type="text" name="prod_weight[]" class="form-control jsWeight jsDecimal" placeholder="<?php echo esc_html__( 'Weight(kg)', 'autuskey-bulk-upload' ); ?>" />
                                </div>
                            </div>
                            <div class="prod_details_block_disc">
                                <div class="form-group">
                                    <label><?php echo esc_html__( 'Length (cm):', 'autuskey-bulk-upload' ); ?></label>
                                    <input type="text" name="prod_length[]" class="form-control jsLength jsDecimal" placeholder="<?php echo esc_html__( 'Length(cm)', 'autuskey-bulk-upload' ); ?>" />
                                </div>
                            </div>
                            <div class="prod_details_block_disc">
                                <div class="form-group">
                                    <label><?php echo esc_html__( 'Width (cm):', 'autuskey-bulk-upload' ); ?></label>
                                    <input type="text" name="prod_width[]" class="form-control jsWidth jsDecimal" placeholder="<?php echo esc_html__( 'Width(cm)', 'autuskey-bulk-upload' ); ?>" />
                                </div>
                            </div>
                            <div class="prod_details_block_disc">
                                <div class="form-group">
                                    <label><?php echo esc_html__( 'Height (cm):', 'autuskey-bulk-upload' ); ?></label>
                                    <input type="text" name="prod_height[]" class="form-control jsHeight jsDecimal" placeholder="<?php echo esc_html__( 'Height(cm)', 'autuskey-bulk-upload' ); ?>" />
                                </div>
                            </div>
                        </div>
                    <?php } ?>
                    <div class="prod_details_block_desc">
                        <div class="form-group">
                            <label><?php echo esc_html__( 'Description:', 'autuskey-bulk-upload' ); ?></label>
                            <textarea name="prod_desc[]" class="form-control jsProdDesc" placeholder="<?php echo esc_html__( 'Enter description here', 'autuskey-bulk-upload' ); ?>"></textarea>
                        </div>
                    </div>
                    <div class="prod_details_block_desc">
                        <label><?php echo esc_html__( 'Product Images:', 'autuskey-bulk-upload' ); ?></label>
                        <div class="jsImgWrapper img-wrapper"></div>
                        <button class="jsImgeUploadBtn button button-large"><?php echo esc_html__( 'Add Images', 'autuskey-bulk-upload' ); ?></button>
                    </div>
                </div>
            </li>
        </ul>
        <button class="jsAddProd btn btn-info"><?php echo esc_html__( 'Add Product', 'autuskey-bulk-upload' ); ?></button>
        <input type="hidden" name="form-action" value="submit-form">
        <button type="submit" class="jsSaveProd btn btn-success"><?php echo esc_html__( 'Save Products', 'autuskey-bulk-upload' ); ?></button>
        <?php wp_nonce_field( 'bulk_product_import_action', 'bulk_product_import_nonce' ); ?>
    </form>
</div>
