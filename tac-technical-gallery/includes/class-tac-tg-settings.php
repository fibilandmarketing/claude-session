<?php
/**
 * Appearance settings: storage, sanitizing and one-time migration from 1.x.
 */

defined('ABSPATH') || exit;

final class TAC_TG_Settings {
    /** Option used by 2.x. */
    const OPTION = 'tac_tg_settings';

    /** Option used by the 1.x MU plugin. Read once for migration, never written or deleted. */
    const LEGACY_OPTION = 'tac_technical_gallery_appearance';

    const GROUP = 'tac_tg_settings_group';

    /** Enamel colors offered as one-click presets (taken from the design file). */
    const PRESETS = [
        '#1E4C8F' => 'آبی',
        '#9E2B2B' => 'قرمز',
        '#1F6B4F' => 'سبز',
        '#2A2D32' => 'ذغالی',
    ];

    /** @var array|null Per-request cache. */
    private static $cache = null;

    public static function init() {
        add_action('admin_init', [__CLASS__, 'register']);
        add_action('admin_init', [__CLASS__, 'maybe_migrate'], 5);
        add_action('update_option_' . self::OPTION, [__CLASS__, 'flush_cache']);
        add_action('add_option_' . self::OPTION, [__CLASS__, 'flush_cache']);
    }

    public static function defaults() {
        return [
            'plate_color' => '#1E4C8F',
            'text_color'  => '#FBF7EC',
            'swing'       => true,
            'columns'     => 3,
        ];
    }

    public static function register() {
        register_setting(self::GROUP, self::OPTION, [
            'type'              => 'array',
            'sanitize_callback' => [__CLASS__, 'sanitize'],
            'default'           => self::defaults(),
            'show_in_rest'      => false,
        ]);
    }

    /**
     * Sanitize a settings array. Anything missing or invalid falls back to the default.
     * The swing checkbox is not posted when unchecked, so a missing key there means "off"
     * when the input comes from the settings form.
     */
    public static function sanitize($input) {
        $defaults = self::defaults();
        $input    = is_array($input) ? $input : [];
        $from_form = isset($input['_form']);

        $clean = [];
        foreach (['plate_color', 'text_color'] as $key) {
            $value = isset($input[$key]) && is_string($input[$key]) ? sanitize_hex_color(trim($input[$key])) : null;
            $clean[$key] = $value ? strtoupper($value) : $defaults[$key];
        }

        if (array_key_exists('swing', $input)) {
            $clean['swing'] = (bool) filter_var($input['swing'], FILTER_VALIDATE_BOOLEAN);
        } else {
            $clean['swing'] = $from_form ? false : $defaults['swing'];
        }

        $columns = isset($input['columns']) && is_scalar($input['columns']) ? (int) $input['columns'] : $defaults['columns'];
        $clean['columns'] = max(2, min(4, $columns));

        return $clean;
    }

    public static function get() {
        if (self::$cache === null) {
            $saved = get_option(self::OPTION, null);
            self::$cache = is_array($saved) ? self::sanitize($saved) : self::defaults();
        }
        return self::$cache;
    }

    public static function flush_cache() {
        self::$cache = null;
    }

    /**
     * First run after upgrading from 1.x: carry the saved caption colors over to the
     * plate. The 1.x option itself stays untouched so a rollback keeps working.
     */
    public static function maybe_migrate() {
        if (get_option(self::OPTION, null) !== null) {
            return;
        }
        $settings = self::defaults();
        $legacy   = get_option(self::LEGACY_OPTION, null);
        if (is_array($legacy)) {
            if (!empty($legacy['caption_bg']) && is_string($legacy['caption_bg']) && sanitize_hex_color($legacy['caption_bg'])) {
                $settings['plate_color'] = $legacy['caption_bg'];
            }
            if (!empty($legacy['caption_text']) && is_string($legacy['caption_text']) && sanitize_hex_color($legacy['caption_text'])) {
                $settings['text_color'] = $legacy['caption_text'];
            }
        }
        add_option(self::OPTION, self::sanitize($settings));
        self::flush_cache();
    }
}
