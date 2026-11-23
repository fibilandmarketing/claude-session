<?php
/**
 * جمع‌آوری اطلاعات مشتریان از سفارش‌ها و ادغام بر اساس شماره موبایل.
 */

defined( 'ABSPATH' ) || exit;

class WCCEE_Exporter {

	/** مقدار جایگزین برای سفارش‌هایی که روش پرداخت ندارند (مثلاً ثبت دستی). */
	const NO_PAYMENT = '__none__';

	const BATCH_SIZE = 200;

	/** @var array */
	private $args;

	/** @var array کش نام خودرو برای هر محصول. */
	private $car_cache = array();

	/** @var array کش اجداد هر دسته. */
	private $ancestor_cache = array();

	/**
	 * @param array $args {
	 *     @type string[] $payment_methods شناسه درگاه‌ها (برای «بدون روش پرداخت» از NO_PAYMENT استفاده شود).
	 *     @type string[] $statuses        وضعیت‌ها با پیشوند wc- .
	 *     @type string   $date_from       Y-m-d میلادی یا null.
	 *     @type string   $date_to         Y-m-d میلادی یا null.
	 *     @type int      $car_parent      شناسه دسته مادر خودروها (۰ = خودکار).
	 * }
	 */
	public function __construct( array $args ) {
		$this->args = wp_parse_args(
			$args,
			array(
				'payment_methods' => array(),
				'statuses'        => array(),
				'date_from'       => null,
				'date_to'         => null,
				'car_parent'      => 0,
			)
		);
	}

	/**
	 * @return array لیست مشتریان؛ هر آیتم شامل name, phone, count, methods[], cars[], state, city, total, first, last
	 */
	public function collect() {
		$payment_filter = array_flip( $this->args['payment_methods'] );
		$customers      = array();
		$page           = 1;

		do {
			$query = array(
				'type'    => 'shop_order',
				'status'  => $this->args['statuses'],
				'limit'   => self::BATCH_SIZE,
				'paged'   => $page,
				'orderby' => 'ID',
				'order'   => 'ASC',
			);
			$date = $this->date_query();
			if ( $date ) {
				$query['date_created'] = $date;
			}

			$orders = wc_get_orders( $query );

			foreach ( $orders as $order ) {
				if ( ! $order instanceof WC_Order ) {
					continue;
				}
				$method_id = (string) $order->get_payment_method();
				$filter_id = '' === $method_id ? self::NO_PAYMENT : $method_id;
				if ( ! isset( $payment_filter[ $filter_id ] ) ) {
					continue;
				}
				$this->add_order( $customers, $order, $method_id );
			}

			$fetched = count( $orders );
			unset( $orders );
			if ( function_exists( 'wp_cache_flush_runtime' ) ) {
				wp_cache_flush_runtime();
			}
			++$page;
		} while ( self::BATCH_SIZE === $fetched );

		$customers = array_values( $customers );

		// بیشترین تعداد خرید بالاتر؛ در تساوی، آخرین خرید جدیدتر بالاتر.
		usort(
			$customers,
			function ( $a, $b ) {
				if ( $a['count'] !== $b['count'] ) {
					return $b['count'] - $a['count'];
				}
				return $b['last'] <=> $a['last'];
			}
		);

		return $customers;
	}

	private function date_query() {
		$from = $this->args['date_from'];
		$to   = $this->args['date_to'];
		if ( $from && $to ) {
			return $from . '...' . $to;
		}
		if ( $from ) {
			return '>=' . $from;
		}
		if ( $to ) {
			return '<=' . $to;
		}
		return null;
	}

	private function add_order( array &$customers, WC_Order $order, $method_id ) {
		$raw_phone = $order->get_billing_phone();
		if ( '' === trim( (string) $raw_phone ) && method_exists( $order, 'get_shipping_phone' ) ) {
			$raw_phone = $order->get_shipping_phone();
		}
		$phone = wccee_normalize_phone( $raw_phone );
		$email = strtolower( trim( (string) $order->get_billing_email() ) );

		if ( '' !== $phone ) {
			$key = 'p:' . $phone;
		} elseif ( '' !== $email ) {
			$key = 'e:' . $email;
		} elseif ( $order->get_customer_id() ) {
			$key = 'u:' . $order->get_customer_id();
		} else {
			$key = 'o:' . $order->get_id();
		}

		$created = $order->get_date_created();
		$ts      = $created ? $created->getTimestamp() : 0;
		$ymd     = $created ? $created->date( 'Y-m-d' ) : '';

		if ( ! isset( $customers[ $key ] ) ) {
			$customers[ $key ] = array(
				'name'       => '',
				'phone'      => $phone,
				'count'      => 0,
				'methods'    => array(),
				'cars'       => array(),
				'state'      => '',
				'city'       => '',
				'total'      => 0.0,
				'first'      => PHP_INT_MAX,
				'first_ymd'  => '',
				'last'       => -1,
				'last_ymd'   => '',
			);
		}
		$c = &$customers[ $key ];

		++$c['count'];
		$c['total'] += (float) $order->get_total();

		$title = trim( wp_strip_all_tags( (string) $order->get_payment_method_title() ) );
		if ( '' === $title ) {
			$title = '' !== $method_id ? $method_id : 'بدون روش پرداخت';
		}
		$c['methods'][ $title ] = true;

		foreach ( $order->get_items( 'line_item' ) as $item ) {
			foreach ( $this->car_names_for_item( $item ) as $car ) {
				$c['cars'][ $car ] = true;
			}
		}

		if ( $ts < $c['first'] ) {
			$c['first']     = $ts;
			$c['first_ymd'] = $ymd;
		}

		// نام، استان و شهر از جدیدترین سفارشی که مقدار دارد گرفته می‌شود.
		$name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		if ( '' === $name ) {
			$name = trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() );
		}
		$is_newest = $ts >= $c['last'];
		if ( '' !== $name && ( $is_newest || '' === $c['name'] ) ) {
			$c['name'] = $name;
		}
		$state = $this->state_name( $order->get_billing_country(), $order->get_billing_state() );
		if ( '' !== $state && ( $is_newest || '' === $c['state'] ) ) {
			$c['state'] = $state;
		}
		$city = trim( (string) $order->get_billing_city() );
		if ( '' !== $city && ( $is_newest || '' === $c['city'] ) ) {
			$c['city'] = $city;
		}
		if ( $is_newest ) {
			$c['last']     = $ts;
			$c['last_ymd'] = $ymd;
		}
		unset( $c );
	}

	private function state_name( $country, $state ) {
		$state = (string) $state;
		if ( '' === $state ) {
			return '';
		}
		$country = $country ? $country : 'IR';
		$states  = WC()->countries ? WC()->countries->get_states( $country ) : array();
		if ( is_array( $states ) && isset( $states[ $state ] ) ) {
			return html_entity_decode( $states[ $state ], ENT_QUOTES, 'UTF-8' );
		}
		return $state;
	}

	/**
	 * نام خودرو(ها) برای یک قلم سفارش، از روی دسته‌بندی محصول.
	 * اگر محصول پاک شده یا دسته خودرو نداشته باشد، نام کامل قلم برگردانده می‌شود تا داده‌ای گم نشود.
	 */
	private function car_names_for_item( $item ) {
		$product_id = method_exists( $item, 'get_product_id' ) ? (int) $item->get_product_id() : 0; // برای متغیرها، شناسه محصول مادر است.
		$names      = $product_id ? $this->car_names_for_product( $product_id ) : array();
		if ( empty( $names ) ) {
			$fallback = trim( wp_strip_all_tags( (string) $item->get_name() ) );
			return '' === $fallback ? array() : array( $fallback );
		}
		return $names;
	}

	private function car_names_for_product( $product_id ) {
		if ( isset( $this->car_cache[ $product_id ] ) ) {
			return $this->car_cache[ $product_id ];
		}

		$terms = get_the_terms( $product_id, 'product_cat' );
		if ( ! is_array( $terms ) ) {
			$terms = array();
		}

		$parent     = (int) $this->args['car_parent'];
		$default_id = (int) get_option( 'default_product_cat', 0 );
		$candidates = array();

		foreach ( $terms as $term ) {
			$tid = (int) $term->term_id;
			if ( $parent ) {
				// فقط زیرمجموعه‌های دسته مادر خودروها (خود دسته مادر حساب نمی‌شود).
				if ( $tid === $parent || ! in_array( $parent, $this->ancestors( $tid ), true ) ) {
					continue;
				}
			} elseif ( $tid === $default_id ) {
				continue; // «دسته‌بندی نشده»
			}
			$candidates[ $tid ] = $term;
		}

		// اگر هم «پراید» و هم زیرمجموعه‌اش «پراید 131» انتخاب شده باشد، فقط دقیق‌ترین (پراید 131) می‌ماند.
		$ancestor_ids = array();
		foreach ( array_keys( $candidates ) as $tid ) {
			foreach ( $this->ancestors( $tid ) as $aid ) {
				$ancestor_ids[ $aid ] = true;
			}
		}

		$names = array();
		foreach ( $candidates as $tid => $term ) {
			if ( isset( $ancestor_ids[ $tid ] ) ) {
				continue;
			}
			$names[] = html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
		}

		$this->car_cache[ $product_id ] = $names;
		return $names;
	}

	private function ancestors( $term_id ) {
		if ( ! isset( $this->ancestor_cache[ $term_id ] ) ) {
			$this->ancestor_cache[ $term_id ] = array_map( 'intval', get_ancestors( $term_id, 'product_cat', 'taxonomy' ) );
		}
		return $this->ancestor_cache[ $term_id ];
	}
}
