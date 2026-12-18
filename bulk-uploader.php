<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$op1 = get_option( 'atbu_op1', '' );
$op2 = get_option( 'atbu_op2', '' );
$op3 = get_option( 'atbu_op3', '' );
$op5 = get_option( 'atbu_op5', '' );
$result = atbu_result();
$categories = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
$category_labels = array();
if ( ! is_wp_error( $categories ) ) {
    $names = wp_list_pluck( $categories, 'name', 'term_id' );
    foreach ( $categories as $category ) {
        $path = array();
        foreach ( array_reverse( get_ancestors( $category->term_id, 'product_cat', 'taxonomy' ) ) as $ancestor ) {
            if ( isset( $names[$ancestor] ) ) $path[] = $names[$ancestor];
        }
        $path[] = $category->name;
        $category_labels[$category->term_id] = implode( ' / ', $path );
    }
    asort( $category_labels, SORT_NATURAL | SORT_FLAG_CASE );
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
            <button type="button" class="abu-save-all button button-primary" disabled><?php echo esc_html__( 'Review All Products (0)', 'autuskey-bulk-upload' ); ?></button>
        </div>
    </div>

    <?php if ( $result ) : ?>
        <div class="notice <?php echo empty( $result['errors'] ) ? 'notice-success' : 'notice-error'; ?>" role="status">
            <p><?php printf( esc_html__( 'Products saved: %d.', 'autuskey-bulk-upload' ), (int) $result['saved'] ); ?></p>
            <?php foreach ( $result['errors'] as $error ) : ?><p><?php echo esc_html( $error ); ?></p><?php endforeach; ?>
            <?php if ( ! empty( $result['retry'] ) ) : ?><p><?php esc_html_e( 'Review the restored rows below before saving again. Successfully saved rows are not included.', 'autuskey-bulk-upload' ); ?></p><?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="abu-content">
        <form novalidate name="bulk product" class="jsProdForm abu-form" method="POST" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <div class="abu-workspace">
                <h2><?php esc_html_e( 'Batch workspace', 'autuskey-bulk-upload' ); ?></h2>
                <p><?php esc_html_e( 'Unfinished batches autosave privately to your account. Saving a batch does not create products.', 'autuskey-bulk-upload' ); ?></p>
                <div class="abu-toolbar">
                    <label><?php esc_html_e( 'Batch name', 'autuskey-bulk-upload' ); ?> <input type="text" class="jsBatchName" maxlength="150"></label>
                    <button type="button" class="button jsSaveBatch"><?php esc_html_e( 'Save batch', 'autuskey-bulk-upload' ); ?></button>
                    <label><?php esc_html_e( 'Saved batches', 'autuskey-bulk-upload' ); ?> <select class="jsSavedBatches"><option value=""><?php esc_html_e( 'Choose a batch', 'autuskey-bulk-upload' ); ?></option></select></label>
                    <button type="button" class="button jsLoadBatch"><?php esc_html_e( 'Resume', 'autuskey-bulk-upload' ); ?></button>
                    <button type="button" class="button jsDeleteBatch"><?php esc_html_e( 'Delete saved batch', 'autuskey-bulk-upload' ); ?></button>
                    <button type="button" class="button jsNewBatch"><?php esc_html_e( 'New batch', 'autuskey-bulk-upload' ); ?></button>
                </div>
                <p class="jsWorkspaceMessage" role="status" aria-live="polite"></p>
                <label><?php esc_html_e( 'Create products as', 'autuskey-bulk-upload' ); ?>
                    <select name="atbu_status" class="jsProductStatus">
                        <option value="draft"><?php esc_html_e( 'Draft', 'autuskey-bulk-upload' ); ?></option>
                        <?php if ( current_user_can( 'publish_products' ) ) : ?><option value="publish"><?php esc_html_e( 'Published', 'autuskey-bulk-upload' ); ?></option><?php endif; ?>
                    </select>
                </label>
                <input type="hidden" name="atbu_batch_id" class="jsBatchId" value="">
                <input type="hidden" name="atbu_revision" class="jsBatchRevision" value="0">
            </div>
            <div class="abu-workspace">
                <h2><?php esc_html_e( 'Apply to selected products', 'autuskey-bulk-upload' ); ?></h2>
                <label><input type="checkbox" class="jsSelectAll"> <?php esc_html_e( 'Select all', 'autuskey-bulk-upload' ); ?></label>
                <span class="jsSelectedCount" aria-live="polite"></span>
                <div class="abu-toolbar jsBulkFields"></div>
                <button type="button" class="button jsApplySelected"><?php esc_html_e( 'Apply checked fields', 'autuskey-bulk-upload' ); ?></button>
                <p class="jsBulkMessage" role="status"></p>
            </div>
            <div class="abu-review" hidden tabindex="-1" aria-labelledby="atbu-review-title">
                <h2 id="atbu-review-title"><?php esc_html_e( 'Review this batch', 'autuskey-bulk-upload' ); ?></h2>
                <p class="jsReviewSummary" role="status"></p>
                <div class="abu-review-scroll"><table class="widefat"><thead><tr>
                    <th><?php esc_html_e( 'Product', 'autuskey-bulk-upload' ); ?></th><th><?php esc_html_e( 'SKU', 'autuskey-bulk-upload' ); ?></th><th><?php esc_html_e( 'Price', 'autuskey-bulk-upload' ); ?></th><th><?php esc_html_e( 'Category', 'autuskey-bulk-upload' ); ?></th>
                </tr></thead><tbody class="jsReviewRows"></tbody></table></div>
                <button type="button" class="button button-primary jsConfirmProducts"><?php esc_html_e( 'Create products', 'autuskey-bulk-upload' ); ?></button>
                <button type="button" class="button jsCancelReview"><?php esc_html_e( 'Continue editing', 'autuskey-bulk-upload' ); ?></button>
            </div>
            <ul class="jsProdFormList abu-prod-list">
                <li class="abu-prod-card">
                    <div class="abu-prod-card-head">
                        <div class="abu-prod-title item-flex">
                            <span class="prd-count">1</span>
                            <div class="abu-prod-title-text">
                                <strong><?php echo esc_html__( 'Product 1', 'autuskey-bulk-upload' ); ?></strong>
                                <span class="abu-prod-meta"></span>
                            </div>
                        </div>
                        <div class="abu-prod-controls">
                            <label><input type="checkbox" class="jsSelectProduct"> <?php esc_html_e( 'Select', 'autuskey-bulk-upload' ); ?></label>
                            <button class="jsDuplicateBlock button" type="button"><?php echo esc_html__( 'Duplicate', 'autuskey-bulk-upload' ); ?></button>
                            <button type="button" class="button jsRemoveBlock" aria-label="<?php esc_attr_e( 'Remove product', 'autuskey-bulk-upload' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
                        </div>
                    </div>

                    <p class="jsRowError abu-row-error" role="alert" hidden></p>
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
                                        <input id="prod_name_0" type="text" name="prod_name[]" class="form-control jsProdName" required placeholder="<?php echo esc_html__( 'Enter product name', 'autuskey-bulk-upload' ); ?>" />
                                    </div>

                                    <div class="form-row" style="margin-top:20px;">
                                        <div class="form-group small" <?php if ( 'on' !== $op2 ) echo 'hidden'; ?>>
                                            <label for="prod_sku_0"><?php echo esc_html__( 'SKU', 'autuskey-bulk-upload' ); ?></label>
                                            <input id="prod_sku_0" type="text" name="prod_sku[]" class="form-control jsProdSKU" placeholder="<?php echo esc_html__( 'Product SKU', 'autuskey-bulk-upload' ); ?>" />
                                        </div>
                                        <div class="form-group small" <?php if ( 'on' !== $op3 ) echo 'hidden'; ?>>
                                            <label for="prod_stock_0"><?php echo esc_html__( 'Stock Quantity', 'autuskey-bulk-upload' ); ?></label>
                                            <input id="prod_stock_0" type="number" name="prod_stock[]" class="form-control jsStock" min="0" step="1" placeholder="<?php esc_attr_e( 'Blank = do not manage stock', 'autuskey-bulk-upload' ); ?>" />
                                        </div>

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
                                    <label><?php echo esc_html__( 'Regular Price', 'autuskey-bulk-upload' ); ?> <span class="required">*</span></label>
                                    <input type="text" name="prod_price[]" class="form-control jsProdPrice" inputmode="decimal" required placeholder="<?php echo esc_html__( 'Regular Price', 'autuskey-bulk-upload' ); ?>" />
                                </div>

                                <div class="form-group" <?php if ( 'on' !== $op1 ) echo 'hidden'; ?>>
                                    <label><?php echo esc_html__( 'Discount (%)', 'autuskey-bulk-upload' ); ?></label>
                                    <select name="prod_discount[]" class="form-control jsProdDisc" title="<?php echo esc_html__( 'Select Discount', 'autuskey-bulk-upload' ); ?>">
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

                                <div class="form-group" <?php if ( 'on' !== $op1 ) echo 'hidden'; ?>>
                                    <label><?php echo esc_html__( 'Sale Price', 'autuskey-bulk-upload' ); ?></label>
                                    <input type="text" name="prod_sell_price[]" class="form-control jsProdSellPrice" readonly title="<?php echo esc_html__( 'Sell Price', 'autuskey-bulk-upload' ); ?>" placeholder="<?php echo esc_html__( 'Sale Price', 'autuskey-bulk-upload' ); ?>" />
                                </div>

                            </div>
                        </div>

                        <div class="abu-section">
                            <h4 class="abu-section-title category-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-tag w-5 h-5 text-purple-600 mr-2"><path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"></path><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"></circle></svg>
                                <?php echo esc_html__( 'Categories', 'autuskey-bulk-upload' ); ?>
                            </h4>
                            <div class="form-group">
                                <label for="category_search_0"><?php esc_html_e( 'Search categories', 'autuskey-bulk-upload' ); ?></label>
                                <input id="category_search_0" type="search" class="form-control jsCategorySearch" />
                                <label for="category_0"><?php esc_html_e( 'Category', 'autuskey-bulk-upload' ); ?></label>
                                <select id="category_0" name="category[]" class="form-control jsProdCat">
                                    <option value="0"><?php esc_html_e( 'Default category', 'autuskey-bulk-upload' ); ?></option>
                                    <?php foreach ( $category_labels as $id => $label ) : ?>
                                        <option value="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="abu-section two-cols-row">
                            <div class="abu-col-left" <?php if ( 'on' !== $op5 ) echo 'hidden'; ?>>
                                <h4 class="abu-section-title shipping-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-truck w-5 h-5 text-orange-600 mr-2"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path><path d="M15 18H9"></path><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path><circle cx="17" cy="18" r="2"></circle><circle cx="7" cy="18" r="2"></circle></svg>
                                    <?php echo esc_html__( 'Shipping', 'autuskey-bulk-upload' ); ?>
                                </h4>
                                <div class="form-group">
                                    <label><?php echo esc_html__( 'Shipping Class', 'autuskey-bulk-upload' ); ?></label>
                                    <select name="prod_shipping[]" class="form-control">
                                        <option value="0"><?php echo esc_html__( 'No Shipping Class', 'autuskey-bulk-upload' ); ?></option>
                                        <?php
                                            $shipping_classes = get_terms(
                                                array(
                                                    'taxonomy'   => 'product_shipping_class',
                                                    'hide_empty' => false,
                                                )
                                            );

                                            if ( ! empty( $shipping_classes ) && ! is_wp_error( $shipping_classes ) ) {
                                                foreach ( $shipping_classes as $class ) {
                                                    echo '<option value="' . esc_attr( $class->term_id ) . '">' . esc_html( $class->name ) . '</option>';
                                                }
                                            } else {
                                                echo '<option value="0">' . esc_html__( 'No Shipping Classes Available', 'autuskey-bulk-upload' ) . '</option>';
                                            }
                                        ?>
                                    </select>
                                </div>
                            </div>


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
                <input type="hidden" name="action" value="atbu_save_products">
                <button type="submit" class="jsSaveProd btn btn-success"><?php echo esc_html__( 'Review Products', 'autuskey-bulk-upload' ); ?></button>
            </div>

            <?php wp_nonce_field( 'bulk_product_import_action', 'bulk_product_import_nonce' ); ?>
            <input type="hidden" name="atbu_token" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
            <input type="hidden" name="atbu_complete" value="1">
        </form>

        <div class="abu-tips">
            <h3><?php echo esc_html__( 'Tips for Bulk Upload', 'autuskey-bulk-upload' ); ?></h3>
            <ul>
                <li><?php echo esc_html__( 'Fill in required fields (marked with *) for each product', 'autuskey-bulk-upload' ); ?></li>
                <li><?php echo esc_html__( 'Duplicate copies product details and images; enter a new SKU for the copy', 'autuskey-bulk-upload' ); ?></li>
                <li><?php echo esc_html__( 'Review your batch and choose Draft or Published before creating products. Batches support up to 100 products; server limits may require smaller batches', 'autuskey-bulk-upload' ); ?></li>
            </ul>
        </div>
    </div>
</div>
