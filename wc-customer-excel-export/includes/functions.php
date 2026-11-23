<?php
/**
 * توابع کمکی: تبدیل اعداد، نرمال‌سازی موبایل و تبدیل تاریخ شمسی/میلادی.
 */

defined( 'ABSPATH' ) || exit;

/**
 * تبدیل اعداد فارسی و عربی به انگلیسی.
 */
function wccee_to_en_digits( $value ) {
	$fa = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
	$ar = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
	$en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
	return str_replace( $ar, $en, str_replace( $fa, $en, (string) $value ) );
}

/**
 * یکسان‌سازی شماره موبایل تا شماره‌های تکراری با شکل‌های مختلف یکی شوند.
 * مثال: +989121234567 ، 00989121234567 ، 9121234567 ، ۰۹۱۲۱۲۳۴۵۶۷  →  09121234567
 */
function wccee_normalize_phone( $phone ) {
	$digits = preg_replace( '/\D+/', '', wccee_to_en_digits( $phone ) );
	if ( '' === $digits ) {
		return '';
	}
	if ( 0 === strpos( $digits, '0098' ) ) {
		$digits = '0' . substr( $digits, 4 );
	} elseif ( 0 === strpos( $digits, '98' ) && 12 === strlen( $digits ) ) {
		$digits = '0' . substr( $digits, 2 );
	} elseif ( 10 === strlen( $digits ) && '9' === $digits[0] ) {
		$digits = '0' . $digits;
	}
	return $digits;
}

/**
 * میلادی به شمسی.
 *
 * @return int[] array( سال, ماه, روز )
 */
function wccee_gregorian_to_jalali( $gy, $gm, $gd ) {
	$gy       = (int) $gy;
	$gm       = (int) $gm;
	$gd       = (int) $gd;
	$g_d_m    = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );
	$gy2      = ( $gm > 2 ) ? ( $gy + 1 ) : $gy;
	$days     = 355666 + ( 365 * $gy ) + intdiv( $gy2 + 3, 4 ) - intdiv( $gy2 + 99, 100 ) + intdiv( $gy2 + 399, 400 ) + $gd + $g_d_m[ $gm - 1 ];
	$jy       = -1595 + ( 33 * intdiv( $days, 12053 ) );
	$days    %= 12053;
	$jy      += 4 * intdiv( $days, 1461 );
	$days    %= 1461;
	if ( $days > 365 ) {
		$jy  += intdiv( $days - 1, 365 );
		$days = ( $days - 1 ) % 365;
	}
	if ( $days < 186 ) {
		$jm = 1 + intdiv( $days, 31 );
		$jd = 1 + ( $days % 31 );
	} else {
		$jm = 7 + intdiv( $days - 186, 30 );
		$jd = 1 + ( ( $days - 186 ) % 30 );
	}
	return array( $jy, $jm, $jd );
}

/**
 * شمسی به میلادی.
 *
 * @return int[] array( سال, ماه, روز )
 */
function wccee_jalali_to_gregorian( $jy, $jm, $jd ) {
	$jy   = (int) $jy + 1595;
	$jm   = (int) $jm;
	$jd   = (int) $jd;
	$days = -355668 + ( 365 * $jy ) + ( intdiv( $jy, 33 ) * 8 ) + intdiv( ( $jy % 33 ) + 3, 4 ) + $jd + ( ( $jm < 7 ) ? ( $jm - 1 ) * 31 : ( ( $jm - 7 ) * 30 ) + 186 );
	$gy   = 400 * intdiv( $days, 146097 );
	$days %= 146097;
	if ( $days > 36524 ) {
		--$days;
		$gy  += 100 * intdiv( $days, 36524 );
		$days %= 36524;
		if ( $days >= 365 ) {
			++$days;
		}
	}
	$gy   += 4 * intdiv( $days, 1461 );
	$days %= 1461;
	if ( $days > 365 ) {
		$gy  += intdiv( $days - 1, 365 );
		$days = ( $days - 1 ) % 365;
	}
	$gd    = $days + 1;
	$leap  = ( ( 0 === $gy % 4 && 0 !== $gy % 100 ) || 0 === $gy % 400 );
	$sal_a = array( 0, 31, $leap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31 );
	for ( $gm = 0; $gm < 13 && $gd > $sal_a[ $gm ]; $gm++ ) {
		$gd -= $sal_a[ $gm ];
	}
	return array( $gy, $gm, $gd );
}

/**
 * تبدیل تاریخ شمسی وارد شده توسط کاربر (مثل ۱۴۰۳/۰۱/۱۵) به Y-m-d میلادی.
 *
 * @return string|null|false  رشته خالی → null ، نامعتبر → false
 */
function wccee_parse_jalali_input( $value ) {
	$value = trim( wccee_to_en_digits( $value ) );
	if ( '' === $value ) {
		return null;
	}
	if ( ! preg_match( '/^(\d{4})\D+(\d{1,2})\D+(\d{1,2})$/', $value, $m ) ) {
		return false;
	}
	$jy = (int) $m[1];
	$jm = (int) $m[2];
	$jd = (int) $m[3];
	if ( $jy < 1300 || $jy > 1500 || $jm < 1 || $jm > 12 || $jd < 1 || $jd > 31 || ( $jm > 6 && $jd > 30 ) ) {
		return false;
	}
	list( $gy, $gm, $gd ) = wccee_jalali_to_gregorian( $jy, $jm, $jd );
	return sprintf( '%04d-%02d-%02d', $gy, $gm, $gd );
}

/**
 * تاریخ میلادی (Y-m-d) به رشته شمسی 1403/01/15.
 */
function wccee_format_jalali( $ymd ) {
	if ( ! $ymd || ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})/', $ymd, $m ) ) {
		return '';
	}
	list( $jy, $jm, $jd ) = wccee_gregorian_to_jalali( $m[1], $m[2], $m[3] );
	return sprintf( '%04d/%02d/%02d', $jy, $jm, $jd );
}
