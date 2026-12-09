<?php
/**
 * Shortcode output and front-end assets.
 */

defined('ABSPATH') || exit;

final class TAC_TG_Frontend {
    /** Post meta key. Unchanged since 1.0 so existing galleries keep working. */
    const META = '_tac_technical_gallery_v1';

    const HANDLE = 'tac-technical-gallery';

    public static function init() {
        add_action('wp_enqueue_scripts', [__CLASS__, 'register_assets']);
        add_shortcode('tac_technical_gallery', [__CLASS__, 'shortcode']);
    }

    /**
     * Stored rows for a product, normalised to [ ['id' => int, 'title' => string], ... ].
     */
    public static function rows($product_id) {
        $rows = get_post_meta((int) $product_id, self::META, true);
        if (!is_array($rows)) {
            return [];
        }
        $clean = [];
        foreach ($rows as $row) {
            if (!is_array($row) || empty($row['id'])) {
                continue;
            }
            $clean[] = [
                'id'    => absint($row['id']),
                'title' => isset($row['title']) && is_string($row['title']) ? $row['title'] : '',
            ];
        }
        return $clean;
    }

    public static function register_assets() {
        self::register_handles();

        // Load the stylesheet in <head> on product pages that actually have a gallery,
        // so cards never render unstyled. Other places fall back to the shortcode enqueue.
        if (is_singular('product') && self::rows(get_queried_object_id())) {
            self::enqueue();
        }
    }

    public static function register_handles() {
        if (wp_style_is(self::HANDLE, 'registered')) {
            return;
        }
        wp_register_style(self::HANDLE, TAC_TG_URL . 'assets/css/gallery.css', [], TAC_TG_VERSION);
        wp_register_script(self::HANDLE, TAC_TG_URL . 'assets/js/gallery.js', [], TAC_TG_VERSION, ['in_footer' => true, 'strategy' => 'defer']);
    }

    public static function enqueue() {
        self::register_handles();
        wp_enqueue_style(self::HANDLE);
        wp_enqueue_script(self::HANDLE);
    }

    private static function product_id($atts) {
        if (!empty($atts['id'])) {
            $id = absint($atts['id']);
            return ($id && get_post_type($id) === 'product') ? $id : 0;
        }
        $id = get_the_ID();
        if ($id && get_post_type($id) === 'product') {
            return (int) $id;
        }
        if (is_singular('product')) {
            return (int) get_queried_object_id();
        }
        global $product;
        if (is_object($product) && is_a($product, 'WC_Product')) {
            $id = $product->get_id();
            if (get_post_type($id) === 'product') {
                return (int) $id;
            }
        }
        return 0;
    }

    /**
     * [tac_technical_gallery]                 current product
     * [tac_technical_gallery id="123"]        a specific product
     * [tac_technical_gallery columns="2"]     override the column setting (2-4)
     * The 1.x "title" attribute is still accepted and intentionally ignored.
     */
    public static function shortcode($atts = []) {
        $atts = shortcode_atts(['id' => '', 'columns' => '', 'title' => ''], $atts, 'tac_technical_gallery');

        $product_id = self::product_id($atts);
        if (!$product_id) {
            return '';
        }
        $rows = self::rows($product_id);
        if (!$rows) {
            return '';
        }

        $ids = array_unique(array_column($rows, 'id'));
        if (function_exists('_prime_post_caches')) {
            _prime_post_caches($ids, false, true);
        }

        $settings = TAC_TG_Settings::get();
        $columns  = $atts['columns'] !== '' ? max(2, min(4, (int) $atts['columns'])) : (int) $settings['columns'];

        $cards = [];
        foreach ($rows as $row) {
            $attachment = $row['id'];
            if (!wp_attachment_is_image($attachment)) {
                continue;
            }
            $full = wp_get_attachment_image_url($attachment, 'full');
            if (!$full) {
                continue;
            }
            $caption = trim($row['title']);
            $alt     = trim((string) get_post_meta($attachment, '_wp_attachment_image_alt', true));
            if ($alt === '') {
                $alt = $caption;
            }
            $cards[] = [
                'id'      => $attachment,
                'full'    => $full,
                'caption' => $caption,
                'alt'     => $alt,
            ];
        }
        if (!$cards) {
            return '';
        }

        self::enqueue();

        $cols    = min($columns, count($cards));
        $cols_md = min(2, $cols);
        $sizes   = sprintf('(max-width: 560px) 92vw, (max-width: 1024px) %dvw, %dpx', (int) floor(96 / $cols_md), 400);

        $style = sprintf(
            '--tac-tg-plate:%1$s;--tac-tg-text:%2$s;--tac-tg-cols:%3$d;--tac-tg-cols-md:%4$d;',
            $settings['plate_color'],
            $settings['text_color'],
            $cols,
            $cols_md
        );

        $classes = 'tac-tg' . ($settings['swing'] ? ' tac-tg--sway' : '');

        ob_start();
        ?>
<section class="<?php echo esc_attr($classes); ?>" id="<?php echo esc_attr(wp_unique_id('tac-tg-')); ?>" data-tac-version="<?php echo esc_attr(TAC_TG_VERSION); ?>" dir="rtl" aria-label="<?php esc_attr_e('گالری تصاویر فنی محصول', 'tac-technical-gallery'); ?>" style="<?php echo esc_attr($style); ?>">
	<div class="tac-tg-grid">
<?php foreach ($cards as $i => $card) :
    $has_caption = $card['caption'] !== '';
    $label = $has_caption ? $card['caption'] : sprintf(__('تصویر %d', 'tac-technical-gallery'), $i + 1);
    $img = wp_get_attachment_image($card['id'], 'medium_large', false, [
        'class'    => 'tac-tg-image',
        'alt'      => $card['alt'],
        'loading'  => 'lazy',
        'decoding' => 'async',
        'sizes'    => $sizes,
    ]);
    if (!$img) {
        continue;
    }
    ?>
		<button type="button" class="tac-tg-card<?php echo $has_caption ? '' : ' tac-tg-card--bare'; ?>" data-tac-full="<?php echo esc_url($card['full']); ?>" data-tac-caption="<?php echo esc_attr($card['caption']); ?>" data-tac-alt="<?php echo esc_attr($card['alt']); ?>" aria-haspopup="dialog" aria-label="<?php echo esc_attr(sprintf(__('نمایش بزرگ: %s', 'tac-technical-gallery'), $label)); ?>">
			<span class="tac-tg-sign">
				<span class="tac-tg-photo"><?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput -- core-generated markup. ?><?php if ($has_caption) : ?><span class="tac-tg-grommet tac-tg-grommet--l" aria-hidden="true"></span><span class="tac-tg-grommet tac-tg-grommet--r" aria-hidden="true"></span><?php endif; ?></span>
<?php if ($has_caption) : ?>
				<span class="tac-tg-hang" aria-hidden="true">
					<span class="tac-tg-plate"><span class="tac-tg-plate-face"><span class="tac-tg-plate-label" title="<?php echo esc_attr($card['caption']); ?>"><?php echo esc_html($card['caption']); ?></span></span><span class="tac-tg-grommet tac-tg-grommet--l"></span><span class="tac-tg-grommet tac-tg-grommet--r"></span><span class="tac-tg-screw tac-tg-screw--l"></span><span class="tac-tg-screw tac-tg-screw--r"></span></span>
					<span class="tac-tg-chain tac-tg-chain--l"></span><span class="tac-tg-chain tac-tg-chain--r"></span>
				</span>
<?php endif; ?>
			</span>
		</button>
<?php endforeach; ?>
	</div>
</section>
        <?php
        return trim(ob_get_clean());
    }
}
