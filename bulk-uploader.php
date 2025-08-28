<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

if ( isset( $_POST['form-action'] ) && $_POST['form-action'] === 'submit-form' ) {
    // Verify the nonce before processing the form
    if ( isset( $_POST['bulk_product_import_nonce'] ) ) {
        $nonce = sanitize_text_field( wp_unslash( $_POST['bulk_product_import_nonce' ] ) );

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

// Prepare first category ID for initial subcategory fetch
$product_cat_id = null;
if ( ! empty( $cat ) && is_array( $cat ) ) {
    $first_cat = $cat[0];
    $id_by_slug = get_term_by( 'slug', $first_cat->slug, 'product_cat' );
    if ( $id_by_slug && ! is_wp_error( $id_by_slug ) ) {
        $product_cat_id = $id_by_slug->term_id;
    }
}

?>

<div class="abu-admin">
    <div class="abu-header">
        <h1>
            <span class="sv-box">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-package w-7 h-7 text-white"><path d="m7.5 4.27 9 5.15"></path><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path><path d="m3.3 7 8.7 5 8.7-5"></path><path d="M12 22V12"></path></svg>
            </span>
            <?php echo esc_html__( 'Bulk Product Uploader', 'autuskey-bulk-upload' ); ?>
        </h1>
        <div class="abu-header-actions">
            <button type="button" class="abu-save-all button button-primary" disabled><?php echo esc_html__( 'Save All Products (0)', 'autuskey-bulk-upload' ); ?></button>
        </div>
    </div>

    <?php if ( isset( $_POST['form-action'] ) && $_POST['form-action'] === 'submit-form' ) : ?>
        <p class="abu-alert abu-alert-success"><?php echo esc_html__( 'All products have been added successfully.', 'autuskey-bulk-upload' ); ?></p>
    <?php endif; ?>

    <div class="abu-content">
        <form name="bulk product" class="jsProdForm abu-form" method="POST">
            <ul class="jsProdFormList abu-prod-list">
                <li class="abu-prod-card">
                    <div class="abu-prod-card-head">
                        <div class="abu-prod-title item-flex">
                            <span class="prd-count">1</span>
                            <div class="abu-prod-title-text">
                                <strong><?php echo esc_html__( 'Product 1', 'autuskey-bulk-upload' ); ?></strong>
                                <span class="abu-prod-meta">SKU: Not set &nbsp; Price: $0.00</span>
                            </div>
                        </div>
                        <div class="abu-prod-controls">
                            <button class="jsDuplicateBlock button" type="button"><?php echo esc_html__( 'Duplicate', 'autuskey-bulk-upload' ); ?></button>
                            <span class="dashicons dashicons-no-alt jsRemoveBlock" title="Remove"></span>
                        </div>
                    </div>

                    <div class="abu-prod-card-body">
                        <div class="abu-section">
                            <h4 class="abu-section-title info-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-package w-5 h-5 text-blue-600 mr-2"><path d="m7.5 4.27 9 5.15"></path><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path><path d="m3.3 7 8.7 5 8.7-5"></path><path d="M12 22V12"></path></svg>
                                <?php echo esc_html__( 'Basic Information', 'autuskey-bulk-upload' ); ?>
                            </h4>
                            <div class="abu-grid two-cols">
                                <div>
                                    <div class="form-group">
                                        <label for="prod_name_0"><?php echo esc_html__( 'Product Name', 'autuskey-bulk-upload' ); ?> <span class="required">*</span></label>
                                        <input id="prod_name_0" type="text" name="prod_name[]" class="form-control jsProdName" placeholder="<?php echo esc_html__( 'Enter product name', 'autuskey-bulk-upload' ); ?>" />
                                    </div>

                                    <div class="form-row" style="margin-top:20px;">
                                        <?php if ( $op2 == 'on' ) { ?>
                                        <div class="form-group small">
                                            <label for="prod_sku_0"><?php echo esc_html__( 'SKU', 'autuskey-bulk-upload' ); ?> <span class="required">*</span></label>
                                            <input id="prod_sku_0" type="text" name="prod_sku[]" class="form-control jsProdSKU" placeholder="<?php echo esc_html__( 'Product SKU', 'autuskey-bulk-upload' ); ?>" maxlength="10" />
                                        </div>
                                        <?php } if ( $op3 == 'on' ) { ?>
                                        <div class="form-group small">
                                            <label for="prod_stock_0"><?php echo esc_html__( 'Stock Quantity', 'autuskey-bulk-upload' ); ?></label>
                                            <input id="prod_stock_0" type="number" name="prod_stock[]" class="form-control jsStock" value="0" />
                                        </div>
                                        <?php } ?>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="prod_desc_0"><?php echo esc_html__( 'Description', 'autuskey-bulk-upload' ); ?></label>
                                    <textarea id="prod_desc_0" name="prod_desc[]" class="form-control jsProdDesc" placeholder="<?php echo esc_html__( 'Enter product description', 'autuskey-bulk-upload' ); ?>"></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="abu-section">
                            <h4 class="abu-section-title pricing-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-dollar-sign w-5 h-5 text-green-600 mr-2"><line x1="12" x2="12" y1="2" y2="22"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>    
                                <?php echo esc_html__( 'Pricing', 'autuskey-bulk-upload' ); ?>
                            </h4>
                            <div class="abu-grid three-cols">
                                <div class="form-group">
                                    <label><?php echo esc_html__( 'Regular Price', 'autuskey-bulk-upload' ); ?></label>
                                    <input type="text" name="prod_price[]" class="form-control jsProdPrice jsDecimal" placeholder="<?php echo esc_html__( 'Regular Price', 'autuskey-bulk-upload' ); ?>" />
                                </div>

                                <?php if ( $op1 == 'on' ) { ?>
                                <div class="form-group">
                                    <label><?php echo esc_html__( 'Discount (%)', 'autuskey-bulk-upload' ); ?></label>
                                    <select class="form-control jsProdDisc" title="<?php echo esc_html__( 'Select Discount', 'autuskey-bulk-upload' ); ?>">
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

                                <div class="form-group">
                                    <label><?php echo esc_html__( 'Sale Price', 'autuskey-bulk-upload' ); ?></label>
                                    <input type="text" name="prod_sell_price[]" class="form-control jsProdSellPrice" readonly title="<?php echo esc_html__( 'Sell Price', 'autuskey-bulk-upload' ); ?>" placeholder="<?php echo esc_html__( 'Sale Price', 'autuskey-bulk-upload' ); ?>" />
                                </div>
                                <?php } ?>
                            </div>
                        </div>

                        <div class="abu-section">
                            <h4 class="abu-section-title category-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-tag w-5 h-5 text-purple-600 mr-2"><path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"></path><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"></circle></svg>
                                <?php echo esc_html__( 'Categories', 'autuskey-bulk-upload' ); ?>
                            </h4>
                            <div class="abu-grid three-cols">
                                <?php if ( $op4 == 1 || $op4 == 2 || $op4 == 3 ) { ?>
                                <div class="form-group">
                                    <label><?php echo esc_html__( 'Primary Category', 'autuskey-bulk-upload' ); ?></label>
                                    <select name="category[]" class="form-control jsProdCat">
                                    <?php
                                        if ( ! empty( $cat ) && is_array( $cat ) ) {
                                            foreach ( $cat as $k => $v ) {
                                                echo '<option value="' . esc_attr( $v->slug ) . '">' . esc_html( $v->name ) . '</option>';
                                            }
                                        }
                                    ?>
                                    </select>
                                </div>
                                <?php }
                                if ( $op4 == 2 || $op4 == 3 ) { ?>
                                <div class="form-group">
                                    <label><?php echo esc_html__( 'Sub-Category 1', 'autuskey-bulk-upload' ); ?></label>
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
                                <?php }
                                if ( $op4 == 3 ) { ?>
                                <div class="form-group">
                                    <label><?php echo esc_html__( 'Sub-Category 2', 'autuskey-bulk-upload' ); ?></label>
                                    <select name="category_level_2[]" class="form-control jsProdCat2">
                                        <option value=""><?php echo esc_html__( 'Select Sub Category', 'autuskey-bulk-upload' ); ?></option>
                                    </select>
                                </div>
                                <?php } ?>
                            </div>
                        </div>

                        <div class="abu-section two-cols-row">
                            <?php if ( $op5 == 'on' ) { ?>
                            <div class="abu-col-left">
                                <h4 class="abu-section-title shipping-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-truck w-5 h-5 text-orange-600 mr-2"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path><path d="M15 18H9"></path><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path><circle cx="17" cy="18" r="2"></circle><circle cx="7" cy="18" r="2"></circle></svg>
                                    <?php echo esc_html__( 'Shipping', 'autuskey-bulk-upload' ); ?>
                                </h4>
                                <div class="form-group">
                                    <label><?php echo esc_html__( 'Shipping Class', 'autuskey-bulk-upload' ); ?></label>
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

                            <div class="abu-col-right">
                                <h4 class="abu-section-title images-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-image w-5 h-5 text-pink-600 mr-2"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"></rect><circle cx="9" cy="9" r="2"></circle><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"></path></svg>
                                    <?php echo esc_html__( 'Images', 'autuskey-bulk-upload' ); ?>
                                </h4>
                                <div class="abu-img-dropzone">
                                    <div class="abu-img-dropzone-body">
                                        <div class="abu-img-drop-icon">&#8683;</div>
                                        <div class="abu-img-drop-text"><?php echo esc_html__( 'Upload product images', 'autuskey-bulk-upload' ); ?></div>
                                        <button class="jsImgeUploadBtn button button-primary" type="button"><?php echo esc_html__( 'Choose Files', 'autuskey-bulk-upload' ); ?></button>
                                    </div>
                                </div>
                                <div class="jsImgWrapper abu-img-wrapper img-wrapper" style="margin-top:8px"></div>
                            </div>
                        </div>
                    </div>
                </li>
            </ul>

            <div class="abu-button-group">
                <button class="jsAddProd btn btn-info" type="button"><?php echo esc_html__( 'Add Another Product', 'autuskey-bulk-upload' ); ?></button>
                <input type="hidden" name="form-action" value="submit-form">
                <button type="submit" class="jsSaveProd btn btn-success"><?php echo esc_html__( 'Save Products', 'autuskey-bulk-upload' ); ?></button>
            </div>

            <?php wp_nonce_field( 'bulk_product_import_action', 'bulk_product_import_nonce' ); ?>
        </form>

        <div class="abu-tips">
            <h3><?php echo esc_html__( 'Tips for Bulk Upload', 'autuskey-bulk-upload' ); ?></h3>
            <ul>
                <li><?php echo esc_html__( 'Fill in required fields (marked with *) for each product', 'autuskey-bulk-upload' ); ?></li>
                <li><?php echo esc_html__( 'Use the duplicate button to copy similar products and modify them', 'autuskey-bulk-upload' ); ?></li>
                <li><?php echo esc_html__( 'Save regularly to avoid losing your work', 'autuskey-bulk-upload' ); ?></li>
            </ul>
        </div>
    </div>
</div>
