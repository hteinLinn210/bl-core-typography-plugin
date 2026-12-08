<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap bl-typography-admin-wrap">
    <div class="plugin-heading-wrap">
        <h1>Bold Label Core Typography</h1>
        
        <?php if (!empty($upload_message)): ?>
            <div class="notice notice-<?php echo esc_attr($upload_status); ?> bl-typography-notice is-dismissible">
                <p><?php echo esc_html($upload_message); ?></p>
            </div>
        <?php endif; ?>
        
        <p>Review the fonts available for your Heading and Body elements.</p>
    </div>
    
    <table class="form-table" role="presentation">
        <tbody>
            <?php include plugin_dir_path(__FILE__) . 'assign-fonts.php'; ?>
            <?php include plugin_dir_path(__FILE__) . 'uploaded-fonts.php'; ?>
            <?php include plugin_dir_path(__FILE__) . 'upload-font.php'; ?>
        </tbody>
    </table>
</div>
