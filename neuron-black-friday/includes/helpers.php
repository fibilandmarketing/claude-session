<?php
/**
 * Small, pure helpers used by the landing templates.
 *
 * @package NeuronBlackFriday
 */

defined( 'ABSPATH' ) || exit;

/**
 * Holds the settings array that is currently being rendered (saved or preview draft).
 *
 * @param array|null $set New context to store.
 * @return array
 */
function nbf_ctx( $set = null ) {
	static $ctx = array();
	if ( is_array( $set ) ) {
		$ctx = $set;
	}
	return $ctx;
}

/** Latin → Persian digits. */
function nbf_fa( $s ) {
	return strtr( (string) $s, array( '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹' ) );
}

/** Persian / Arabic digits → Latin digits. */
function nbf_latin_digits( $s ) {
	return strtr(
		(string) $s,
		array(
			'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
			'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
		)
	);
}

/** "12240000" → "۱۲٬۲۴۰٬۰۰۰". Non-numeric input is returned (escaped later) as typed. */
function nbf_price( $n ) {
	$digits = preg_replace( '/[^0-9]/', '', nbf_latin_digits( $n ) );
	if ( '' === $digits ) {
		return (string) $n;
	}
	return nbf_fa( number_format( (float) $digits, 0, '.', '٬' ) );
}

/** Resolve an image value: "nbf:img/x.webp" points to a bundled asset, anything else is a URL. */
function nbf_asset( $v ) {
	$v = (string) $v;
	if ( 0 === strpos( $v, 'nbf:' ) ) {
		return NBF_URL . 'assets/' . ltrim( substr( $v, 4 ), '/' );
	}
	return $v;
}

/** Replace {cash} / {inst} with the current discount codes. */
function nbf_ph( $s ) {
	$c = nbf_ctx();
	return strtr(
		(string) $s,
		array(
			'{cash}' => isset( $c['codes']['cash_code'] ) ? $c['codes']['cash_code'] : '',
			'{inst}' => isset( $c['codes']['inst_code'] ) ? $c['codes']['inst_code'] : '',
		)
	);
}

/** Tags allowed in "rich" (short formatted) fields. */
function nbf_allowed_html() {
	return array(
		'b'      => array(),
		'strong' => array(),
		'em'     => array(),
		'i'      => array(),
		'br'     => array(),
		'span'   => array( 'class' => true ),
		'a'      => array( 'href' => true, 'target' => true, 'rel' => true ),
	);
}

/** Plain text → escaped HTML (with code placeholders). */
function nbf_t( $s ) {
	return esc_html( nbf_ph( $s ) );
}

/** Short formatted text (b/em/br…) → safe HTML. */
function nbf_r( $s ) {
	return wp_kses( nbf_ph( $s ), nbf_allowed_html() );
}

/** Multi-line plain text → escaped HTML with <br>. */
function nbf_ml( $s ) {
	return nl2br( esc_html( nbf_ph( $s ) ), false );
}

/** Heading: *word* becomes the orange gradient highlight. */
function nbf_h( $s ) {
	$html = esc_html( nbf_ph( $s ) );
	return preg_replace( '/\*([^*]+)\*/u', '<span class="grad">$1</span>', $html );
}

/** Ticker text: Latin codes (e.g. BF15NOR) get LTR isolation. */
function nbf_tape_text( $s ) {
	$html = esc_html( nbf_ph( $s ) );
	return preg_replace( '/\b([A-Za-z][A-Za-z0-9+\-]{2,})\b/', '<span class="en">$1</span>', $html );
}

/** URL helper: empty falls back to the campaign shop URL. */
function nbf_url( $u ) {
	$u = trim( (string) $u );
	if ( '' === $u ) {
		$c = nbf_ctx();
		$u = isset( $c['general']['shop_url'] ) ? $c['general']['shop_url'] : '';
	}
	return esc_url( $u );
}

/** Is a section switched on? */
function nbf_on( $section ) {
	$c = nbf_ctx();
	return ! isset( $c[ $section ]['_on'] ) || ! empty( $c[ $section ]['_on'] );
}

/**
 * Inline stroke icons used by the design.
 *
 * @param string $name   Icon key.
 * @param int    $size   Pixel size.
 * @param string $stroke Stroke colour.
 * @param float  $sw     Stroke width.
 */
function nbf_icon( $name, $size = 20, $stroke = '#F48026', $sw = 2 ) {
	$p = array(
		'check'    => '<circle cx="12" cy="12" r="9"></circle><path d="M8 12.3l2.6 2.6L16 9.5"></path>',
		'cash'     => '<rect x="2.5" y="6" width="19" height="12" rx="2.5"></rect><circle cx="12" cy="12" r="2.6"></circle><path d="M6 9.5v5M18 9.5v5"></path>',
		'calendar' => '<rect x="3" y="4.5" width="18" height="16" rx="3"></rect><path d="M3 9.5h18M8 2.5v4M16 2.5v4"></path><path d="M7.5 13.5h2M11 13.5h2M14.5 13.5h2M7.5 17h2M11 17h2"></path>',
		'copy'     => '<rect x="8.5" y="8.5" width="12" height="12" rx="2.5"></rect><path d="M15.5 8.5V6a2.5 2.5 0 0 0-2.5-2.5H6A2.5 2.5 0 0 0 3.5 6v7A2.5 2.5 0 0 0 6 15.5h2.5"></path>',
		'clock'    => '<circle cx="12" cy="12" r="8.5"></circle><path d="M12 7.5V12l3 2"></path>',
		'next'     => '<path d="M5 12h14M13 6l6 6-6 6"></path>',
		'prev'     => '<path d="M19 12H5M11 6l-6 6 6 6"></path>',
		'gift'     => '<rect x="3" y="8" width="18" height="4.5" rx="1.2"></rect><path d="M5 12.5V20h14v-7.5M12 8v12"></path><path d="M12 8C10 4.5 6.5 4 6 6.2 5.6 8 9 8 12 8zM12 8c2-3.5 5.5-4 6-1.8.4 1.8-3 1.8-6 1.8z"></path>',
		'shield'   => '<path d="M12 3l7.5 3v5.5c0 4.6-3.2 8.3-7.5 9.5-4.3-1.2-7.5-4.9-7.5-9.5V6z"></path><path d="M9 12l2.2 2.2L15.5 10"></path>',
		'umbrella' => '<path d="M3 12a9 9 0 0 1 18 0z"></path><path d="M12 12v6.5a2 2 0 0 1-4 0"></path><path d="M12 3v-.5"></path>',
		'sim'      => '<path d="M7 3h7l4 4v14H7z"></path><rect x="9.5" y="11" width="6" height="6.5" rx="1"></rect>',
		'headset'  => '<path d="M4 14v-2a8 8 0 0 1 16 0v2"></path><rect x="3" y="14" width="4" height="6" rx="1.5"></rect><rect x="17" y="14" width="4" height="6" rx="1.5"></rect><path d="M19 20a3 3 0 0 1-3 2h-3"></path>',
		'truck'    => '<path d="M4 15.5V12l2-5h12l2 5v3.5"></path><path d="M3.5 15.5h17v3h-17z"></path><circle cx="7.5" cy="18.5" r="1.6"></circle><circle cx="16.5" cy="18.5" r="1.6"></circle><path d="M6.5 12h11"></path>',
		'plus'     => '<path d="M12 6v12M6 12h12"></path>',
		'pin'      => '<path d="M12 21s-6.5-6-6.5-11a6.5 6.5 0 0 1 13 0c0 5-6.5 11-6.5 11z"></path><circle cx="12" cy="10" r="2.4"></circle>',
		'wrench'   => '<path d="M14.5 6.5a4 4 0 0 0-5.3 5.3L4 17l3 3 5.2-5.2a4 4 0 0 0 5.3-5.3l-2.4 2.4-2.4-.6-.6-2.4z"></path>',
		'star'     => '<path d="M12 3.5l2.6 5.3 5.9.9-4.2 4.1 1 5.8L12 16.9l-5.3 2.7 1-5.8-4.2-4.1 5.9-.9z"></path>',
	);
	if ( ! isset( $p[ $name ] ) ) {
		$name = 'check';
	}
	return sprintf(
		'<svg width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="%2$s" stroke-width="%3$s" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%4$s</svg>',
		(int) $size,
		esc_attr( $stroke ),
		esc_attr( $sw ),
		$p[ $name ]
	);
}

/** Icon choices offered in the admin for the guarantee cards. */
function nbf_icon_choices() {
	return array(
		'shield'   => 'سپر (گارانتی)',
		'umbrella' => 'چتر (بیمه)',
		'sim'      => 'سیم‌کارت',
		'headset'  => 'هدست (پشتیبانی)',
		'truck'    => 'خودرو',
		'gift'     => 'هدیه',
		'pin'      => 'موقعیت',
		'wrench'   => 'نصب',
		'star'     => 'ستاره',
		'check'    => 'تیک',
	);
}

/**
 * Copy-code button exactly as in the design.
 *
 * @param string $code  Discount code.
 * @param string $label Small label on the chip.
 * @param string $style Optional inline style.
 */
function nbf_code_btn( $code, $label, $style = '' ) {
	if ( '' === trim( (string) $code ) ) {
		return '';
	}
	return sprintf(
		'<button type="button" class="code" data-copy="%1$s"%2$s aria-label="%3$s"><span class="code-t">%4$s</span><span class="code-c">%5$s<span>%6$s</span></span></button>',
		esc_attr( $code ),
		$style ? ' style="' . esc_attr( $style ) . '"' : '',
		esc_attr( 'کپی کد تخفیف ' . $code ),
		esc_html( $code ),
		nbf_icon( 'copy', 15, 'currentColor', 2 ),
		esc_html( $label )
	);
}

/** Sparkle used around the hero car. */
function nbf_spark( $style ) {
	static $n = 0;
	$n++;
	$id = 'nbfSp' . $n;
	return '<span class="spark" style="' . esc_attr( $style ) . '"><svg viewBox="0 0 48 48" aria-hidden="true"><defs><linearGradient id="' . $id . '" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#FFE0C2"></stop><stop offset=".5" stop-color="#FF9A45"></stop><stop offset="1" stop-color="#E05A0A"></stop></linearGradient></defs><path d="M24 2c2.2 11.6 10.4 19.8 22 22-11.6 2.2-19.8 10.4-22 22-2.2-11.6-10.4-19.8-22-22C13.6 21.8 21.8 13.6 24 2z" fill="url(#' . $id . ')"></path></svg></span>';
}
