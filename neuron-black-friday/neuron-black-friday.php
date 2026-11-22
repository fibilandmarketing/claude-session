<?php
/**
 * Plugin Name:       لندینگ بلک فرایدی نورون
 * Plugin URI:        https://noroncar.ir/
 * Description:       لندینگ جشنوارهٔ بلک فرایدی نورون (ریسپانسیو، انیمیشن‌دار) با پنل مدیریت کامل محتوای هر سکشن. صفحهٔ لندینگ را از «بلک فرایدی ← تنظیمات کلی» انتخاب کنید یا از شورت‌کد [neuron_black_friday] استفاده کنید.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Neuron
 * Text Domain:       neuron-black-friday
 * License:           GPL-2.0-or-later
 *
 * @package NeuronBlackFriday
 */

defined( 'ABSPATH' ) || exit;

define( 'NBF_VERSION', '1.0.0' );
define( 'NBF_FILE', __FILE__ );
define( 'NBF_DIR', plugin_dir_path( __FILE__ ) );
define( 'NBF_URL', plugin_dir_url( __FILE__ ) );
define( 'NBF_OPTION', 'nbf_settings' );

require_once NBF_DIR . 'includes/helpers.php';
require_once NBF_DIR . 'includes/schema.php';
require_once NBF_DIR . 'includes/class-nbf-settings.php';
require_once NBF_DIR . 'includes/class-nbf-frontend.php';

if ( is_admin() ) {
	require_once NBF_DIR . 'includes/class-nbf-admin.php';
	NBF_Admin::init();
}
NBF_Frontend::init();

register_activation_hook(
	__FILE__,
	static function () {
		if ( false === get_option( NBF_OPTION, false ) ) {
			add_option( NBF_OPTION, NBF_Settings::defaults() );
		}
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=nbf' ) ) . '">مدیریت لندینگ</a>' );
		return $links;
	}
);
