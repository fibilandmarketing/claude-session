<?php
/**
 * Product meta box, saving, and the appearance settings page.
 */

defined('ABSPATH') || exit;

final class TAC_TG_Admin {
    const NONCE        = 'tac_technical_gallery_nonce';
    const NONCE_ACTION = 'tac_technical_gallery_save_';
    const FIELD        = 'tac_technical_gallery_data';
    const PAGE         = 'tac-technical-gallery-settings';

    public static function init() {
        add_action('add_meta_boxes_product', [__CLASS__, 'add_box']);
        add_action('save_post_product', [__CLASS__, 'save'], 20, 2);
        add_action('admin_menu', [__CLASS__, 'add_settings_page']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'assets']);
        add_filter('plugin_action_links_' . plugin_basename(TAC_TG_FILE), [__CLASS__, 'action_links']);
    }

    public static function action_links($links) {
        $url = admin_url('options-general.php?page=' . self::PAGE);
        array_unshift($links, '<a href="' . esc_url($url) . '">' . esc_html__('تنظیمات', 'tac-technical-gallery') . '</a>');
        return $links;
    }

    /* ------------------------------------------------------------------ assets */

    public static function assets($hook) {
        if ($hook === 'settings_page_' . self::PAGE) {
            TAC_TG_Frontend::register_handles();
            wp_enqueue_style('wp-color-picker');
            wp_enqueue_style('tac-tg-admin', TAC_TG_URL . 'assets/css/admin.css', [TAC_TG_Frontend::HANDLE], TAC_TG_VERSION);
            wp_enqueue_script('tac-tg-settings', TAC_TG_URL . 'assets/js/admin-settings.js', ['jquery', 'wp-color-picker'], TAC_TG_VERSION, true);
            return;
        }

        if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
            return;
        }
        $screen = get_current_screen();
        if (!$screen || $screen->post_type !== 'product') {
            return;
        }
        wp_enqueue_media();
        wp_enqueue_style('tac-tg-admin', TAC_TG_URL . 'assets/css/admin.css', [], TAC_TG_VERSION);
        wp_enqueue_script('tac-tg-metabox', TAC_TG_URL . 'assets/js/admin-metabox.js', ['jquery', 'jquery-ui-sortable'], TAC_TG_VERSION, true);
    }

    /* ---------------------------------------------------------------- meta box */

    public static function add_box() {
        add_meta_box('tac-technical-gallery', __('گالری راهنمای فنی محصول', 'tac-technical-gallery'), [__CLASS__, 'box'], 'product', 'normal', 'default');
    }

    public static function box($post) {
        wp_nonce_field(self::NONCE_ACTION . $post->ID, self::NONCE);

        $rows    = TAC_TG_Frontend::rows($post->ID);
        $initial = [];
        if ($rows && function_exists('_prime_post_caches')) {
            _prime_post_caches(array_unique(array_column($rows, 'id')), false, true);
        }
        foreach ($rows as $row) {
            $initial[] = [
                'id'    => $row['id'],
                'title' => $row['title'],
                'thumb' => wp_get_attachment_image_url($row['id'], 'thumbnail') ?: '',
            ];
        }
        $plain = array_map(static function ($row) {
            return ['id' => $row['id'], 'title' => $row['title']];
        }, $rows);
        ?>
        <div id="tac-tg-admin" dir="rtl" data-initial="<?php echo esc_attr(wp_json_encode($initial)); ?>">
            <input type="hidden" name="<?php echo esc_attr(self::FIELD); ?>" id="tac-tg-data" value="<?php echo esc_attr(wp_json_encode($plain)); ?>">
            <div class="tac-ta-intro">
                <div>
                    <strong><?php esc_html_e('تصاویر فنی اختصاصی این محصول', 'tac-technical-gallery'); ?></strong>
                    <span class="tac-ta-version" dir="ltr">v<?php echo esc_html(TAC_TG_VERSION); ?></span>
                    <p><?php esc_html_e('برای هر تصویر یک عنوان وارد کنید؛ عنوان روی تابلوی زیر تصویر نمایش داده می‌شود. ترتیب نمایش با کشیدن ردیف‌ها یا دکمه‌های جابه‌جایی تغییر می‌کند.', 'tac-technical-gallery'); ?></p>
                </div>
                <span class="tac-ta-count" aria-live="polite"></span>
            </div>
            <div class="tac-ta-list"></div>
            <div class="tac-ta-empty" hidden><?php esc_html_e('هنوز تصویری اضافه نشده است.', 'tac-technical-gallery'); ?></div>
            <button type="button" class="button tac-ta-add"><?php esc_html_e('＋ افزودن تصویر از رسانه', 'tac-technical-gallery'); ?></button>
            <p class="tac-ta-note"><?php esc_html_e('تعداد تصاویر محدود نیست. تغییرات با ذخیره پیش‌نویس، انتشار یا به‌روزرسانی محصول ثبت می‌شوند. حذف از گالری، فایل رسانه را حذف نمی‌کند. تصویر بدون عنوان بدون تابلو نمایش داده می‌شود.', 'tac-technical-gallery'); ?></p>
            <noscript><?php esc_html_e('برای ویرایش گالری، جاوااسکریپت مرورگر را فعال کنید.', 'tac-technical-gallery'); ?></noscript>
        </div>
        <?php
    }

    /**
     * Same storage contract as 1.x: an ordered list of ['id' => int, 'title' => string]
     * in the _tac_technical_gallery_v1 meta key.
     */
    public static function save($post_id, $post) {
        if (!$post || $post->post_type !== 'product') {
            return;
        }
        if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
            return;
        }
        if (!isset($_POST[self::NONCE], $_POST[self::FIELD]) || !is_string($_POST[self::NONCE]) || !is_string($_POST[self::FIELD])) {
            return; // Quick edit, bulk edit, REST or imports: leave the gallery alone.
        }
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE])), self::NONCE_ACTION . $post_id)) {
            return;
        }
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $payload = trim(wp_unslash($_POST[self::FIELD])); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- JSON, validated below.
        if ($payload === '' || $payload[0] !== '[') {
            return;
        }
        $raw = json_decode($payload, true);
        if (!is_array($raw) || json_last_error() !== JSON_ERROR_NONE) {
            return;
        }
        if ($raw !== [] && array_keys($raw) !== range(0, count($raw) - 1)) {
            return;
        }

        $clean = [];
        foreach ($raw as $row) {
            if (!is_array($row) || !isset($row['id'], $row['title']) || !is_scalar($row['id']) || !is_string($row['title'])) {
                return; // Malformed payload: keep what is stored.
            }
            $id = absint($row['id']);
            if (!$id || !wp_attachment_is_image($id)) {
                continue;
            }
            $clean[] = ['id' => $id, 'title' => sanitize_text_field($row['title'])];
        }

        if ($clean === []) {
            delete_post_meta($post_id, TAC_TG_Frontend::META);
        } elseif (TAC_TG_Frontend::rows($post_id) !== $clean) {
            update_post_meta($post_id, TAC_TG_Frontend::META, wp_slash($clean));
        }
    }

    /* ----------------------------------------------------------- settings page */

    public static function add_settings_page() {
        add_options_page(
            __('تنظیمات گالری فنی تک گروپ', 'tac-technical-gallery'),
            __('گالری فنی', 'tac-technical-gallery'),
            'manage_options',
            self::PAGE,
            [__CLASS__, 'settings_page']
        );
    }

    public static function settings_page() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('شما اجازه دسترسی به این صفحه را ندارید.', 'tac-technical-gallery'));
        }
        $s        = TAC_TG_Settings::get();
        $defaults = TAC_TG_Settings::defaults();
        $name     = TAC_TG_Settings::OPTION;
        ?>
        <div class="wrap tac-tg-settings-wrap" dir="rtl">
            <h1><?php esc_html_e('تنظیمات ظاهری گالری فنی', 'tac-technical-gallery'); ?> <small dir="ltr">v<?php echo esc_html(TAC_TG_VERSION); ?></small></h1>
            <p class="tac-tg-settings-lead"><?php esc_html_e('این تنظیمات روی گالری فنی همه محصولات اعمال می‌شود. پس از ذخیره، در صورت استفاده از افزونه کش، کش صفحات را پاک کنید.', 'tac-technical-gallery'); ?></p>

            <form method="post" action="options.php">
                <?php settings_fields(TAC_TG_Settings::GROUP); ?>
                <input type="hidden" name="<?php echo esc_attr($name); ?>[_form]" value="1">
                <div class="tac-tg-settings-layout">
                    <div class="tac-tg-settings-fields">

                        <div class="tac-tg-setting-row">
                            <label for="tac-tg-plate-color"><?php esc_html_e('رنگ تابلو', 'tac-technical-gallery'); ?></label>
                            <input id="tac-tg-plate-color" class="tac-tg-color-field" data-var="--tac-tg-plate" type="text" name="<?php echo esc_attr($name); ?>[plate_color]" value="<?php echo esc_attr($s['plate_color']); ?>" data-default-color="<?php echo esc_attr($defaults['plate_color']); ?>">
                            <div class="tac-tg-presets" role="group" aria-label="<?php esc_attr_e('رنگ‌های آماده', 'tac-technical-gallery'); ?>">
                                <?php foreach (TAC_TG_Settings::PRESETS as $hex => $label) : ?>
                                    <button type="button" class="tac-tg-preset" data-color="<?php echo esc_attr($hex); ?>" style="--swatch:<?php echo esc_attr($hex); ?>" aria-pressed="<?php echo strtoupper($s['plate_color']) === $hex ? 'true' : 'false'; ?>"><span class="tac-tg-preset-dot" aria-hidden="true"></span><?php echo esc_html($label); ?></button>
                                <?php endforeach; ?>
                            </div>
                            <p><?php esc_html_e('رنگ میناکاری تابلوی عنوان. یکی از رنگ‌های آماده طرح را انتخاب کنید یا رنگ دلخواه بدهید.', 'tac-technical-gallery'); ?></p>
                        </div>

                        <div class="tac-tg-setting-row">
                            <label for="tac-tg-text-color"><?php esc_html_e('رنگ متن عنوان', 'tac-technical-gallery'); ?></label>
                            <input id="tac-tg-text-color" class="tac-tg-color-field" data-var="--tac-tg-text" type="text" name="<?php echo esc_attr($name); ?>[text_color]" value="<?php echo esc_attr($s['text_color']); ?>" data-default-color="<?php echo esc_attr($defaults['text_color']); ?>">
                            <p><?php esc_html_e('رنگ نوشته و خط قاب داخلی تابلو.', 'tac-technical-gallery'); ?></p>
                        </div>

                        <div class="tac-tg-setting-row">
                            <label for="tac-tg-columns"><?php esc_html_e('حداکثر ستون در دسکتاپ', 'tac-technical-gallery'); ?></label>
                            <select id="tac-tg-columns" name="<?php echo esc_attr($name); ?>[columns]">
                                <?php foreach ([2, 3, 4] as $n) : ?>
                                    <option value="<?php echo esc_attr($n); ?>" <?php selected($s['columns'], $n); ?>><?php echo esc_html(number_format_i18n($n)); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p><?php esc_html_e('در تبلت حداکثر ۲ ستون و در موبایل ۱ ستون نمایش داده می‌شود.', 'tac-technical-gallery'); ?></p>
                        </div>

                        <div class="tac-tg-setting-row">
                            <span class="tac-tg-setting-label"><?php esc_html_e('تاب خوردن تابلو', 'tac-technical-gallery'); ?></span>
                            <label class="tac-tg-toggle" for="tac-tg-swing">
                                <input id="tac-tg-swing" type="checkbox" name="<?php echo esc_attr($name); ?>[swing]" value="1" <?php checked($s['swing']); ?>>
                                <span><?php esc_html_e('فعال', 'tac-technical-gallery'); ?></span>
                            </label>
                            <p><?php esc_html_e('با بردن نشانگر موس روی کارت، تابلو کمی تاب می‌خورد. برای کاربرانی که کاهش حرکت را در سیستم فعال کرده‌اند همیشه غیرفعال است.', 'tac-technical-gallery'); ?></p>
                        </div>

                        <?php submit_button(__('ذخیره تنظیمات', 'tac-technical-gallery')); ?>
                    </div>

                    <div class="tac-tg-settings-preview-panel">
                        <h2><?php esc_html_e('پیش‌نمایش زنده', 'tac-technical-gallery'); ?></h2>
                        <p><?php esc_html_e('با تغییر تنظیمات، نمونه کارت همین‌جا به‌روز می‌شود. موس را روی کارت ببرید.', 'tac-technical-gallery'); ?></p>
                        <div class="tac-tg-settings-preview">
                            <div class="tac-tg<?php echo $s['swing'] ? ' tac-tg--sway' : ''; ?>" id="tac-tg-demo" dir="rtl" style="--tac-tg-plate:<?php echo esc_attr($s['plate_color']); ?>;--tac-tg-text:<?php echo esc_attr($s['text_color']); ?>">
                                <div class="tac-tg-card tac-tg-card--demo">
                                    <span class="tac-tg-sign">
                                        <span class="tac-tg-photo tac-tg-photo--demo"><span><?php esc_html_e('تصویر راهنما', 'tac-technical-gallery'); ?></span><span class="tac-tg-grommet tac-tg-grommet--l"></span><span class="tac-tg-grommet tac-tg-grommet--r"></span></span>
                                        <span class="tac-tg-hang" aria-hidden="true">
                                            <span class="tac-tg-plate"><span class="tac-tg-plate-face"><span class="tac-tg-plate-label"><?php esc_html_e('راهنمای سیم‌بندی', 'tac-technical-gallery'); ?></span></span><span class="tac-tg-grommet tac-tg-grommet--l"></span><span class="tac-tg-grommet tac-tg-grommet--r"></span><span class="tac-tg-screw tac-tg-screw--l"></span><span class="tac-tg-screw tac-tg-screw--r"></span></span>
                                            <span class="tac-tg-chain tac-tg-chain--l"></span><span class="tac-tg-chain tac-tg-chain--r"></span>
                                        </span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <?php
    }
}
