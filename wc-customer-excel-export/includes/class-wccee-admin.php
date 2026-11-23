<?php
/**
 * صفحه مدیریت (ووکامرس ← خروجی اکسل مشتریان) و دانلود فایل.
 */

defined( 'ABSPATH' ) || exit;

class WCCEE_Admin {

	const PAGE   = 'wccee-export';
	const ACTION = 'wccee_export';
	const OPTION = 'wccee_last_settings';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ), 60 );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle_export' ) );
	}

	public function menu() {
		add_submenu_page(
			'woocommerce',
			'خروجی اکسل مشتریان',
			'خروجی اکسل مشتریان',
			'manage_woocommerce',
			self::PAGE,
			array( $this, 'render' )
		);
	}

	/**
	 * ستون‌های اضافه قابل انتخاب.
	 */
	public static function extra_columns() {
		return array(
			'state'      => 'استان',
			'city'       => 'شهر',
			'total'      => 'جمع مبلغ سفارش‌ها',
			'first_date' => 'تاریخ اولین خرید',
			'last_date'  => 'تاریخ آخرین خرید',
		);
	}

	/**
	 * همه روش‌های پرداختی که در سفارش‌ها استفاده شده‌اند + درگاه‌های نصب‌شده.
	 *
	 * @return array شناسه => عنوان
	 */
	public static function payment_methods() {
		global $wpdb;

		$methods = array();

		$hpos = class_exists( \Automattic\WooCommerce\Utilities\OrderUtil::class )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();

		if ( $hpos ) {
			$table = $wpdb->prefix . 'wc_orders';
			$rows  = $wpdb->get_results( "SELECT payment_method AS id, MAX(payment_method_title) AS title FROM {$table} WHERE type = 'shop_order' GROUP BY payment_method" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} else {
			$rows = $wpdb->get_results(
				"SELECT pm.meta_value AS id, MAX(pt.meta_value) AS title
				FROM {$wpdb->posts} p
				LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_payment_method'
				LEFT JOIN {$wpdb->postmeta} pt ON pt.post_id = p.ID AND pt.meta_key = '_payment_method_title'
				WHERE p.post_type = 'shop_order'
				GROUP BY pm.meta_value"
			);
		}

		foreach ( (array) $rows as $row ) {
			$id             = (string) $row->id;
			$key            = '' === $id ? WCCEE_Exporter::NO_PAYMENT : $id;
			$methods[ $key ] = (string) $row->title;
		}

		if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
			foreach ( WC()->payment_gateways()->payment_gateways() as $id => $gateway ) {
				$title = $gateway->get_title();
				if ( ! $title && ! empty( $gateway->method_title ) ) {
					$title = $gateway->method_title;
				}
				if ( ! isset( $methods[ $id ] ) || '' === $methods[ $id ] ) {
					$methods[ $id ] = (string) $title;
				}
			}
		}

		foreach ( $methods as $id => $title ) {
			$title = trim( wp_strip_all_tags( html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) ) );
			if ( WCCEE_Exporter::NO_PAYMENT === $id ) {
				$title = 'بدون روش پرداخت (مثلاً سفارش ثبت‌شده دستی)';
			}
			$methods[ $id ] = '' === $title ? $id : $title;
		}

		return $methods;
	}

	public function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$methods  = self::payment_methods();
		$statuses = wc_get_order_statuses();
		$extras   = self::extra_columns();
		$saved    = get_option( self::OPTION, array() );

		$sel_methods  = isset( $saved['payment_methods'] ) ? (array) $saved['payment_methods'] : array_keys( $methods );
		$sel_statuses = isset( $saved['statuses'] ) ? (array) $saved['statuses'] : array_keys( $statuses );
		$sel_extras   = isset( $saved['extras'] ) ? (array) $saved['extras'] : array();
		$car_parent   = isset( $saved['car_parent'] ) ? (int) $saved['car_parent'] : 0;

		$today = wccee_format_jalali( current_time( 'Y-m-d' ) );

		$messages = array(
			'empty'     => array( 'warning', 'با این فیلترها هیچ سفارشی پیدا نشد.' ),
			'baddate'   => array( 'error', 'تاریخ واردشده معتبر نیست. تاریخ را به شکل ۱۴۰۳/۰۱/۱۵ وارد کنید.' ),
			'nopayment' => array( 'error', 'حداقل یک روش پرداخت را انتخاب کنید.' ),
			'nostatus'  => array( 'error', 'حداقل یک وضعیت سفارش را انتخاب کنید.' ),
			'fail'      => array( 'error', 'ساخت فایل با خطا مواجه شد.' ),
		);
		$msg = isset( $_GET['wccee_msg'] ) ? sanitize_key( wp_unslash( $_GET['wccee_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap">
			<h1>خروجی اکسل مشتریان</h1>
			<p>از سفارش‌ها (با هر وضعیتی: موفق، لغو‌شده، ناموفق و…) فهرست خریداران را بدون شماره تکراری می‌سازد. هر شماره موبایل یک ردیف است و تعداد دفعات خرید در ستون جدا می‌آید.</p>

			<?php if ( isset( $messages[ $msg ] ) ) : ?>
				<div class="notice notice-<?php echo esc_attr( $messages[ $msg ][0] ); ?>"><p><?php echo esc_html( $messages[ $msg ][1] ); ?></p></div>
			<?php endif; ?>

			<?php if ( ! WCCEE_Xlsx_Writer::is_supported() ) : ?>
				<div class="notice notice-warning"><p>افزونه PHP «ZipArchive» روی سرور فعال نیست؛ خروجی به‌صورت CSV (قابل باز شدن در اکسل) ساخته می‌شود. برای خروجی xlsx از پشتیبانی هاست بخواهید php-zip را فعال کند.</p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wccee-form">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
				<?php wp_nonce_field( self::ACTION ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">روش پرداخت</th>
						<td>
							<p>
								<a href="#" class="button button-small" data-wccee-toggle="all" data-group="pm">انتخاب همه</a>
								<a href="#" class="button button-small" data-wccee-toggle="none" data-group="pm">هیچ‌کدام</a>
							</p>
							<fieldset>
								<?php foreach ( $methods as $id => $title ) : ?>
									<label style="display:block;margin:4px 0;">
										<input type="checkbox" name="payment_methods[]" data-group="pm" value="<?php echo esc_attr( $id ); ?>" <?php checked( in_array( (string) $id, array_map( 'strval', $sel_methods ), true ) ); ?>>
										<?php echo esc_html( $title ); ?>
										<?php if ( WCCEE_Exporter::NO_PAYMENT !== $id ) : ?>
											<code style="font-size:11px;"><?php echo esc_html( $id ); ?></code>
										<?php endif; ?>
									</label>
								<?php endforeach; ?>
							</fieldset>
							<p class="description">مثلاً فقط درگاه‌های نقدی را تیک بزنید تا خریداران ترب‌پی، اسنپ‌پی و… در خروجی نیایند (یا برعکس). تعداد خرید و محصولات هر مشتری فقط از سفارش‌های همین روش‌ها شمرده می‌شود.</p>
						</td>
					</tr>

					<tr>
						<th scope="row">بازه تاریخ (شمسی)</th>
						<td>
							از <input type="text" name="date_from" class="regular-text" style="width:130px;direction:ltr;text-align:center;" placeholder="1403/01/01" value="<?php echo esc_attr( isset( $saved['date_from_raw'] ) ? $saved['date_from_raw'] : '' ); ?>">
							تا <input type="text" name="date_to" class="regular-text" style="width:130px;direction:ltr;text-align:center;" placeholder="<?php echo esc_attr( $today ); ?>" value="<?php echo esc_attr( isset( $saved['date_to_raw'] ) ? $saved['date_to_raw'] : '' ); ?>">
							<p class="description">خالی بگذارید یعنی همه تاریخ‌ها. امروز: <?php echo esc_html( $today ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row">وضعیت سفارش</th>
						<td>
							<p>
								<a href="#" class="button button-small" data-wccee-toggle="all" data-group="st">انتخاب همه</a>
								<a href="#" class="button button-small" data-wccee-toggle="none" data-group="st">هیچ‌کدام</a>
							</p>
							<fieldset>
								<?php foreach ( $statuses as $key => $label ) : ?>
									<label style="display:inline-block;min-width:170px;margin:4px 0;">
										<input type="checkbox" name="statuses[]" data-group="st" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $sel_statuses, true ) ); ?>>
										<?php echo esc_html( $label ); ?>
									</label>
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="wccee_car_parent">دسته مادر خودروها</label></th>
						<td>
							<?php
							wp_dropdown_categories(
								array(
									'taxonomy'          => 'product_cat',
									'hide_empty'        => 0,
									'hierarchical'      => 1,
									'name'              => 'car_parent',
									'id'                => 'wccee_car_parent',
									'selected'          => $car_parent,
									'show_option_none'  => '— خودکار: دقیق‌ترین دسته هر محصول —',
									'option_none_value' => 0,
								)
							);
							?>
							<p class="description">نام خودرو از دسته‌بندی محصول خوانده می‌شود. اگر دسته‌های خودرو (مثل «پراید 131») زیرمجموعه یک دسته مادر هستند (مثل «خودروها» یا «برند خودرو»)، آن را انتخاب کنید تا دسته‌های دیگر (مثل «چراغ جلو») وارد خروجی نشوند.</p>
						</td>
					</tr>

					<tr>
						<th scope="row">ستون‌های اضافه</th>
						<td>
							<fieldset>
								<?php foreach ( $extras as $key => $label ) : ?>
									<label style="display:inline-block;min-width:170px;margin:4px 0;">
										<input type="checkbox" name="extras[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $sel_extras, true ) ); ?>>
										<?php echo esc_html( $label ); ?>
									</label>
								<?php endforeach; ?>
							</fieldset>
							<p class="description">ستون‌های ثابت: نام و نام خانوادگی، تعداد دفعات خرید، روش خرید، خودروها، شماره تلفن.</p>
						</td>
					</tr>
				</table>

				<?php submit_button( 'دانلود فایل اکسل', 'primary', 'submit', true ); ?>
			</form>
		</div>
		<script>
		(function () {
			document.querySelectorAll('[data-wccee-toggle]').forEach(function (btn) {
				btn.addEventListener('click', function (e) {
					e.preventDefault();
					var on = btn.getAttribute('data-wccee-toggle') === 'all';
					document.querySelectorAll('input[data-group="' + btn.getAttribute('data-group') + '"]').forEach(function (c) { c.checked = on; });
				});
			});
			document.getElementById('wccee-form').addEventListener('submit', function (e) {
				if (!document.querySelector('input[data-group="pm"]:checked')) { e.preventDefault(); alert('حداقل یک روش پرداخت را انتخاب کنید.'); return; }
				if (!document.querySelector('input[data-group="st"]:checked')) { e.preventDefault(); alert('حداقل یک وضعیت سفارش را انتخاب کنید.'); }
			});
		})();
		</script>
		<?php
	}

	private function back( $msg ) {
		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE, 'wccee_msg' => $msg ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function handle_export() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'دسترسی ندارید.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::ACTION );

		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below.
		$payment_methods = isset( $_POST['payment_methods'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['payment_methods'] ) ) : array();
		$statuses        = isset( $_POST['statuses'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['statuses'] ) ) : array();
		$extras          = isset( $_POST['extras'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['extras'] ) ) : array();
		$date_from_raw   = isset( $_POST['date_from'] ) ? sanitize_text_field( wp_unslash( $_POST['date_from'] ) ) : '';
		$date_to_raw     = isset( $_POST['date_to'] ) ? sanitize_text_field( wp_unslash( $_POST['date_to'] ) ) : '';
		$car_parent      = isset( $_POST['car_parent'] ) ? absint( $_POST['car_parent'] ) : 0;
		// phpcs:enable

		$statuses = array_values( array_intersect( $statuses, array_keys( wc_get_order_statuses() ) ) );
		$extras   = array_values( array_intersect( $extras, array_keys( self::extra_columns() ) ) );

		update_option(
			self::OPTION,
			array(
				'payment_methods' => $payment_methods,
				'statuses'        => $statuses,
				'extras'          => $extras,
				'car_parent'      => $car_parent,
				'date_from_raw'   => $date_from_raw,
				'date_to_raw'     => $date_to_raw,
			),
			false
		);

		if ( empty( $payment_methods ) ) {
			$this->back( 'nopayment' );
		}
		if ( empty( $statuses ) ) {
			$this->back( 'nostatus' );
		}

		$date_from = wccee_parse_jalali_input( $date_from_raw );
		$date_to   = wccee_parse_jalali_input( $date_to_raw );
		if ( false === $date_from || false === $date_to ) {
			$this->back( 'baddate' );
		}
		if ( $date_from && $date_to && $date_from > $date_to ) {
			list( $date_from, $date_to ) = array( $date_to, $date_from );
		}

		if ( function_exists( 'wc_set_time_limit' ) ) {
			wc_set_time_limit( 0 );
		}
		if ( function_exists( 'wp_raise_memory_limit' ) ) {
			wp_raise_memory_limit( 'admin' );
		}

		$exporter  = new WCCEE_Exporter(
			array(
				'payment_methods' => $payment_methods,
				'statuses'        => $statuses,
				'date_from'       => $date_from,
				'date_to'         => $date_to,
				'car_parent'      => $car_parent,
			)
		);
		$customers = $exporter->collect();

		if ( empty( $customers ) ) {
			$this->back( 'empty' );
		}

		list( $columns, $rows ) = self::build_table( $customers, $extras );

		$filename = 'customers-' . str_replace( '/', '-', wccee_format_jalali( current_time( 'Y-m-d' ) ) ) . '-' . current_time( 'His' );

		if ( WCCEE_Xlsx_Writer::is_supported() ) {
			$tmp = wp_tempnam( 'wccee' );
			if ( ! $tmp || ! WCCEE_Xlsx_Writer::write( $tmp, 'مشتریان', $columns, $rows ) ) {
				$this->back( 'fail' );
			}
			$this->send_file( $tmp, $filename . '.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
		}

		$this->send_csv( $columns, $rows, $filename . '.csv' );
	}

	/**
	 * @return array array( ستون‌ها, ردیف‌ها )
	 */
	public static function build_table( array $customers, array $extras ) {
		$extra_labels = self::extra_columns();

		$columns = array(
			array( 'title' => 'ردیف', 'width' => 7, 'type' => 'number' ),
			array( 'title' => 'نام و نام خانوادگی', 'width' => 26 ),
			array( 'title' => 'تعداد دفعات خرید', 'width' => 15, 'type' => 'number' ),
			array( 'title' => 'روش خرید', 'width' => 30 ),
			array( 'title' => 'خودروها (محصولات خریداری‌شده)', 'width' => 45 ),
			array( 'title' => 'شماره تلفن', 'width' => 16 ),
		);
		$widths  = array( 'state' => 16, 'city' => 16, 'total' => 18, 'first_date' => 16, 'last_date' => 16 );
		foreach ( $extras as $key ) {
			$columns[] = array(
				'title' => $extra_labels[ $key ],
				'width' => $widths[ $key ],
				'type'  => 'total' === $key ? 'money' : 'text',
			);
		}

		$rows = array();
		$i    = 0;
		foreach ( $customers as $c ) {
			$row = array(
				++$i,
				$c['name'],
				$c['count'],
				implode( '، ', array_keys( $c['methods'] ) ),
				implode( '، ', array_keys( $c['cars'] ) ),
				$c['phone'],
			);
			foreach ( $extras as $key ) {
				switch ( $key ) {
					case 'state':
						$row[] = $c['state'];
						break;
					case 'city':
						$row[] = $c['city'];
						break;
					case 'total':
						$row[] = round( $c['total'] );
						break;
					case 'first_date':
						$row[] = wccee_format_jalali( $c['first_ymd'] );
						break;
					case 'last_date':
						$row[] = wccee_format_jalali( $c['last_ymd'] );
						break;
				}
			}
			$rows[] = $row;
		}

		return array( $columns, $rows );
	}

	private function clean_buffers() {
		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}
	}

	private function send_file( $path, $filename, $mime ) {
		$this->clean_buffers();
		nocache_headers();
		header( 'Content-Type: ' . $mime );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Content-Length: ' . filesize( $path ) );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		wp_delete_file( $path );
		exit;
	}

	private function send_csv( array $columns, array $rows, $filename ) {
		$this->clean_buffers();
		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fwrite( $out, "\xEF\xBB\xBF" ); // BOM برای نمایش درست فارسی در اکسل. phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fputcsv( $out, wp_list_pluck( $columns, 'title' ) );
		foreach ( $rows as $row ) {
			// شماره تلفن به شکل ="0912..." تا اکسل صفر اول را حذف نکند.
			if ( '' !== $row[5] ) {
				$row[5] = '="' . $row[5] . '"';
			}
			fputcsv( $out, $row );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
}
