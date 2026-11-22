<?php
/**
 * Front end: routes the chosen page to the full-screen landing, enqueues assets,
 * serves the admin's unsaved preview and the [neuron_black_friday] shortcode.
 *
 * @package NeuronBlackFriday
 */

defined( 'ABSPATH' ) || exit;

/**
 * Front-end controller.
 */
class NBF_Frontend {

	/** @var bool Is the current request the full-page landing? */
	private static $is_landing = false;

	/** @var bool Is the current request a preview of unsaved admin content? */
	private static $is_preview = false;

	public static function init() {
		add_shortcode( 'neuron_black_friday', array( __CLASS__, 'shortcode' ) );
		add_action( 'template_redirect', array( __CLASS__, 'detect' ), 1 );
		add_filter( 'template_include', array( __CLASS__, 'template' ), 99 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'strip_theme_styles' ), 9999 );
		add_filter( 'pre_get_document_title', array( __CLASS__, 'doc_title' ), 99 );
		add_action( 'wp_head', array( __CLASS__, 'head_meta' ), 2 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'display_post_states', array( __CLASS__, 'post_state' ), 10, 2 );
	}

	/** Settings used for this request (draft for an authorised preview). */
	public static function settings() {
		if ( self::$is_preview ) {
			$draft = get_transient( 'nbf_draft_' . get_current_user_id() );
			if ( is_array( $draft ) ) {
				return NBF_Settings::sanitize( $draft );
			}
		}
		return NBF_Settings::get();
	}

	/** Decide whether this request renders the landing. */
	public static function detect() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- verified below.
		if ( isset( $_GET['nbf_preview'], $_GET['_nbfnonce'] ) && current_user_can( 'manage_options' )
			&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_nbfnonce'] ) ), 'nbf_preview' ) ) {
			self::$is_preview = true;
			self::$is_landing = true;
			nocache_headers();
			add_filter( 'wp_robots', 'wp_robots_no_robots' );
			status_header( 200 );
			global $wp_query;
			if ( $wp_query ) {
				$wp_query->is_404 = false;
			}
			return;
		}
		// phpcs:enable

		$page_id = (int) NBF_Settings::get()['general']['page_id'];
		if ( $page_id && is_page( $page_id ) ) {
			self::$is_landing = true;
		}
	}

	public static function template( $template ) {
		if ( self::$is_landing ) {
			return NBF_DIR . 'templates/landing.php';
		}
		return $template;
	}

	/** Should the landing assets load on this request? */
	private static function needs_assets() {
		if ( self::$is_landing ) {
			return true;
		}
		$post = get_queried_object();
		return $post instanceof WP_Post && has_shortcode( (string) $post->post_content, 'neuron_black_friday' );
	}

	public static function enqueue() {
		if ( ! self::needs_assets() ) {
			return;
		}
		$s = self::settings();
		wp_enqueue_style( 'nbf-landing', NBF_URL . 'assets/css/landing.css', array(), NBF_VERSION );
		wp_enqueue_script( 'nbf-landing', NBF_URL . 'assets/js/landing.js', array(), NBF_VERSION, true );
		wp_localize_script( 'nbf-landing', 'NBF_CFG', self::js_config( $s ) );
	}

	/** Config the landing script needs. */
	public static function js_config( array $s ) {
		return array(
			'end'      => $s['general']['end'] . ':59+03:30',
			'shopUrl'  => $s['general']['shop_url'],
			'toast'    => $s['general']['toast_text'],
			'ended'    => $s['general']['ended_text'],
			'confetti' => (bool) $s['general']['confetti'],
			'copied'   => $s['codes']['copied_label'],
			'speed'    => (float) $s['tape']['speed'],
		);
	}

	/** Remove theme stylesheets on the full-page landing so it matches the design exactly. */
	public static function strip_theme_styles() {
		if ( ! self::$is_landing ) {
			return;
		}
		$s = self::settings();
		if ( ! empty( $s['general']['keep_theme_assets'] ) ) {
			return;
		}
		$keep = array( 'nbf-landing', 'admin-bar', 'dashicons' );
		$wp_styles = wp_styles();
		foreach ( (array) $wp_styles->queue as $handle ) {
			if ( ! in_array( $handle, $keep, true ) ) {
				wp_dequeue_style( $handle );
			}
		}
		remove_action( 'wp_head', 'wp_custom_css_cb', 101 );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
		remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
		remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );
	}

	public static function doc_title( $title ) {
		if ( self::$is_landing ) {
			$t = self::settings()['general']['doc_title'];
			if ( '' !== $t ) {
				return $t;
			}
		}
		return $title;
	}

	public static function head_meta() {
		if ( ! self::$is_landing ) {
			return;
		}
		echo '<meta name="theme-color" content="#07070A">' . "\n";
		$desc = self::settings()['general']['meta_desc'];
		if ( '' !== $desc && ! defined( 'WPSEO_VERSION' ) && ! class_exists( 'RankMath' ) ) {
			echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		}
		echo '<link rel="preload" as="font" type="font/ttf" crossorigin href="' . esc_url( NBF_URL . 'assets/fonts/Vazir-Bold.ttf' ) . '">' . "\n";
	}

	public static function body_class( $classes ) {
		if ( self::$is_landing ) {
			$classes[] = 'nbf-body';
		}
		return $classes;
	}

	/** Show «لندینگ بلک فرایدی» next to the page in Pages list. */
	public static function post_state( $states, $post ) {
		if ( (int) NBF_Settings::get()['general']['page_id'] === (int) $post->ID ) {
			$states['nbf'] = 'لندینگ بلک فرایدی';
		}
		return $states;
	}

	/** Render the landing markup with a given settings array. */
	public static function render( array $s ) {
		nbf_ctx( $s );
		ob_start();
		include NBF_DIR . 'templates/content.php';
		return ob_get_clean();
	}

	public static function shortcode() {
		$s = self::settings();
		if ( ! wp_style_is( 'nbf-landing', 'enqueued' ) ) {
			wp_enqueue_style( 'nbf-landing', NBF_URL . 'assets/css/landing.css', array(), NBF_VERSION );
			wp_enqueue_script( 'nbf-landing', NBF_URL . 'assets/js/landing.js', array(), NBF_VERSION, true );
			wp_localize_script( 'nbf-landing', 'NBF_CFG', self::js_config( $s ) );
		}
		return self::render( $s );
	}

	/** Is this a preview request? (used by the template) */
	public static function is_preview() {
		return self::$is_preview;
	}
}
