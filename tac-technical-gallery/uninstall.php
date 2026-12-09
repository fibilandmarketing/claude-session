<?php
/**
 * Removes only the 2.x appearance settings.
 *
 * Gallery data (_tac_technical_gallery_v1 post meta) is deliberately kept: it is
 * shared with the 1.x MU plugin and is product content, not plugin configuration.
 * The 1.x option tac_technical_gallery_appearance is also left in place.
 */

defined('WP_UNINSTALL_PLUGIN') || exit;

delete_option('tac_tg_settings');
