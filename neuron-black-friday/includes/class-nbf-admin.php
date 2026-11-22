<?php
/**
 * Admin: menu, the content-manager app, and its AJAX endpoints (save / preview / create page).
 *
 * @package NeuronBlackFriday
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin controller.
 */
class NBF_Admin {

	const CAP   = 'manage_options';
	const NONCE = 'nbf_admin';

	/** @var string */
	private static $hook = '';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_ajax_nbf_save', array( __CLASS__, 'ajax_save' ) );
		add_action( 'wp_ajax_nbf_preview', array( __CLASS__, 'ajax_preview' ) );
		add_action( 'wp_ajax_nbf_create_page', array( __CLASS__, 'ajax_create_page' ) );
	}

	public static function menu() {
		$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#a7aaad" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		self::$hook = add_menu_page( 'لندینگ بلک فرایدی', 'بلک فرایدی', self::CAP, 'nbf', array( __CLASS__, 'page' ), $icon, 58 );
	}

	/** Pages for the landing-page picker. */
	private static function pages() {
		$out = array();
		foreach ( get_pages( array( 'post_status' => 'publish,draft,private' ) ) as $p ) {
			$out[] = array(
				'id'     => (int) $p->ID,
				'title'  => $p->post_title ? $p->post_title : '(بدون عنوان)',
				'status' => $p->post_status,
			);
		}
		return $out;
	}

	/** Public URL of the landing (or empty). */
	private static function view_url( array $s ) {
		$id = (int) $s['general']['page_id'];
		return $id ? (string) get_permalink( $id ) : '';
	}

	public static function assets( $hook ) {
		if ( $hook !== self::$hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'nbf-admin', NBF_URL . 'assets/admin/admin.css', array(), NBF_VERSION );
		wp_enqueue_script( 'nbf-admin', NBF_URL . 'assets/admin/admin.js', array(), NBF_VERSION, true );

		$s = NBF_Settings::get();
		wp_localize_script(
			'nbf-admin',
			'NBF_ADMIN',
			array(
				'schema'    => nbf_schema(),
				'data'      => $s,
				'defaults'  => NBF_Settings::defaults(),
				'pages'     => self::pages(),
				'assetBase' => NBF_URL . 'assets/',
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( self::NONCE ),
				'viewUrl'   => self::view_url( $s ),
				'editPage'  => admin_url( 'post.php?action=edit&post=' ),
				'version'   => NBF_VERSION,
			)
		);
	}

	public static function page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		echo '<div class="wrap nbfa-wrap"><h1 class="screen-reader-text">لندینگ بلک فرایدی</h1><div id="nbf-admin-app" class="nbfa"><div class="nbfa-boot"><span></span>در حال بارگذاری پنل…</div></div>';
		echo '<noscript><p>برای مدیریت لندینگ، جاوااسکریپت مرورگر را فعال کنید.</p></noscript></div>';
	}

	/** Shared guard for AJAX endpoints. */
	private static function guard() {
		check_ajax_referer( self::NONCE );
		if ( ! current_user_can( self::CAP ) ) {
			wp_send_json_error( array( 'message' => 'دسترسی کافی ندارید.' ), 403 );
		}
	}

	/** Decode the JSON payload sent by the app. */
	private static function payload() {
		$raw  = isset( $_POST['data'] ) ? wp_unslash( $_POST['data'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked in guard(); sanitised by NBF_Settings::sanitize().
		$data = json_decode( (string) $raw, true );
		if ( ! is_array( $data ) ) {
			wp_send_json_error( array( 'message' => 'داده‌های ارسالی معتبر نیست.' ), 400 );
		}
		return $data;
	}

	public static function ajax_save() {
		self::guard();
		$clean = NBF_Settings::save( self::payload() );
		wp_send_json_success(
			array(
				'data'    => $clean,
				'viewUrl' => self::view_url( $clean ),
			)
		);
	}

	public static function ajax_preview() {
		self::guard();
		$clean = NBF_Settings::sanitize( self::payload() );
		set_transient( 'nbf_draft_' . get_current_user_id(), $clean, HOUR_IN_SECONDS );
		$base = self::view_url( $clean );
		wp_send_json_success(
			array(
				'url' => add_query_arg(
					array(
						'nbf_preview' => 1,
						'_nbfnonce'   => wp_create_nonce( 'nbf_preview' ),
					),
					$base ? $base : home_url( '/' )
				),
			)
		);
	}

	public static function ajax_create_page() {
		self::guard();
		if ( ! current_user_can( 'publish_pages' ) ) {
			wp_send_json_error( array( 'message' => 'اجازهٔ ساخت برگه ندارید.' ), 403 );
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'بلک فرایدی نورون',
				'post_name'    => 'black-friday',
				'post_content' => '',
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			wp_send_json_error( array( 'message' => $id->get_error_message() ), 500 );
		}
		$s                        = NBF_Settings::get();
		$s['general']['page_id']  = (int) $id;
		$clean                    = NBF_Settings::save( $s );
		wp_send_json_success(
			array(
				'id'      => (int) $id,
				'pages'   => self::pages(),
				'viewUrl' => self::view_url( $clean ),
			)
		);
	}
}
