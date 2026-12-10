<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
?>
<div class="widefat">
    <h1><?php echo esc_html__( 'Bulk Product Uploader Settings', 'autuskey-bulk-upload' ); ?></h1>
    <hr />
    <form action="options.php" method="post">
        <?php
        // Display settings fields and sections
        settings_fields( 'bulk-upload-settings' );
        do_settings_sections( 'bulk-upload-settings' );

        ?>
        <table class="form-table">
            <tr>
                <th scope="row"><?php echo esc_html__( 'Discount', 'autuskey-bulk-upload' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="atbu_op1" <?php echo esc_attr( get_option( 'atbu_op1' ) ) === 'on' ? 'checked="checked"' : ''; ?> />
                        <?php echo esc_html__( 'Enable Discount', 'autuskey-bulk-upload' ); ?>
                    </label>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php echo esc_html__( 'SKU', 'autuskey-bulk-upload' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="atbu_op2" <?php echo esc_attr( get_option( 'atbu_op2' ) ) === 'on' ? 'checked="checked"' : ''; ?> />
                        <?php echo esc_html__( 'Enable SKU', 'autuskey-bulk-upload' ); ?>
                    </label>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php echo esc_html__( 'Manage Stock', 'autuskey-bulk-upload' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="atbu_op3" <?php echo esc_attr( get_option( 'atbu_op3' ) ) === 'on' ? 'checked="checked"' : ''; ?> />
                        <?php echo esc_html__( 'Enable Stock Management', 'autuskey-bulk-upload' ); ?>
                    </label>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php echo esc_html__( 'Manage Shipping', 'autuskey-bulk-upload' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="atbu_op5" <?php echo esc_attr( get_option( 'atbu_op5' ) ) === 'on' ? 'checked="checked"' : ''; ?> />
                        <?php echo esc_html__( 'Enable Shipping Management', 'autuskey-bulk-upload' ); ?>
                    </label>
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    <?php submit_button(); ?>
                </td>
            </tr>
        </table>
    </form>
</div>
