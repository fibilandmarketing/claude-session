<?php
/**
 * Full-screen landing template (replaces the theme template for the chosen page).
 *
 * @package NeuronBlackFriday
 */

defined( 'ABSPATH' ) || exit;

$nbf_settings = NBF_Frontend::settings();
?><!doctype html>
<html <?php language_attributes(); ?> dir="rtl" class="nbf-html">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php
if ( function_exists( 'wp_body_open' ) ) {
	wp_body_open();
}
echo NBF_Frontend::render( $nbf_settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every value is escaped inside the template.
wp_footer();
?>
</body>
</html>
