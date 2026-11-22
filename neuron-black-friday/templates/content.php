<?php
/**
 * Landing markup — mirrors the approved design (BlackFriday.dc.html) one-to-one.
 * Every dynamic value is escaped through the nbf_* helpers.
 *
 * @package NeuronBlackFriday
 */

defined( 'ABSPATH' ) || exit;

$s     = nbf_ctx();
$g     = $s['general'];
$codes = $s['codes'];
$hero  = $s['hero'];
$prods = $s['products'];
$cash  = $codes['cash_code'];
$inst  = $codes['inst_code'];

$nbf_countdown = static function () use ( $hero ) {
	$units = array( 'lbl_d' => '', 'lbl_h' => '', 'lbl_m' => '', 'lbl_s' => ' cs' );
	$out   = '<div class="cd-row js-cd">';
	foreach ( $units as $k => $cls ) {
		$out .= '<div class="cd-unit' . $cls . '"><div class="cd-digits"><span class="dg"><span>۰</span></span><span class="dg"><span>۰</span></span></div><span class="cd-lbl">' . esc_html( $hero[ $k ] ) . '</span></div>';
	}
	return $out . '</div>';
};

$detail_items = array();
foreach ( $prods['items'] as $p ) {
	if ( ! empty( $p['show_detail'] ) && '' !== $p['anchor'] ) {
		$detail_items[] = $p;
	}
}
?>
<div class="nbf bf-root<?php echo nbf_on( 'dock' ) ? '' : ' no-dock'; ?>" dir="rtl" data-nbf>

<div class="page-bg" aria-hidden="true"></div>

<header class="hdr" id="hdr">
	<div class="wrap hdr-in">
		<a class="logo" href="<?php echo esc_url( $g['site_url'] ); ?>" aria-label="نورون، صفحهٔ اصلی"><img src="<?php echo esc_url( nbf_asset( $g['logo'] ) ); ?>" alt="نورون" width="106" height="34"></a>
		<?php if ( ! empty( $s['header']['nav'] ) ) : ?>
		<nav class="hdr-nav" aria-label="بخش‌های صفحه">
			<?php foreach ( $s['header']['nav'] as $it ) : ?>
				<a href="<?php echo esc_url( $it['href'] ); ?>"><?php echo nbf_t( $it['label'] ); ?></a>
			<?php endforeach; ?>
		</nav>
		<?php endif; ?>
		<div class="hdr-cta">
			<?php if ( $s['header']['show_mini'] ) : ?>
				<span class="mini-cd" aria-live="off"><i></i><span><?php echo nbf_t( $s['header']['mini_label'] ); ?> <b class="js-mini">—</b></span></span>
			<?php endif; ?>
			<?php if ( '' !== $s['header']['back_label'] ) : ?>
				<a class="btn btn-glass btn-sm" href="<?php echo esc_url( $g['site_url'] ); ?>"><?php echo nbf_t( $s['header']['back_label'] ); ?></a>
			<?php endif; ?>
		</div>
	</div>
	<span class="prog" aria-hidden="true"></span>
</header>

<main>
<?php if ( nbf_on( 'hero' ) ) : ?>
<!-- ═════ HERO ═════ -->
<section class="hero" id="top">
	<div class="wrap">
		<div class="hero-grid">
			<div class="hero-txt">
				<p class="hero-pre rv" data-d="1"><?php echo nbf_r( $hero['pre'] ); ?></p>
				<h1 class="h1 rv" data-d="1">
					<span class="ln"><span class="l1 ghost" aria-hidden="true"><?php echo nbf_t( $hero['line1'] ); ?></span><span class="l1"><?php echo nbf_t( $hero['line1'] ); ?></span></span>
					<span class="ln"><span class="l2 ghost" aria-hidden="true"><?php echo nbf_t( $hero['line2'] ); ?></span><span class="l2"><?php echo nbf_t( $hero['line2'] ); ?></span></span>
				</h1>
				<p class="hero-sub rv" data-d="2"><?php echo nbf_r( $hero['sub'] ); ?></p>

				<?php if ( $hero['show_tickets'] ) : ?>
				<div class="tickets">
					<?php if ( '' !== $cash ) : ?>
					<article class="tk tk-cash rv" data-d="2" data-tilt>
						<div class="tk-main">
							<div class="tk-top"><span class="tk-label"><?php echo nbf_icon( 'cash', 18, '#FFD2A8', 1.9 ); ?><?php echo nbf_t( $codes['cash_label'] ); ?></span><?php if ( '' !== $codes['cash_flag'] ) : ?><span class="tk-flag"><?php echo nbf_t( $codes['cash_flag'] ); ?></span><?php endif; ?></div>
							<div class="tk-amount"><b><?php echo nbf_t( $codes['cash_amount'] ); ?></b><span><?php echo nbf_ml( $codes['cash_unit'] ); ?></span></div>
							<?php if ( '' !== $codes['cash_extra'] ) : ?><p class="tk-plus"><?php echo nbf_r( $codes['cash_extra'] ); ?></p><?php endif; ?>
						</div>
						<div class="tk-cut"></div>
						<div class="tk-code">
							<?php echo nbf_code_btn( $cash, $codes['copy_label'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<a class="btn btn-or" href="<?php echo nbf_url( $codes['cash_url'] ); ?>"><?php echo nbf_t( $codes['cash_btn'] ); ?></a>
						</div>
					</article>
					<?php endif; ?>
					<?php if ( '' !== $inst ) : ?>
					<article class="tk tk-inst rv" data-d="3" data-tilt>
						<div class="tk-main">
							<div class="tk-top"><span class="tk-label"><?php echo nbf_icon( 'calendar', 18, '#FFD2A8', 1.9 ); ?><?php echo nbf_t( $codes['inst_label'] ); ?></span><?php if ( '' !== $codes['inst_flag'] ) : ?><span class="tk-flag dim"><?php echo nbf_t( $codes['inst_flag'] ); ?></span><?php endif; ?></div>
							<div class="tk-amount"><b><?php echo nbf_t( $codes['inst_amount'] ); ?></b><span><?php echo nbf_ml( $codes['inst_unit'] ); ?></span></div>
							<?php if ( '' !== $codes['inst_extra'] ) : ?><p class="tk-cond"><?php echo nbf_r( $codes['inst_extra'] ); ?></p><?php endif; ?>
						</div>
						<div class="tk-cut"></div>
						<div class="tk-code">
							<?php echo nbf_code_btn( $inst, $codes['copy_label'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<a class="btn btn-glass" href="<?php echo nbf_url( $codes['inst_url'] ); ?>"><?php echo nbf_t( $codes['inst_btn'] ); ?></a>
						</div>
					</article>
					<?php endif; ?>
				</div>
				<?php endif; ?>
			</div>

			<div class="stage" aria-hidden="true">
				<div class="portal"><div class="portal-ring"></div><div class="portal-ring r2"></div><div class="portal-core"></div></div>
				<?php if ( '' !== $hero['image'] ) : ?><img class="benz" src="<?php echo esc_url( nbf_asset( $hero['image'] ) ); ?>" alt="" fetchpriority="high"><?php endif; ?>
				<?php
				echo nbf_spark( 'top:30%;left:-2%;animation-delay:-.6s' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo nbf_spark( 'top:4%;left:38%;width:30px;height:30px;animation-delay:-1.4s' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo nbf_spark( 'bottom:2%;right:6%;width:56px;height:56px;animation-delay:-2s' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
			</div>
		</div>

		<?php if ( $hero['show_countdown'] ) : ?>
		<div class="cd rv" role="timer" aria-label="زمان باقی‌مانده تا پایان جشنواره">
			<?php echo $nbf_countdown(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<div class="cd-cap js-cap"><?php echo nbf_icon( 'clock', 18, '#FFB06E', 2 ); ?><span><?php echo nbf_t( $hero['cd_caption'] ); ?> <b><?php echo nbf_t( $hero['cd_caption_b'] ); ?></b></span></div>
		</div>
		<?php endif; ?>
	</div>
</section>
<?php endif; ?>

<?php
if ( nbf_on( 'tape' ) ) :
	$speed = max( 8, (float) $s['tape']['speed'] );
	foreach ( array( 'items1' => '', 'items2' => ' t2' ) as $key => $cls ) :
		if ( empty( $s['tape'][ $key ] ) ) {
			continue;
		}
		$group = '<span>';
		foreach ( $s['tape'][ $key ] as $it ) {
			$group .= '<span>' . nbf_tape_text( $it['text'] ) . '</span><span class="st">✦</span>';
		}
		$group .= '</span>';
		$dur = '' === $cls ? $speed : $speed * 1.25;
		?>
<div class="tape<?php echo esc_attr( $cls ); ?>" aria-hidden="true"><div class="tape-in"><div class="tape-track" style="animation-duration:<?php echo esc_attr( $dur ); ?>s"><?php echo str_repeat( $group, 4 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div></div></div>
		<?php
	endforeach;
endif;
?>

<?php if ( nbf_on( 'products' ) && ( ! empty( $prods['items'] ) || $prods['org_show'] ) ) : ?>
<!-- ═════ PRODUCTS SLIDER (quick compare) ═════ -->
<section class="sec" id="products" style="padding-top:96px">
	<div class="wrap">
		<div class="sl-head rv">
			<div style="display:flex;flex-direction:column;gap:12px">
				<?php if ( '' !== $prods['kicker'] ) : ?><span class="kicker"><i></i><?php echo nbf_t( $prods['kicker'] ); ?></span><?php endif; ?>
				<h2 class="h2"><?php echo nbf_h( $prods['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
			</div>
			<div class="sl-nav"><button type="button" class="snav neo" data-snav="1" aria-label="محصولات قبلی"><?php echo nbf_icon( 'next', 20, '#FFFFFF', 2.2 ); ?></button><button type="button" class="snav neo" data-snav="-1" aria-label="محصولات بعدی"><?php echo nbf_icon( 'prev', 20, '#FFFFFF', 2.2 ); ?></button></div>
		</div>
		<div class="slider" id="slider" role="list" aria-label="مقایسهٔ سریع محصولات نورون">
			<?php
			foreach ( $prods['items'] as $i => $p ) :
				$has_detail = ! empty( $p['show_detail'] ) && '' !== $p['anchor'];
				?>
			<article class="sc neo rv" data-d="<?php echo (int) min( $i, 4 ); ?>" role="listitem">
				<div class="sc-img"><?php if ( '' !== $p['badge'] ) : ?><span class="sc-badge"><?php echo nbf_t( $p['badge'] ); ?></span><?php endif; ?><?php if ( '' !== $p['image'] ) : ?><img<?php echo $p['cover'] ? ' class="cov"' : ''; ?> src="<?php echo esc_url( nbf_asset( $p['image'] ) ); ?>" alt="<?php echo esc_attr( $p['type'] . ' نورون ' . $p['model'] ); ?>" loading="lazy"><?php endif; ?></div>
				<div class="sc-name"><b><?php echo nbf_t( $p['model'] ); ?></b><span><?php echo nbf_t( $p['type'] ); ?></span></div>
				<ul class="sc-rows neo-in">
					<li><span><?php echo nbf_t( $prods['lbl_usage'] ); ?></span><span><?php echo nbf_t( $p['usage'] ); ?></span></li>
					<li><span><?php echo nbf_t( $prods['lbl_feature'] ); ?></span><span><?php echo nbf_t( $p['feature'] ); ?></span></li>
					<li><span><?php echo nbf_t( $prods['lbl_inst'] ); ?></span><span><?php if ( $p['inst_ok'] ) : ?><span class="yes"><?php echo nbf_icon( 'check', 16, '#7EE0AE', 2.2 ); ?><?php echo nbf_t( $prods['lbl_inst_ok'] ); ?></span><?php else : ?><?php echo nbf_t( $p['inst_text'] ); ?><?php endif; ?></span></li>
				</ul>
				<?php if ( '' !== $p['price'] ) : ?><div class="sc-price"><b><?php echo esc_html( nbf_price( $p['price'] ) ); ?></b><small><?php echo nbf_t( $prods['currency'] ); ?></small></div><?php endif; ?>
				<div class="sc-act"<?php echo $has_detail ? '' : ' style="grid-template-columns:1fr"'; ?>><a class="btn btn-or" href="<?php echo nbf_url( $p['buy_url'] ); ?>"><?php echo nbf_t( $p['buy_label'] ); ?></a><?php if ( $has_detail ) : ?><a class="sc-more" href="#p-<?php echo esc_attr( $p['anchor'] ); ?>"><?php echo nbf_t( $prods['lbl_details'] ); ?></a><?php endif; ?></div>
			</article>
			<?php endforeach; ?>
			<?php if ( $prods['org_show'] ) : ?>
			<article class="sc sc-org glass rv" data-d="4" role="listitem"><span class="fc-ic"><?php echo nbf_icon( 'truck', 26, '#17191C', 2 ); ?></span><b style="font-size:19px"><?php echo nbf_t( $prods['org_title'] ); ?></b><span style="color:var(--mut);font-size:14px;line-height:1.9"><?php echo nbf_t( $prods['org_text'] ); ?></span><?php if ( '' !== $prods['org_btn'] ) : ?><a class="btn btn-glass" href="<?php echo nbf_url( $prods['org_url'] ); ?>"><?php echo nbf_t( $prods['org_btn'] ); ?></a><?php endif; ?></article>
			<?php endif; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<?php if ( nbf_on( 'offers' ) || nbf_on( 'pack' ) ) : ?>
<!-- ═════ OFFERS (two codes) + slim pack ═════ -->
<section class="sec" id="offers" style="padding-top:60px">
	<div class="wrap">
		<?php if ( nbf_on( 'offers' ) ) : $o = $s['offers']; ?>
		<div class="sec-head rv">
			<?php if ( '' !== $o['kicker'] ) : ?><span class="kicker"><i></i><?php echo nbf_t( $o['kicker'] ); ?></span><?php endif; ?>
			<h2 class="h2"><?php echo nbf_h( $o['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
			<?php if ( '' !== $o['lead'] ) : ?><p class="lead"><?php echo nbf_t( $o['lead'] ); ?></p><?php endif; ?>
		</div>
		<div class="offers">
			<article class="offer feat glass rv" data-tilt>
				<span class="glow"></span>
				<div class="offer-h"><span class="offer-ic or"><?php echo nbf_icon( 'cash', 28, '#17191C', 2 ); ?></span><h3><?php echo nbf_t( $o['cash_title'] ); ?><small><?php echo nbf_t( $o['cash_sub'] ); ?></small></h3></div>
				<ul>
					<?php foreach ( $o['cash_points'] as $pt ) : ?>
					<li><?php echo nbf_icon( 'check', 20, '#F48026', 2 ); ?><span><?php echo nbf_r( $pt['text'] ); ?></span></li>
					<?php endforeach; ?>
				</ul>
				<?php echo nbf_code_btn( $cash, $codes['copy_label'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</article>
			<article class="offer glass rv" data-d="1" data-tilt>
				<div class="offer-h"><span class="offer-ic neo"><?php echo nbf_icon( 'calendar', 26, '#FFB06E', 1.9 ); ?></span><h3><?php echo nbf_t( $o['inst_title'] ); ?><small><?php echo nbf_t( $o['inst_sub'] ); ?></small></h3></div>
				<ul>
					<?php foreach ( $o['inst_points'] as $pt ) : ?>
					<li><?php echo nbf_icon( 'check', 20, '#F48026', 2 ); ?><span><?php echo nbf_r( $pt['text'] ); ?></span></li>
					<?php endforeach; ?>
				</ul>
				<?php echo nbf_code_btn( $inst, $codes['copy_label'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</article>
		</div>
		<?php endif; ?>
		<?php if ( nbf_on( 'pack' ) ) : $pk = $s['pack']; ?>
		<div class="packbar glass rv" id="pack">
			<?php if ( '' !== $pk['image'] ) : ?><img src="<?php echo esc_url( nbf_asset( $pk['image'] ) ); ?>" alt="<?php echo esc_attr( $pk['title'] ); ?>" loading="lazy"><?php endif; ?>
			<div class="pb-txt"><b><?php echo nbf_t( $pk['title'] ); ?></b><span><?php echo nbf_t( $pk['text'] ); ?></span></div>
			<span class="pb-tag"><?php if ( '' !== $pk['old_price'] ) : ?><s><?php echo nbf_t( $pk['old_price'] ); ?></s><?php endif; ?><b><?php echo nbf_t( $pk['tag'] ); ?></b></span>
		</div>
		<?php endif; ?>
	</div>
</section>
<?php endif; ?>

<?php
if ( nbf_on( 'products' ) ) :
	foreach ( $detail_items as $i => $p ) :
		$flip = 1 === $i % 2;
		$c1   = $flip ? 'top:8%;right:-4%' : 'top:8%;left:-4%';
		$c2   = $flip ? 'bottom:10%;left:-4%;animation-delay:-2.4s' : 'bottom:10%;right:-4%;animation-delay:-2.4s';
		?>
<!-- ═════ PRODUCT: <?php echo esc_html( $p['model'] ); ?> ═════ -->
<section class="sec" id="p-<?php echo esc_attr( $p['anchor'] ); ?>">
	<div class="wrap">
		<div class="pd<?php echo $flip ? ' flip' : ''; ?>">
			<div class="pd-vis glass rv" data-tilt><span class="pd-ghost" aria-hidden="true"><?php echo nbf_t( $p['model'] ); ?></span><div class="pd-img"><?php if ( '' !== $p['image'] ) : ?><img src="<?php echo esc_url( nbf_asset( $p['image'] ) ); ?>" alt="<?php echo esc_attr( $p['type'] . ' نورون مدل ' . $p['model'] ); ?>" loading="lazy"<?php echo $p['cover'] ? ' style="width:100%;height:100%;object-fit:cover;mix-blend-mode:normal"' : ''; ?>><?php endif; ?></div><?php if ( '' !== $p['d_chip1'] ) : ?><span class="pd-chip glass" style="<?php echo esc_attr( $c1 ); ?>"><span class="fc-ic" style="width:30px;height:30px;border-radius:9px"><?php echo nbf_icon( 'gift', 16, '#17191C', 2 ); ?></span><?php echo nbf_t( $p['d_chip1'] ); ?></span><?php endif; ?><?php if ( '' !== $p['d_chip2'] ) : ?><span class="pd-chip glass" style="<?php echo esc_attr( $c2 ); ?>"><?php echo nbf_icon( 'shield', 18, '#FFB06E', 2 ); ?> <?php echo nbf_t( $p['d_chip2'] ); ?></span><?php endif; ?></div>
			<div class="pd-txt">
				<?php if ( '' !== $p['d_kicker'] ) : ?><span class="kicker rv"><i></i><?php echo nbf_t( $p['d_kicker'] ); ?></span><?php endif; ?>
				<h2 class="h2 rv"><?php echo nbf_t( $p['d_title'] ); ?> <span class="m"><?php echo nbf_t( $p['model'] ); ?></span></h2>
				<?php if ( '' !== $p['d_lead'] ) : ?><p class="lead rv"><?php echo nbf_t( $p['d_lead'] ); ?></p><?php endif; ?>
				<?php if ( ! empty( $p['d_features'] ) ) : ?>
				<ul class="feats rv"><?php foreach ( $p['d_features'] as $ft ) : ?><li class="neo"><?php echo nbf_icon( 'check', 20, '#F48026', 2 ); ?><span><?php echo nbf_t( $ft['text'] ); ?><?php if ( '' !== $ft['badge'] ) : ?><span class="tbd"><?php echo nbf_t( $ft['badge'] ); ?></span><?php endif; ?></span></li><?php endforeach; ?></ul>
				<?php endif; ?>
				<div class="pd-buy neo rv"><div class="pd-price"><small><?php echo nbf_t( $prods['lbl_price'] ); ?></small><b><?php echo esc_html( nbf_price( $p['price'] ) ); ?><span><?php echo nbf_t( $prods['currency'] ); ?></span></b></div><?php echo nbf_code_btn( $cash, $codes['copy_label'], 'width:auto;flex:1;min-width:190px' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><a class="btn btn-or" href="<?php echo nbf_url( $p['buy_url'] ); ?>"><?php echo nbf_t( $p['buy_label'] ); ?></a></div>
				<?php if ( '' !== $p['d_hint1'] || '' !== $p['d_hint2'] ) : ?>
				<div class="pd-hint rv"><?php if ( '' !== $p['d_hint1'] ) : ?><span><?php echo nbf_r( $p['d_hint1'] ); ?></span><?php endif; ?><?php if ( '' !== $p['d_hint2'] ) : ?><span<?php echo $p['d_hint2_ok'] ? ' class="ok"' : ''; ?>><?php echo nbf_t( $p['d_hint2'] ); ?></span><?php endif; ?></div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>
		<?php
	endforeach;
endif;
?>

<?php if ( nbf_on( 'steps' ) ) : $st = $s['steps']; ?>
<!-- ═════ STEPS ═════ -->
<section class="sec" id="steps">
	<div class="wrap">
		<div class="sec-head rv">
			<?php if ( '' !== $st['kicker'] ) : ?><span class="kicker"><i></i><?php echo nbf_t( $st['kicker'] ); ?></span><?php endif; ?>
			<h2 class="h2"><?php echo nbf_h( $st['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
		</div>
		<?php if ( ! empty( $st['items'] ) ) : ?>
		<div class="steps">
			<?php foreach ( $st['items'] as $i => $it ) : ?>
			<div class="step glass rv"<?php echo $i ? ' data-d="' . (int) min( $i, 4 ) . '"' : ''; ?>><span class="step-n"><?php echo esc_html( nbf_fa( $i + 1 ) ); ?></span><h3><?php echo nbf_t( $it['title'] ); ?></h3><p><?php echo nbf_t( $it['text'] ); ?></p></div>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
		<?php if ( $st['show_guarantees'] && ! empty( $st['guarantees'] ) ) : ?>
		<div class="gs">
			<?php foreach ( $st['guarantees'] as $i => $it ) : ?>
			<div class="g neo rv"<?php echo $i ? ' data-d="' . (int) min( $i, 4 ) . '"' : ''; ?>><span class="g-ic"><?php echo nbf_icon( $it['icon'], 24, '#FFB06E', 1.9 ); ?></span><b><?php echo nbf_t( $it['title'] ); ?></b><span><?php echo nbf_t( $it['text'] ); ?></span></div>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
	</div>
</section>
<?php endif; ?>

<?php if ( nbf_on( 'faq' ) && ! empty( $s['faq']['items'] ) ) : $fq = $s['faq']; ?>
<!-- ═════ FAQ ═════ -->
<section class="sec" id="faq">
	<div class="wrap">
		<div class="sec-head rv">
			<?php if ( '' !== $fq['kicker'] ) : ?><span class="kicker"><i></i><?php echo nbf_t( $fq['kicker'] ); ?></span><?php endif; ?>
			<h2 class="h2"><?php echo nbf_h( $fq['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
		</div>
		<div class="faq">
			<?php foreach ( $fq['items'] as $i => $it ) : ?>
			<details class="qa glass rv"<?php echo ( 0 === $i && $fq['open_first'] ) ? ' open' : ''; ?>><summary><?php echo nbf_t( $it['q'] ); ?><span class="pm"><?php echo nbf_icon( 'plus', 18, '#FFB06E', 2.4 ); ?></span></summary><div class="qa-body"><p><?php echo nbf_ml( $it['a'] ); ?></p></div></details>
			<?php endforeach; ?>
		</div>
	</div>
</section>
	<?php
	if ( $fq['schema'] ) {
		$ld = array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array() );
		foreach ( $fq['items'] as $it ) {
			$ld['mainEntity'][] = array(
				'@type'          => 'Question',
				'name'           => nbf_ph( $it['q'] ),
				'acceptedAnswer' => array( '@type' => 'Answer', 'text' => nbf_ph( $it['a'] ) ),
			);
		}
		echo '<script type="application/ld+json">' . wp_json_encode( $ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . '</script>';
	}
endif;
?>

<?php if ( nbf_on( 'final' ) ) : $fn = $s['final']; ?>
<!-- ═════ FINAL CTA ═════ -->
<section class="sec" style="padding-top:40px">
	<div class="wrap">
		<div class="final glass rv">
			<?php if ( '' !== $fn['kicker'] ) : ?><span class="kicker"><i></i><?php echo nbf_t( $fn['kicker'] ); ?></span><?php endif; ?>
			<h2 class="h2"><?php echo nbf_h( $fn['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
			<?php if ( $fn['show_countdown'] ) { echo $nbf_countdown(); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php if ( $fn['show_codes'] ) : ?>
			<div class="final-codes">
				<?php echo nbf_code_btn( $cash, $codes['cash_final'] ) . nbf_code_btn( $inst, $codes['inst_final'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<?php endif; ?>
			<?php if ( '' !== $fn['btn'] ) : ?><a class="btn btn-or" href="<?php echo nbf_url( $fn['url'] ); ?>" style="min-width:260px"><?php echo nbf_t( $fn['btn'] ); ?></a><?php endif; ?>
		</div>
	</div>
</section>
<?php endif; ?>
</main>

<footer><div class="wrap"><?php echo nbf_t( $g['footer_text'] ); ?></div></footer>

<?php if ( nbf_on( 'dock' ) ) : ?>
<div class="dock glass" id="mbar" role="region" aria-label="کدهای تخفیف بلک فرایدی">
	<?php if ( $s['dock']['show_timer'] ) : ?><span class="dock-t"><?php echo nbf_icon( 'clock', 18, '#FFB06E', 2 ); ?><b class="js-mini2">—</b></span><?php endif; ?>
	<?php foreach ( array( 'cash' => $cash, 'inst' => $inst ) as $k => $code ) : if ( '' === $code ) { continue; } ?>
	<button type="button" class="dk" data-copy="<?php echo esc_attr( $code ); ?>" aria-label="<?php echo esc_attr( 'کپی کد ' . $codes[ $k . '_label' ] . ' ' . $code ); ?>"><small><?php echo nbf_t( $codes[ $k . '_dock' ] ); ?></small><span class="en"><?php echo esc_html( $code ); ?></span><i><?php echo nbf_icon( 'copy', 15, 'currentColor', 2 ); ?></i></button>
	<?php endforeach; ?>
	<?php if ( '' !== $s['dock']['buy'] ) : ?><a class="btn btn-or dock-buy" href="<?php echo nbf_url( '' ); ?>"><?php echo nbf_t( $s['dock']['buy'] ); ?></a><?php endif; ?>
</div>
<?php endif; ?>
<div class="toast glass" id="toast" role="status" aria-live="polite"><?php echo nbf_icon( 'check', 22, '#7EE0AE', 2.2 ); ?><span id="toastT"></span></div>

</div>
