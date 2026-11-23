<?php
/**
 * Plugin Name:       خروجی اکسل مشتریان ووکامرس
 * Description:       خروجی اکسل از خریداران سایت بدون شماره تکراری؛ همراه با تعداد دفعات خرید، روش پرداخت، نام خودرو (از دسته‌بندی محصول) و فیلتر روش پرداخت، بازه تاریخ شمسی و وضعیت سفارش.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * WC requires at least: 6.0
 * Text Domain:       wc-customer-excel-export
 */

defined( 'ABSPATH' ) || exit;

define( 'WCCEE_VERSION', '1.0.0' );
define( 'WCCEE_DIR', plugin_dir_path( __FILE__ ) );

// سازگاری با HPOS (جدول جدید سفارش‌های ووکامرس).
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

require_once WCCEE_DIR . 'includes/functions.php';
require_once WCCEE_DIR . 'includes/class-wccee-xlsx-writer.php';
require_once WCCEE_DIR . 'includes/class-wccee-exporter.php';
require_once WCCEE_DIR . 'includes/class-wccee-admin.php';

add_action(
	'plugins_loaded',
	function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				function () {
					echo '<div class="notice notice-error"><p>افزونه «خروجی اکسل مشتریان» برای کار کردن به ووکامرس نیاز دارد.</p></div>';
				}
			);
			return;
		}
		if ( is_admin() ) {
			new WCCEE_Admin();
		}
	}
);
