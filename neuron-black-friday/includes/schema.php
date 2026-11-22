<?php
/**
 * Content schema: one source of truth for the admin UI, sanitising and defaults.
 *
 * Field types: text, heading (*word* = orange highlight), textarea, rich (b/em/br allowed),
 * url, image, price, number, toggle, datetime, select, page, slug, repeater, divider.
 *
 * Every section with 'toggle' => true gets an `_on` switch that hides it on the landing.
 *
 * @package NeuronBlackFriday
 */

defined( 'ABSPATH' ) || exit;

/** Default feature list helper. */
function nbf_feats( array $items ) {
	$out = array();
	foreach ( $items as $it ) {
		$out[] = is_array( $it ) ? array( 'text' => $it[0], 'badge' => $it[1] ) : array( 'text' => $it, 'badge' => '' );
	}
	return $out;
}

/**
 * The schema.
 *
 * @return array[]
 */
function nbf_schema() {
	$prod_hint1 = 'با کد <b>{cash}</b>: ۳٬۰۰۰٬۰۰۰ تومان تخفیف + پک هوشمند رایگان';

	return array(

		/* ───────────── تنظیمات کلی ───────────── */
		array(
			'id'     => 'general',
			'title'  => 'تنظیمات کلی',
			'icon'   => 'gear',
			'desc'   => 'صفحهٔ نمایش لندینگ، زمان پایان جشنواره، لینک‌ها و سئو.',
			'fields' => array(
				array( 'type' => 'divider', 'label' => 'نمایش و زمان‌بندی' ),
				array( 'key' => 'page_id', 'type' => 'page', 'label' => 'صفحهٔ لندینگ', 'help' => 'این برگه به‌صورت تمام‌صفحه با طرح بلک فرایدی نمایش داده می‌شود (هدر و فوتر قالب حذف می‌شود).', 'default' => 0 ),
				array( 'key' => 'end', 'type' => 'datetime', 'label' => 'پایان جشنواره (به وقت تهران)', 'help' => 'تایمرها و برچسب «پایان جشنواره» با این زمان کار می‌کنند. ۱۰ آذر ۱۴۰۵ = 2026-12-01', 'default' => '2026-12-01T23:59' ),
				array( 'key' => 'ended_text', 'type' => 'text', 'label' => 'متن بعد از پایان جشنواره', 'default' => 'جشنوارهٔ بلک فرایدی نورون به پایان رسید' ),
				array( 'type' => 'divider', 'label' => 'لینک‌ها و برند' ),
				array( 'key' => 'shop_url', 'type' => 'url', 'label' => 'لینک پیش‌فرض خرید', 'help' => 'هر دکمهٔ خریدی که لینک اختصاصی نداشته باشد به این آدرس می‌رود.', 'default' => 'https://noroncar.ir/' ),
				array( 'key' => 'site_url', 'type' => 'url', 'label' => 'لینک سایت اصلی (لوگو و «بازگشت به سایت»)', 'default' => 'https://noroncar.ir/' ),
				array( 'key' => 'logo', 'type' => 'image', 'label' => 'لوگو', 'default' => 'nbf:img/logo.png' ),
				array( 'key' => 'footer_text', 'type' => 'text', 'label' => 'متن فوتر', 'default' => 'بلک فرایدی نورون · noroncar.ir · تمام حقوق این سایت متعلق به شرکت ارغوان طوس مشرق زمین است.' ),
				array( 'type' => 'divider', 'label' => 'سئو و رفتار' ),
				array( 'key' => 'doc_title', 'type' => 'text', 'label' => 'عنوان صفحه (تب مرورگر)', 'default' => 'بلک فرایدی نورون | تا ۴٫۵ میلیون تومان تخفیف ردیاب و دزدگیر' ),
				array( 'key' => 'meta_desc', 'type' => 'textarea', 'label' => 'توضیحات متا', 'help' => 'اگر Yoast یا Rank Math فعال باشد، این فیلد نادیده گرفته می‌شود.', 'default' => 'بلک فرایدی نورون: ۳ میلیون تومان تخفیف خرید نقدی + پک هوشمند رایگان، و ۴٫۵ میلیون تومان تخفیف خرید قسطی روی ردیاب و دزدگیر خودرو.' ),
				array( 'key' => 'toast_text', 'type' => 'text', 'label' => 'پیام بعد از کپی کد', 'help' => '{code} جای کد کپی‌شده می‌نشیند.', 'default' => 'کد {code} کپی شد؛ در سبد خرید وارد کنید' ),
				array( 'key' => 'confetti', 'type' => 'toggle', 'label' => 'کانفتی هنگام کپی کد', 'default' => true ),
				array( 'key' => 'keep_theme_assets', 'type' => 'toggle', 'label' => 'استایل‌های قالب را در لندینگ بارگذاری کن', 'help' => 'معمولاً خاموش بماند تا ظاهر لندینگ دقیقاً مطابق طرح باشد. اسکریپت‌ها (آنالیتیکس و…) همیشه بارگذاری می‌شوند.', 'default' => false ),
			),
		),

		/* ───────────── کدهای تخفیف ───────────── */
		array(
			'id'     => 'codes',
			'title'  => 'کدها و تیکت‌ها',
			'icon'   => 'ticket',
			'desc'   => 'کدهای تخفیف در کل صفحه از همین‌جا خوانده می‌شوند. در هر متنی می‌توانید {cash} و {inst} بنویسید تا کد جایگزین شود.',
			'fields' => array(
				array( 'type' => 'divider', 'label' => 'تیکت خرید نقدی' ),
				array( 'key' => 'cash_code', 'type' => 'text', 'label' => 'کد تخفیف نقدی', 'default' => 'BF15NOR', 'ltr' => true ),
				array( 'key' => 'cash_label', 'type' => 'text', 'label' => 'عنوان تیکت', 'default' => 'خرید نقدی' ),
				array( 'key' => 'cash_flag', 'type' => 'text', 'label' => 'برچسب گوشه', 'default' => 'پیشنهاد ویژه' ),
				array( 'key' => 'cash_amount', 'type' => 'text', 'label' => 'عدد بزرگ', 'default' => '۳' ),
				array( 'key' => 'cash_unit', 'type' => 'textarea', 'label' => 'واحد کنار عدد', 'default' => "میلیون تومان\nتخفیف" ),
				array( 'key' => 'cash_extra', 'type' => 'rich', 'label' => 'متن زیر مبلغ', 'help' => 'برای برچسب قرمز از <em>…</em> استفاده کنید.', 'default' => '+ پک کامل برچسب‌های هوشمند نورون <em>رایگان</em>' ),
				array( 'key' => 'cash_btn', 'type' => 'text', 'label' => 'متن دکمه', 'default' => 'خرید با این کد' ),
				array( 'key' => 'cash_url', 'type' => 'url', 'label' => 'لینک دکمه', 'help' => 'خالی = لینک پیش‌فرض خرید', 'default' => '' ),
				array( 'key' => 'cash_dock', 'type' => 'text', 'label' => 'توضیح کد در نوار شناور پایین', 'default' => 'نقدی · ۳ میلیون + پک' ),
				array( 'key' => 'cash_final', 'type' => 'text', 'label' => 'برچسب کد در بخش پایانی', 'default' => 'نقدی · کپی' ),
				array( 'type' => 'divider', 'label' => 'تیکت خرید قسطی' ),
				array( 'key' => 'inst_code', 'type' => 'text', 'label' => 'کد تخفیف قسطی', 'default' => 'TP45ONA', 'ltr' => true ),
				array( 'key' => 'inst_label', 'type' => 'text', 'label' => 'عنوان تیکت', 'default' => 'خرید قسطی' ),
				array( 'key' => 'inst_flag', 'type' => 'text', 'label' => 'برچسب گوشه', 'default' => 'اقساطی' ),
				array( 'key' => 'inst_amount', 'type' => 'text', 'label' => 'عدد بزرگ', 'default' => '۴٫۵' ),
				array( 'key' => 'inst_unit', 'type' => 'textarea', 'label' => 'واحد کنار عدد', 'default' => "میلیون تومان\nتخفیف" ),
				array( 'key' => 'inst_extra', 'type' => 'rich', 'label' => 'شرط زیر مبلغ', 'default' => 'برای سبد خرید <b>۱۵ میلیون تومان</b> و بیشتر' ),
				array( 'key' => 'inst_btn', 'type' => 'text', 'label' => 'متن دکمه', 'default' => 'خرید قسطی با این کد' ),
				array( 'key' => 'inst_url', 'type' => 'url', 'label' => 'لینک دکمه', 'help' => 'خالی = لینک پیش‌فرض خرید', 'default' => '' ),
				array( 'key' => 'inst_dock', 'type' => 'text', 'label' => 'توضیح کد در نوار شناور پایین', 'default' => 'قسطی · ۴٫۵ میلیون' ),
				array( 'key' => 'inst_final', 'type' => 'text', 'label' => 'برچسب کد در بخش پایانی', 'default' => 'قسطی · کپی' ),
				array( 'type' => 'divider', 'label' => 'برچسب‌های مشترک' ),
				array( 'key' => 'copy_label', 'type' => 'text', 'label' => 'متن «کپی کد»', 'default' => 'کپی کد' ),
				array( 'key' => 'copied_label', 'type' => 'text', 'label' => 'متن بعد از کپی', 'default' => 'کپی شد' ),
			),
		),

		/* ───────────── هدر ───────────── */
		array(
			'id'     => 'header',
			'title'  => 'هدر',
			'icon'   => 'menu',
			'desc'   => 'منوی بالای صفحه، شمارندهٔ کوچک و دکمهٔ بازگشت.',
			'fields' => array(
				array(
					'key'        => 'nav',
					'type'       => 'repeater',
					'label'      => 'لینک‌های منو',
					'item_label' => 'label',
					'add_label'  => 'افزودن لینک',
					'help'       => 'برای پرش به بخش‌ها از #offers ، #pack ، #products ، #faq یا #p-شناسه‌محصول استفاده کنید.',
					'fields'     => array(
						array( 'key' => 'label', 'type' => 'text', 'label' => 'عنوان' ),
						array( 'key' => 'href', 'type' => 'url', 'label' => 'لینک', 'ltr' => true ),
					),
					'default'    => array(
						array( 'label' => 'کدهای تخفیف', 'href' => '#offers' ),
						array( 'label' => 'پک هوشمند رایگان', 'href' => '#pack' ),
						array( 'label' => 'محصولات', 'href' => '#products' ),
						array( 'label' => 'سؤالات', 'href' => '#faq' ),
					),
				),
				array( 'key' => 'show_mini', 'type' => 'toggle', 'label' => 'نمایش شمارندهٔ کوچک', 'default' => true ),
				array( 'key' => 'mini_label', 'type' => 'text', 'label' => 'برچسب شمارنده', 'default' => 'پایان جشنواره:' ),
				array( 'key' => 'back_label', 'type' => 'text', 'label' => 'متن دکمهٔ بازگشت', 'help' => 'خالی = دکمه نمایش داده نمی‌شود.', 'default' => 'بازگشت به سایت' ),
			),
		),

		/* ───────────── هیرو ───────────── */
		array(
			'id'     => 'hero',
			'title'  => 'هیرو و تایمر',
			'icon'   => 'sparkles',
			'toggle' => true,
			'desc'   => 'تیتر اصلی، تصویر خودرو، دو تیکت کد تخفیف (از بخش «کدها») و شمارش معکوس.',
			'fields' => array(
				array( 'key' => 'pre', 'type' => 'rich', 'label' => 'روتیتر', 'default' => 'بزرگ‌ترین تخفیف سال روی <b>ردیاب و دزدگیر</b>' ),
				array( 'key' => 'line1', 'type' => 'text', 'label' => 'تیتر خط اول (نارنجی)', 'default' => 'بلک فرایدی' ),
				array( 'key' => 'line2', 'type' => 'text', 'label' => 'تیتر خط دوم (سفید)', 'default' => 'نورون' ),
				array( 'key' => 'sub', 'type' => 'rich', 'label' => 'زیرتیتر', 'default' => 'تا <b>۴٬۵۰۰٬۰۰۰ تومان تخفیف</b> روی ردیاب و دزدگیر خودرو؛ و برای خرید نقدی، <b>پک هوشمند نورون کاملاً رایگان</b>.' ),
				array( 'key' => 'image', 'type' => 'image', 'label' => 'تصویر خودرو', 'help' => 'PNG/WebP با پس‌زمینهٔ شفاف، حدود ۱۲۰۰px عرض.', 'default' => 'nbf:img/hero-car.webp' ),
				array( 'key' => 'show_tickets', 'type' => 'toggle', 'label' => 'نمایش تیکت‌های کد تخفیف', 'default' => true ),
				array( 'type' => 'divider', 'label' => 'شمارش معکوس' ),
				array( 'key' => 'show_countdown', 'type' => 'toggle', 'label' => 'نمایش شمارش معکوس', 'default' => true ),
				array( 'key' => 'cd_caption', 'type' => 'text', 'label' => 'متن زیر تایمر', 'default' => 'زمان باقی‌مانده تا پایان جشنواره ·' ),
				array( 'key' => 'cd_caption_b', 'type' => 'text', 'label' => 'بخش پررنگ متن تایمر', 'default' => '۱۰ آذر' ),
				array( 'key' => 'lbl_d', 'type' => 'text', 'label' => 'برچسب روز', 'default' => 'روز' ),
				array( 'key' => 'lbl_h', 'type' => 'text', 'label' => 'برچسب ساعت', 'default' => 'ساعت' ),
				array( 'key' => 'lbl_m', 'type' => 'text', 'label' => 'برچسب دقیقه', 'default' => 'دقیقه' ),
				array( 'key' => 'lbl_s', 'type' => 'text', 'label' => 'برچسب ثانیه', 'default' => 'ثانیه' ),
			),
		),

		/* ───────────── نوار متحرک ───────────── */
		array(
			'id'     => 'tape',
			'title'  => 'نوار متحرک',
			'icon'   => 'tape',
			'toggle' => true,
			'desc'   => 'دو نوار مورب متحرک زیر هیرو. کدهای لاتین خودکار چپ‌به‌راست نمایش داده می‌شوند.',
			'fields' => array(
				array(
					'key'        => 'items1',
					'type'       => 'repeater',
					'label'      => 'نوار اول (تیره)',
					'item_label' => 'text',
					'add_label'  => 'افزودن عبارت',
					'fields'     => array( array( 'key' => 'text', 'type' => 'text', 'label' => 'عبارت' ) ),
					'default'    => array(
						array( 'text' => 'بلک فرایدی نورون' ),
						array( 'text' => '{cash} · ۳ میلیون تومان تخفیف نقدی' ),
						array( 'text' => 'پک هوشمند رایگان' ),
						array( 'text' => '{inst} · ۴٫۵ میلیون تومان تخفیف قسطی' ),
						array( 'text' => 'فقط تا ۱۰ آذر' ),
					),
				),
				array(
					'key'        => 'items2',
					'type'       => 'repeater',
					'label'      => 'نوار دوم (نارنجی)',
					'item_label' => 'text',
					'add_label'  => 'افزودن عبارت',
					'fields'     => array( array( 'key' => 'text', 'type' => 'text', 'label' => 'عبارت' ) ),
					'default'    => array(
						array( 'text' => 'تخفیف ردیاب خودرو' ),
						array( 'text' => 'تخفیف دزدگیر خودرو' ),
						array( 'text' => '۲ سال گارانتی' ),
						array( 'text' => 'بیمهٔ سرقت رایگان' ),
						array( 'text' => 'نصب در ۶۰۰ نمایندگی' ),
					),
				),
				array( 'key' => 'speed', 'type' => 'number', 'label' => 'سرعت (ثانیه برای یک دور)', 'help' => 'عدد کمتر = سریع‌تر', 'default' => 32, 'min' => 8, 'max' => 120 ),
			),
		),

		/* ───────────── محصولات ───────────── */
		array(
			'id'     => 'products',
			'title'  => 'محصولات',
			'icon'   => 'box',
			'toggle' => true,
			'desc'   => 'هر محصول یک کارت در اسلایدر «یک‌نگاه» و (اختیاری) یک بخش معرفی کامل دارد. قیمت را فقط یک‌بار وارد کنید.',
			'fields' => array(
				array( 'key' => 'kicker', 'type' => 'text', 'label' => 'برچسب بالای تیتر', 'default' => 'محصولات جشنواره' ),
				array( 'key' => 'title', 'type' => 'heading', 'label' => 'تیتر اسلایدر', 'help' => 'کلمهٔ بین دو ستاره *…* نارنجی می‌شود.', 'default' => 'محصول مناسبت را *یک‌نگاه* پیدا کن' ),
				array(
					'key'        => 'items',
					'type'       => 'repeater',
					'label'      => 'محصولات',
					'item_label' => 'model',
					'item_sub'   => 'type',
					'item_thumb' => 'image',
					'add_label'  => 'افزودن محصول',
					'fields'     => array(
						array( 'type' => 'divider', 'label' => 'کارت اسلایدر' ),
						array( 'key' => 'model', 'type' => 'text', 'label' => 'مدل', 'ltr' => true ),
						array( 'key' => 'anchor', 'type' => 'slug', 'label' => 'شناسهٔ بخش (برای لینک #p-…)', 'ltr' => true ),
						array( 'key' => 'type', 'type' => 'text', 'label' => 'دسته (زیر مدل)' ),
						array( 'key' => 'image', 'type' => 'image', 'label' => 'تصویر' ),
						array( 'key' => 'cover', 'type' => 'toggle', 'label' => 'تصویر تمام‌کادر (cover)', 'help' => 'برای عکس‌های محیطی؛ عکس محصول با پس‌زمینهٔ سفید را خاموش بگذارید.' ),
						array( 'key' => 'badge', 'type' => 'text', 'label' => 'برچسب قرمز روی تصویر' ),
						array( 'key' => 'usage', 'type' => 'text', 'label' => 'کاربرد' ),
						array( 'key' => 'feature', 'type' => 'text', 'label' => 'ویژگی شاخص' ),
						array( 'key' => 'inst_ok', 'type' => 'toggle', 'label' => 'کد قسطی: «قابل استفاده» (تیک سبز)' ),
						array( 'key' => 'inst_text', 'type' => 'text', 'label' => 'متن ردیف کد قسطی (وقتی تیک سبز خاموش است)' ),
						array( 'key' => 'price', 'type' => 'price', 'label' => 'قیمت (تومان)', 'help' => 'فقط عدد؛ خودکار سه‌رقم‌سه‌رقم و فارسی می‌شود.' ),
						array( 'key' => 'buy_label', 'type' => 'text', 'label' => 'متن دکمهٔ خرید' ),
						array( 'key' => 'buy_url', 'type' => 'url', 'label' => 'لینک خرید', 'help' => 'خالی = لینک پیش‌فرض خرید', 'ltr' => true ),
						array( 'type' => 'divider', 'label' => 'بخش معرفی کامل' ),
						array( 'key' => 'show_detail', 'type' => 'toggle', 'label' => 'نمایش بخش معرفی کامل' ),
						array( 'key' => 'd_kicker', 'type' => 'text', 'label' => 'برچسب بالای تیتر' ),
						array( 'key' => 'd_title', 'type' => 'text', 'label' => 'تیتر (مدل خودکار در انتها می‌آید)' ),
						array( 'key' => 'd_lead', 'type' => 'textarea', 'label' => 'توضیح' ),
						array(
							'key'        => 'd_features',
							'type'       => 'repeater',
							'label'      => 'ویژگی‌ها',
							'item_label' => 'text',
							'add_label'  => 'افزودن ویژگی',
							'fields'     => array(
								array( 'key' => 'text', 'type' => 'text', 'label' => 'ویژگی' ),
								array( 'key' => 'badge', 'type' => 'text', 'label' => 'برچسب خط‌چین (اختیاری)' ),
							),
						),
						array( 'key' => 'd_chip1', 'type' => 'text', 'label' => 'چیپ شناور ۱ (هدیه)' ),
						array( 'key' => 'd_chip2', 'type' => 'text', 'label' => 'چیپ شناور ۲ (گارانتی)' ),
						array( 'key' => 'd_hint1', 'type' => 'rich', 'label' => 'راهنمای زیر خرید ۱' ),
						array( 'key' => 'd_hint2', 'type' => 'text', 'label' => 'راهنمای زیر خرید ۲' ),
						array( 'key' => 'd_hint2_ok', 'type' => 'toggle', 'label' => 'راهنمای ۲ سبز و با تیک' ),
					),
					'default'    => array(
						array(
							'model' => 'S350', 'anchor' => 's350', 'type' => 'ردیاب خودرو', 'image' => 'nbf:img/s350.webp', 'cover' => false,
							'badge' => '+ پک رایگان با نقدی', 'usage' => 'خودروی سواری', 'feature' => 'ردیابی لحظه‌ای', 'inst_ok' => false, 'inst_text' => 'از سبد ۱۵ میلیون',
							'price' => '12240000', 'buy_label' => 'خرید S350', 'buy_url' => '',
							'show_detail' => true, 'd_kicker' => 'ردیاب خودرو', 'd_title' => 'ردیاب خودروی',
							'd_lead' => 'برای کسی که می‌خواهد همیشه بداند خودرویش کجاست؛ ردیاب بدون دزدگیر با اپلیکیشن نورون.',
							'd_features' => nbf_feats( array( 'ردیابی لحظه‌ای و تاریخچهٔ مسیر', 'هشدار سرقت با پیامک و تماس صوتی', '۲ سال گارانتی', 'سیم‌کارت رایگان', 'بیمهٔ سرقت رایگان', array( 'خاموش‌کردن خودرو از راه دور', 'نیازمند تأیید' ) ) ),
							'd_chip1' => 'پک هوشمند رایگان با خرید نقدی', 'd_chip2' => '۲ سال گارانتی',
							'd_hint1' => $prod_hint1, 'd_hint2' => 'کد قسطی {inst} برای سبد ۱۵ میلیون تومان به بالا', 'd_hint2_ok' => false,
						),
						array(
							'model' => 'S600', 'anchor' => 's600', 'type' => 'دزدگیر و ردیاب', 'image' => 'nbf:img/s600.webp', 'cover' => false,
							'badge' => '+ پک رایگان با نقدی', 'usage' => 'خودروی سواری', 'feature' => 'دزدگیر + ردیاب', 'inst_ok' => true, 'inst_text' => '',
							'price' => '18700000', 'buy_label' => 'خرید S600', 'buy_url' => '',
							'show_detail' => true, 'd_kicker' => 'دزدگیر و ردیاب', 'd_title' => 'دزدگیر و ردیاب',
							'd_lead' => 'دزدگیر و ردیاب در یک دستگاه؛ برای کسی که هم جلوگیری از سرقت می‌خواهد و هم پیدا کردن خودرو.',
							'd_features' => nbf_feats( array( 'دزدگیر و آژیر', 'ردیابی لحظه‌ای و تاریخچهٔ مسیر', 'هشدار سرقت با پیامک و تماس صوتی', '۲ سال گارانتی', 'سیم‌کارت و بیمهٔ سرقت رایگان', array( 'قفل و بازکردن درب', 'نیازمند تأیید' ) ) ),
							'd_chip1' => 'پک هوشمند رایگان با خرید نقدی', 'd_chip2' => '۲ سال گارانتی',
							'd_hint1' => $prod_hint1, 'd_hint2' => '✓ قابل استفاده با کد قسطی {inst}', 'd_hint2_ok' => true,
						),
						array(
							'model' => '+S400', 'anchor' => 's400plus', 'type' => 'خودروی سنگین', 'image' => 'nbf:img/s400plus.webp', 'cover' => false,
							'badge' => '+ پک رایگان با نقدی', 'usage' => 'کامیون، اتوبوس', 'feature' => 'ویژهٔ خودروی سنگین', 'inst_ok' => false, 'inst_text' => 'از سبد ۱۵ میلیون',
							'price' => '14390000', 'buy_label' => 'خرید +S400', 'buy_url' => '',
							'show_detail' => true, 'd_kicker' => 'خودروی سنگین', 'd_title' => 'ردیاب خودروهای سنگین',
							'd_lead' => 'برای کامیون، اتوبوس و ماشین‌آلات سنگین؛ موقعیت و مسیر خودروهای سنگین را لحظه‌ای روی اپلیکیشن نورون ببینید.',
							'd_features' => nbf_feats( array( 'ویژهٔ کامیون، اتوبوس و ماشین‌آلات سنگین', 'موقعیت و مسیر لحظه‌ای در اپلیکیشن', '۲ سال گارانتی', 'سیم‌کارت رایگان', 'پشتیبانی شبانه‌روزی' ) ),
							'd_chip1' => 'پک هوشمند رایگان با خرید نقدی', 'd_chip2' => '۲ سال گارانتی',
							'd_hint1' => $prod_hint1, 'd_hint2' => 'کد قسطی {inst} برای سبد ۱۵ میلیون تومان به بالا', 'd_hint2_ok' => false,
						),
						array(
							'model' => 'S400T', 'anchor' => 's400t', 'type' => 'خودروی یخچال‌دار', 'image' => 'nbf:img/s400t.jpg', 'cover' => false,
							'badge' => '+ پک رایگان با نقدی', 'usage' => 'بار یخچالی', 'feature' => 'سنسور دما', 'inst_ok' => true, 'inst_text' => '',
							'price' => '17472000', 'buy_label' => 'خرید S400T', 'buy_url' => '',
							'show_detail' => true, 'd_kicker' => 'خودروی یخچال‌دار', 'd_title' => 'ردیاب خودروهای یخچال‌دار',
							'd_lead' => 'ردیابی خودرو همراه با سنسور دما؛ برای پایش بار یخچالی در طول مسیر.',
							'd_features' => nbf_feats( array( 'سنسور دمای بار', 'ردیابی لحظه‌ای خودرو', 'پایش بار یخچالی در طول مسیر', '۲ سال گارانتی', 'سیم‌کارت رایگان' ) ),
							'd_chip1' => 'پک هوشمند رایگان با خرید نقدی', 'd_chip2' => '۲ سال گارانتی',
							'd_hint1' => $prod_hint1, 'd_hint2' => '✓ قابل استفاده با کد قسطی {inst}', 'd_hint2_ok' => true,
						),
						array(
							'model' => 'FUEL', 'anchor' => 'fuel', 'type' => 'پایش سوخت', 'image' => 'nbf:img/fuel.webp', 'cover' => true,
							'badge' => '+ پک رایگان با نقدی', 'usage' => 'ماشین‌آلات کشاورزی', 'feature' => 'پایش سوخت', 'inst_ok' => true, 'inst_text' => '',
							'price' => '18500000', 'buy_label' => 'خرید FUEL', 'buy_url' => '',
							'show_detail' => false, 'd_kicker' => 'پایش سوخت', 'd_title' => 'سامانهٔ پایش سوخت',
							'd_lead' => '', 'd_features' => array(), 'd_chip1' => 'پک هوشمند رایگان با خرید نقدی', 'd_chip2' => '۲ سال گارانتی',
							'd_hint1' => $prod_hint1, 'd_hint2' => '✓ قابل استفاده با کد قسطی {inst}', 'd_hint2_ok' => true,
						),
					),
				),
				array( 'type' => 'divider', 'label' => 'کارت راهکارهای سازمانی (آخر اسلایدر)' ),
				array( 'key' => 'org_show', 'type' => 'toggle', 'label' => 'نمایش کارت سازمانی', 'default' => true ),
				array( 'key' => 'org_title', 'type' => 'text', 'label' => 'عنوان', 'default' => 'راهکارهای سازمانی' ),
				array( 'key' => 'org_text', 'type' => 'textarea', 'label' => 'متن', 'default' => 'ردیاب سازمانی و سامانهٔ ناوگان شهری برای خودروهای کاری و ناوگان' ),
				array( 'key' => 'org_btn', 'type' => 'text', 'label' => 'متن دکمه', 'default' => 'مشاورهٔ سازمانی' ),
				array( 'key' => 'org_url', 'type' => 'url', 'label' => 'لینک دکمه', 'default' => 'https://noroncar.ir/' ),
				array( 'type' => 'divider', 'label' => 'برچسب‌ها' ),
				array( 'key' => 'lbl_usage', 'type' => 'text', 'label' => 'برچسب «کاربرد»', 'default' => 'کاربرد' ),
				array( 'key' => 'lbl_feature', 'type' => 'text', 'label' => 'برچسب «ویژگی شاخص»', 'default' => 'ویژگی شاخص' ),
				array( 'key' => 'lbl_inst', 'type' => 'text', 'label' => 'برچسب «کد قسطی»', 'default' => 'کد قسطی' ),
				array( 'key' => 'lbl_inst_ok', 'type' => 'text', 'label' => 'متن «قابل استفاده»', 'default' => 'قابل استفاده' ),
				array( 'key' => 'lbl_details', 'type' => 'text', 'label' => 'متن دکمهٔ «جزئیات»', 'default' => 'جزئیات' ),
				array( 'key' => 'lbl_price', 'type' => 'text', 'label' => 'برچسب «قیمت»', 'default' => 'قیمت' ),
				array( 'key' => 'currency', 'type' => 'text', 'label' => 'واحد پول', 'default' => 'تومان' ),
			),
		),

		/* ───────────── دو کد ───────────── */
		array(
			'id'     => 'offers',
			'title'  => 'دو کد، دو راه',
			'icon'   => 'split',
			'toggle' => true,
			'desc'   => 'مقایسهٔ کد نقدی و قسطی. کدها از بخش «کدها و تیکت‌ها» خوانده می‌شوند.',
			'fields' => array(
				array( 'key' => 'kicker', 'type' => 'text', 'label' => 'برچسب بالای تیتر', 'default' => 'دو کد، دو راه برای خرید' ),
				array( 'key' => 'title', 'type' => 'heading', 'label' => 'تیتر', 'default' => 'نقدی یا قسطی؛ *تخفیف مال شماست*' ),
				array( 'key' => 'lead', 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'کد مناسب روش پرداختتان را کپی کنید و هنگام ثبت سفارش در سبد خرید وارد کنید.' ),
				array( 'type' => 'divider', 'label' => 'کارت نقدی' ),
				array( 'key' => 'cash_title', 'type' => 'text', 'label' => 'عنوان', 'default' => 'کد خرید نقدی' ),
				array( 'key' => 'cash_sub', 'type' => 'text', 'label' => 'زیرعنوان', 'default' => '۳٬۰۰۰٬۰۰۰ تومان تخفیف' ),
				array(
					'key' => 'cash_points', 'type' => 'repeater', 'label' => 'موارد', 'item_label' => 'text', 'add_label' => 'افزودن مورد',
					'fields'  => array( array( 'key' => 'text', 'type' => 'rich', 'label' => 'متن' ) ),
					'default' => array(
						array( 'text' => '<b>۳٬۰۰۰٬۰۰۰ تومان</b> تخفیف مستقیم روی مبلغ خرید' ),
						array( 'text' => '<b>پک کامل برچسب‌های هوشمند نورون</b> رایگان همراه سفارش' ),
					),
				),
				array( 'type' => 'divider', 'label' => 'کارت قسطی' ),
				array( 'key' => 'inst_title', 'type' => 'text', 'label' => 'عنوان', 'default' => 'کد خرید قسطی' ),
				array( 'key' => 'inst_sub', 'type' => 'text', 'label' => 'زیرعنوان', 'default' => '۴٬۵۰۰٬۰۰۰ تومان تخفیف' ),
				array(
					'key' => 'inst_points', 'type' => 'repeater', 'label' => 'موارد', 'item_label' => 'text', 'add_label' => 'افزودن مورد',
					'fields'  => array( array( 'key' => 'text', 'type' => 'rich', 'label' => 'متن' ) ),
					'default' => array(
						array( 'text' => '<b>۴٬۵۰۰٬۰۰۰ تومان</b> تخفیف برای خرید اقساطی' ),
						array( 'text' => 'شرط استفاده: <b>حداقل مبلغ سبد خرید ۱۵ میلیون تومان</b>' ),
					),
				),
			),
		),

		/* ───────────── پک هوشمند ───────────── */
		array(
			'id'     => 'pack',
			'title'  => 'پک هوشمند رایگان',
			'icon'   => 'gift',
			'toggle' => true,
			'desc'   => 'نوار هدیهٔ خرید نقدی (زیر بخش دو کد).',
			'fields' => array(
				array( 'key' => 'image', 'type' => 'image', 'label' => 'تصویر', 'default' => 'nbf:img/pack.webp' ),
				array( 'key' => 'title', 'type' => 'text', 'label' => 'عنوان', 'default' => 'هدیهٔ خرید نقدی: پک هوشمند نورون کار' ),
				array( 'key' => 'text', 'type' => 'textarea', 'label' => 'توضیح', 'default' => 'برچسب‌های هوشمند برای جاکلیدی، کیف، مدارک یا خودرو؛ تا وسایلتان گم نشوند.' ),
				array( 'key' => 'old_price', 'type' => 'text', 'label' => 'قیمت خط‌خورده', 'default' => '۵۹۰٬۰۰۰ تومان' ),
				array( 'key' => 'tag', 'type' => 'text', 'label' => 'برچسب', 'default' => 'رایگان' ),
			),
		),

		/* ───────────── سه قدم ───────────── */
		array(
			'id'     => 'steps',
			'title'  => 'سه قدم و مزایا',
			'icon'   => 'steps',
			'toggle' => true,
			'desc'   => 'مراحل استفاده از کد و کارت‌های گارانتی، بیمه، سیم‌کارت و پشتیبانی.',
			'fields' => array(
				array( 'key' => 'kicker', 'type' => 'text', 'label' => 'برچسب بالای تیتر', 'default' => 'فقط سه قدم' ),
				array( 'key' => 'title', 'type' => 'heading', 'label' => 'تیتر', 'default' => 'استفاده از کد تخفیف *در کمتر از یک دقیقه*' ),
				array(
					'key' => 'items', 'type' => 'repeater', 'label' => 'مراحل', 'item_label' => 'title', 'add_label' => 'افزودن مرحله',
					'fields'  => array(
						array( 'key' => 'title', 'type' => 'text', 'label' => 'عنوان' ),
						array( 'key' => 'text', 'type' => 'textarea', 'label' => 'توضیح' ),
					),
					'default' => array(
						array( 'title' => 'کد را کپی کنید', 'text' => '{cash} برای خرید نقدی، یا {inst} برای خرید قسطی.' ),
						array( 'title' => 'محصول را انتخاب کنید', 'text' => 'ردیاب یا دزدگیر دلخواهتان را به سبد خرید اضافه کنید.' ),
						array( 'title' => 'کد را در سبد خرید وارد کنید', 'text' => 'تخفیف روی مبلغ اعمال می‌شود و نصب را نصاب مجاز شهرتان انجام می‌دهد.' ),
					),
				),
				array( 'key' => 'show_guarantees', 'type' => 'toggle', 'label' => 'نمایش کارت‌های مزایا', 'default' => true ),
				array(
					'key' => 'guarantees', 'type' => 'repeater', 'label' => 'کارت‌های مزایا', 'item_label' => 'title', 'add_label' => 'افزودن کارت',
					'fields'  => array(
						array( 'key' => 'icon', 'type' => 'select', 'label' => 'آیکون', 'options' => nbf_icon_choices() ),
						array( 'key' => 'title', 'type' => 'text', 'label' => 'عنوان' ),
						array( 'key' => 'text', 'type' => 'text', 'label' => 'توضیح' ),
					),
					'default' => array(
						array( 'icon' => 'shield', 'title' => '۲ سال گارانتی', 'text' => 'برای تمام ردیاب‌های نورون' ),
						array( 'icon' => 'umbrella', 'title' => 'بیمهٔ سرقت رایگان', 'text' => 'همراه با خرید دستگاه' ),
						array( 'icon' => 'sim', 'title' => 'سیم‌کارت رایگان', 'text' => 'آماده، بدون خرید جداگانه' ),
						array( 'icon' => 'headset', 'title' => 'پشتیبانی ۲۴ ساعته', 'text' => 'هر روز هفته' ),
					),
				),
			),
		),

		/* ───────────── سؤالات ───────────── */
		array(
			'id'     => 'faq',
			'title'  => 'سؤالات متداول',
			'icon'   => 'faq',
			'toggle' => true,
			'desc'   => 'پرسش و پاسخ‌ها؛ اسکیمای FAQ هم خودکار برای گوگل ساخته می‌شود.',
			'fields' => array(
				array( 'key' => 'kicker', 'type' => 'text', 'label' => 'برچسب بالای تیتر', 'default' => 'سؤالات متداول' ),
				array( 'key' => 'title', 'type' => 'heading', 'label' => 'تیتر', 'default' => 'قبل از خرید *بدانید*' ),
				array( 'key' => 'open_first', 'type' => 'toggle', 'label' => 'سؤال اول باز باشد', 'default' => true ),
				array( 'key' => 'schema', 'type' => 'toggle', 'label' => 'افزودن اسکیمای FAQPage', 'default' => true ),
				array(
					'key' => 'items', 'type' => 'repeater', 'label' => 'سؤالات', 'item_label' => 'q', 'add_label' => 'افزودن سؤال',
					'fields'  => array(
						array( 'key' => 'q', 'type' => 'text', 'label' => 'سؤال' ),
						array( 'key' => 'a', 'type' => 'textarea', 'label' => 'پاسخ' ),
					),
					'default' => array(
						array( 'q' => 'کد تخفیف خرید نقدی چه مزایایی دارد؟', 'a' => 'با کد {cash} مبلغ ۳٬۰۰۰٬۰۰۰ تومان از مبلغ خرید نقدی کم می‌شود و پک کامل برچسب‌های هوشمند نورون هم رایگان همراه سفارش ارسال می‌شود.' ),
						array( 'q' => 'شرط استفاده از کد خرید قسطی چیست؟', 'a' => 'کد {inst} مبلغ ۴٬۵۰۰٬۰۰۰ تومان تخفیف برای خرید قسطی دارد و برای سبد خریدی قابل استفاده است که حداقل ۱۵ میلیون تومان باشد.' ),
						array( 'q' => 'پک هوشمند نورون کار چیست؟', 'a' => 'مجموعه‌ای از برچسب‌های هوشمند که روی وسایل شخصی مثل جاکلیدی، کیف و مدارک، یا روی خودرو نصب می‌شود تا از گم شدن آن‌ها جلوگیری کند. این پک در جشنوارهٔ بلک فرایدی به خریداران نقدی رایگان داده می‌شود.' ),
						array( 'q' => 'جشنواره تا چه زمانی ادامه دارد؟', 'a' => 'کدهای تخفیف بلک فرایدی نورون تا پایان روز ۱۰ آذر فعال هستند.' ),
						array( 'q' => 'نصب دستگاه چطور انجام می‌شود؟', 'a' => 'نصب را نصاب مجاز نمایندهٔ نورون در شهر شما انجام می‌دهد؛ نورون بیش از ۶۰۰ نمایندگی فعال در سراسر کشور دارد.' ),
					),
				),
			),
		),

		/* ───────────── پایانی ───────────── */
		array(
			'id'     => 'final',
			'title'  => 'دعوت پایانی',
			'icon'   => 'flag',
			'toggle' => true,
			'desc'   => 'کارت پایانی با تایمر، دو کد و دکمهٔ خرید.',
			'fields' => array(
				array( 'key' => 'kicker', 'type' => 'text', 'label' => 'برچسب بالای تیتر', 'default' => 'فرصت محدود' ),
				array( 'key' => 'title', 'type' => 'heading', 'label' => 'تیتر', 'default' => 'بلک فرایدی نورون *تمام می‌شود*؛ تخفیفت را از دست نده' ),
				array( 'key' => 'show_countdown', 'type' => 'toggle', 'label' => 'نمایش تایمر', 'default' => true ),
				array( 'key' => 'show_codes', 'type' => 'toggle', 'label' => 'نمایش کدها', 'default' => true ),
				array( 'key' => 'btn', 'type' => 'text', 'label' => 'متن دکمه', 'default' => 'همین حالا خرید کنید' ),
				array( 'key' => 'url', 'type' => 'url', 'label' => 'لینک دکمه', 'help' => 'خالی = لینک پیش‌فرض خرید', 'default' => '' ),
			),
		),

		/* ───────────── نوار شناور ───────────── */
		array(
			'id'     => 'dock',
			'title'  => 'نوار شناور کدها',
			'icon'   => 'dock',
			'toggle' => true,
			'desc'   => 'نوار شیشه‌ای پایین صفحه که بعد از اسکرول ظاهر می‌شود.',
			'fields' => array(
				array( 'key' => 'show_timer', 'type' => 'toggle', 'label' => 'نمایش زمان باقی‌مانده (دسکتاپ)', 'default' => true ),
				array( 'key' => 'buy', 'type' => 'text', 'label' => 'متن دکمهٔ خرید (دسکتاپ)', 'default' => 'خرید' ),
			),
		),
	);
}
