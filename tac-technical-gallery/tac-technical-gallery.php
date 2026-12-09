<?php
/**
 * Plugin Name:       TAC Technical Gallery
 * Description:       گالری تصاویر فنی اختصاصی هر محصول ووکامرس با کارت‌های تابلویی زنجیردار (Skeuomorphic)، تنظیمات رنگ و لایت‌باکس دسترس‌پذیر. شورت‌کد: [tac_technical_gallery]
 * Version:           2.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            TAC Group
 * Author URI:        https://tacgroup.ir
 * Text Domain:       tac-technical-gallery
 * License:           GPLv2 or later
 */

defined('ABSPATH') || exit;

if (defined('TAC_TG_VERSION')) {
    return; // Another copy of this plugin is already loaded.
}

define('TAC_TG_VERSION', '2.0.0');
define('TAC_TG_FILE', __FILE__);
define('TAC_TG_DIR', plugin_dir_path(__FILE__));
define('TAC_TG_URL', plugin_dir_url(__FILE__));

/*
 * The old single-file MU plugin (1.x) registers the same shortcode, meta box and
 * save handler. MU plugins load first, so if it is still present we stay idle and
 * tell the administrator instead of running both side by side.
 */
if (class_exists('TAC_Product_Technical_Gallery', false)) {
    add_action('admin_notices', static function () {
        if (!current_user_can('activate_plugins')) {
            return;
        }
        echo '<div class="notice notice-error"><p><strong>TAC Technical Gallery:</strong> '
            . esc_html__('نسخه قدیمی (MU Plugin) هنوز در پوشه wp-content/mu-plugins وجود دارد. فایل tac-product-technical-gallery.php را از آن پوشه حذف کنید تا افزونه جدید فعال شود. اطلاعات گالری محصولات حفظ می‌شود.', 'tac-technical-gallery')
            . '</p></div>';
    });
    return;
}

require_once TAC_TG_DIR . 'includes/class-tac-tg-settings.php';
require_once TAC_TG_DIR . 'includes/class-tac-tg-frontend.php';

if (is_admin()) {
    require_once TAC_TG_DIR . 'includes/class-tac-tg-admin.php';
    TAC_TG_Admin::init();
}

TAC_TG_Settings::init();
TAC_TG_Frontend::init();

register_activation_hook(__FILE__, ['TAC_TG_Settings', 'maybe_migrate']);
