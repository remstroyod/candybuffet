<?php
/** 01 · Hero. «Отримати підбірку» → quiz, «Каталог PDF» → pop-up with the phone field (ТЗ v3). */
use CandyBuffet\Landings\Corporate\Icons;
use CandyBuffet\Landings\Corporate\View as L;
use CandyBuffet\Landings\Corporate\Text as T;

/** @var array $s */
?>
<section class="cbl-hero" id="hero">
	<div class="cbl-hero__main">
		<div class="cbl-hero__inner">
			<nav class="cbl-crumbs" aria-label="Хлібні крихти">
				<a href="<?= esc_url( home_url( '/' ) ) ?>">Головна</a>
				<span class="cbl-crumbs__sep" aria-hidden="true"></span>
				<span aria-current="page"><?= esc_html( $s['crumb'] ?: get_the_title() ) ?></span>
			</nav>
			<?= L::head_html( $s, 'h1', 'cbl-hero__title' ) ?>
			<?php if ( ! empty( $s['text'] ) ) : ?>
				<div class="cbl-hero__text"<?= T::t( $s, 'text' ) ?>><?= T::inline( $s['text'] ) ?></div>
			<?php endif; ?>
			<?php if ( ! empty( $s['facts'] ) ) : ?>
				<ul class="cbl-hero__facts"<?= T::t( $s, 'facts' ) ?>>
					<?php foreach ( $s['facts'] as $f ) : ?>
						<li class="cbl-hero__fact">
							<span class="cbl-circle"><?= Icons::svg( $f['icon'] ?: 'gift' ) ?></span>
							<span><?= T::inline( $f['text'] ) ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<div class="cbl-hero__btns">
				<?php if ( ! empty( $s['btn_main'] ) && L::has( 'quiz' ) ) : ?>
					<?= L::btn( $s['btn_main'], [ 'href' => '#quiz', 'data-cbl-anchor' => '' ] ) ?>
				<?php endif; ?>
				<?php if ( ! empty( $s['btn_catalog'] ) ) : ?>
					<?= L::btn( $s['btn_catalog'], [ 'data-lnd-popup' => 'catalog', 'data-trigger' => 'hero' ], 'ghost', 'download' ) ?>
				<?php endif; ?>
			</div>
			<?php if ( ! empty( $s['note'] ) ) : ?>
				<div class="cbl-hero__note"><?= T::inline( $s['note'] ) ?></div>
			<?php endif; ?>
		</div>
	</div>
	<div class="cbl-hero__media">
		<?= L::img( $s['image'] ?? 0, 'cbl-l', 'cbl-hero__img', true, '(max-width: 767px) 100vw, 42vw' ) ?>
	</div>
</section>
