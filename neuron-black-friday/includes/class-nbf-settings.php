<?php
/**
 * Settings storage: defaults from the schema, schema-driven sanitising, merge on read.
 *
 * @package NeuronBlackFriday
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings API.
 */
class NBF_Settings {

	const MAX_ITEMS = 60;

	/** @var array|null */
	private static $cache = null;

	/** Default value for a single field definition. */
	private static function field_default( array $f ) {
		if ( array_key_exists( 'default', $f ) ) {
			return $f['default'];
		}
		switch ( $f['type'] ) {
			case 'toggle':
				return false;
			case 'number':
			case 'page':
				return 0;
			case 'repeater':
				return array();
			case 'select':
				return isset( $f['options'] ) ? (string) key( $f['options'] ) : '';
			default:
				return '';
		}
	}

	/** Defaults for a list of fields (one section or one repeater item). */
	private static function fields_defaults( array $fields ) {
		$out = array();
		foreach ( $fields as $f ) {
			if ( empty( $f['key'] ) ) {
				continue;
			}
			$out[ $f['key'] ] = self::field_default( $f );
		}
		return $out;
	}

	/** Full default content. */
	public static function defaults() {
		$out = array();
		foreach ( nbf_schema() as $sec ) {
			$out[ $sec['id'] ] = self::fields_defaults( $sec['fields'] );
			if ( ! empty( $sec['toggle'] ) ) {
				$out[ $sec['id'] ]['_on'] = true;
			}
		}
		return $out;
	}

	/** Saved settings merged over defaults (cached per request). */
	public static function get() {
		if ( null === self::$cache ) {
			$saved       = get_option( NBF_OPTION, array() );
			self::$cache = self::sanitize( is_array( $saved ) ? $saved : array() );
		}
		return self::$cache;
	}

	/** Persist (input is sanitised first). Returns the clean array. */
	public static function save( $input ) {
		$clean = self::sanitize( is_array( $input ) ? $input : array() );
		update_option( NBF_OPTION, $clean );
		self::$cache = $clean;
		return $clean;
	}

	/**
	 * Sanitise a whole settings array against the schema. Missing keys fall back to defaults,
	 * unknown keys are dropped.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function sanitize( array $input ) {
		$out = array();
		foreach ( nbf_schema() as $sec ) {
			$id  = $sec['id'];
			$raw = isset( $input[ $id ] ) && is_array( $input[ $id ] ) ? $input[ $id ] : array();
			$out[ $id ] = self::sanitize_fields( $sec['fields'], $raw, true );
			if ( ! empty( $sec['toggle'] ) ) {
				$out[ $id ]['_on'] = array_key_exists( '_on', $raw ) ? self::to_bool( $raw['_on'] ) : true;
			}
		}
		return $out;
	}

	/**
	 * Sanitise a set of fields.
	 *
	 * @param array $fields        Field definitions.
	 * @param array $raw           Raw values.
	 * @param bool  $use_defaults  Fill missing keys with schema defaults (sections) or blanks (repeater items).
	 */
	private static function sanitize_fields( array $fields, array $raw, $use_defaults ) {
		$out = array();
		foreach ( $fields as $f ) {
			if ( empty( $f['key'] ) ) {
				continue;
			}
			$k = $f['key'];
			if ( ! array_key_exists( $k, $raw ) ) {
				$out[ $k ] = $use_defaults ? self::field_default( $f ) : self::blank( $f );
				continue;
			}
			$out[ $k ] = self::sanitize_value( $f, $raw[ $k ] );
		}
		return $out;
	}

	/** Empty value for a field inside a new repeater item. */
	private static function blank( array $f ) {
		switch ( $f['type'] ) {
			case 'toggle':
				return false;
			case 'number':
			case 'page':
				return 0;
			case 'repeater':
				return array();
			case 'select':
				return isset( $f['options'] ) ? (string) key( $f['options'] ) : '';
			default:
				return '';
		}
	}

	private static function to_bool( $v ) {
		return in_array( $v, array( true, 1, '1', 'true', 'on', 'yes' ), true );
	}

	/** Sanitise one value by type. */
	private static function sanitize_value( array $f, $v ) {
		switch ( $f['type'] ) {
			case 'toggle':
				return self::to_bool( $v );

			case 'number':
				$n = is_numeric( nbf_latin_digits( $v ) ) ? (float) nbf_latin_digits( $v ) : (float) self::field_default( $f );
				if ( isset( $f['min'] ) ) {
					$n = max( (float) $f['min'], $n );
				}
				if ( isset( $f['max'] ) ) {
					$n = min( (float) $f['max'], $n );
				}
				return $n == (int) $n ? (int) $n : $n; // phpcs:ignore Universal.Operators.StrictComparisons

			case 'page':
				return absint( $v );

			case 'price':
				return preg_replace( '/[^0-9]/', '', nbf_latin_digits( is_scalar( $v ) ? $v : '' ) );

			case 'datetime':
				$v = is_scalar( $v ) ? trim( nbf_latin_digits( $v ) ) : '';
				return preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $v ) ? $v : (string) self::field_default( $f );

			case 'select':
				$v = is_scalar( $v ) ? (string) $v : '';
				return isset( $f['options'][ $v ] ) ? $v : (string) self::field_default( $f );

			case 'slug':
				return sanitize_title( is_scalar( $v ) ? $v : '' );

			case 'url':
				$v = is_scalar( $v ) ? trim( $v ) : '';
				if ( '' === $v ) {
					return '';
				}
				if ( '#' === $v[0] ) {
					return '#' . preg_replace( '/[^A-Za-z0-9_\-]/', '', substr( $v, 1 ) );
				}
				return esc_url_raw( $v );

			case 'image':
				$v = is_scalar( $v ) ? trim( $v ) : '';
				if ( 0 === strpos( $v, 'nbf:' ) ) {
					return 'nbf:' . preg_replace( '/[^A-Za-z0-9_\-\.\/]/', '', str_replace( '..', '', substr( $v, 4 ) ) );
				}
				return esc_url_raw( $v );

			case 'textarea':
				return sanitize_textarea_field( is_scalar( $v ) ? $v : '' );

			case 'rich':
				return wp_kses( is_scalar( $v ) ? trim( $v ) : '', nbf_allowed_html() );

			case 'repeater':
				if ( ! is_array( $v ) ) {
					return array();
				}
				$items = array();
				foreach ( array_slice( array_values( $v ), 0, self::MAX_ITEMS ) as $item ) {
					if ( is_array( $item ) ) {
						$items[] = self::sanitize_fields( $f['fields'], $item, false );
					}
				}
				return $items;

			case 'text':
			case 'heading':
			default:
				return sanitize_text_field( is_scalar( $v ) ? $v : '' );
		}
	}
}
