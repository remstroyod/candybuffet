<?php
/**
 * «Дякуємо» page (/corporate-gifts/thank-you/): «Дякуємо», then «Завантажити каталог PDF» (catalog_download) and
 * Instagram, the «Відповімо до 24 годин» badge, the steps.
 */
use CandyBuffet\Landings\Corporate\Contacts;
use CandyBuffet\Landings\Corporate\Icons;
use CandyBuffet\Landings\Corporate\View as L;
use CandyBuffet\Landings\Corporate\Settings;
use CandyBuffet\Landings\Corporate\Text as T;

$url = trim( (string) Settings::get( 'catalog_url', '' ) );
$attrs = [ 'target' => '_blank', 'rel' => 'noopener', 'data-lnd-download' => '' ];
if ( preg_match( '~^https?://~i', $url ) && wp_parse_url( $url, PHP_URL_HOST ) ) {
	$attrs['href'] = esc_url_raw( $url, [ 'http', 'https' ] );
}
if ( empty( $attrs['href'] ) ) {
	$pdf = (string) Settings::get( 'catalog_pdf', '' );
	if ( is_numeric( $pdf ) ) {
		$pdf = (string) wp_get_attachment_url( (int) $pdf );
	}
	$attrs['href']     = $pdf ?: get_template_directory_uri() . '/assets/landings/corporate/placeholders/catalog-demo.pdf';
	$attrs['download'] = '';
}
?>
<section class="cbl-sec cbl-sec--lav cbl-ty">
	<div class="cbl-wrap">
		<div class="cbl-ty__check"><?= Icons::svg( 'check', '', 44 ) ?></div>
		<div class="cbl-ty__head">
			<div class="cbl-eyebrow cbl-eyebrow--center"><?= T::inline( Settings::text( 'ty_eyebrow' ) ) ?></div>
			<h1 class="cbl-title"><?= T::inline( Settings::text( 'ty_title' ) ) ?></h1>
			<div class="cbl-btns cbl-btns--center">
				<?= L::btn( Settings::text( 'ty_download' ), $attrs, 'main', 'download' ) ?>
				<a class="cbl-btn cbl-btn--link"<?= Contacts::attrs( 'instagram' ) ?>><?= Icons::svg( 'instagram', 'cbl-btn__ico', 20 ) ?><span><?= T::inline( Settings::text( 'ty_instagram' ) ) ?></span></a>
			</div>
			<div class="cbl-ty__badge"><?= Icons::svg( 'clock', '', 20 ) ?><?= T::inline( Settings::text( 'ty_badge' ) ) ?></div>
		</div>
		<div class="cbl-ty__sub"><?= T::inline( Settings::text( 'ty_steps_title' ) ) ?></div>
		<ol class="cbl-ty__steps">
			<?php foreach ( L::steps() as $i => $st ) : ?>
				<li class="cbl-ty__step<?= $i === 0 ? ' is-current' : '' ?>">
					<div class="cbl-ty__num"><?= sprintf( '%02d', $i + 1 ) ?></div>
					<div class="cbl-ty__title"><?= T::inline( $st['title'] ) ?></div>
					<?php if ( ! empty( $st['badge'] ) ) : ?><div class="cbl-badge"><?= T::inline( $st['badge'] ) ?></div><?php endif; ?>
					<div class="cbl-ty__text"><?= T::inline( $st['text'] ) ?></div>
				</li>
			<?php endforeach; ?>
		</ol>
		<p class="cbl-note cbl-note--plain"><?= T::inline( Settings::text( 'ty_note' ) ) ?></p>
	</div>
</section>
