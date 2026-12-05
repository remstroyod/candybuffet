<?php
/** 12 · FAQ. Accordion, the first question open; schema.org FAQPage — View::faq_schema(). */
use CandyBuffet\Landings\Corporate\Icons;
use CandyBuffet\Landings\Corporate\View as L;
use CandyBuffet\Landings\Corporate\Text as T;

/** @var array $s */
?>
<section class="cbl-sec cbl-sec--lav cbl-faq" id="faq">
	<div class="cbl-wrap cbl-faq__grid">
		<div class="cbl-faq__head">
			<?= L::head_html( $s ) ?>
			<?php if ( ! empty( $s['text'] ) ) : ?><div class="cbl-text cbl-faq__text"><?= T::block( $s['text'] ) ?></div><?php endif; ?>
			<?php if ( ! empty( $s['btn'] ) ) : ?>
				<div class="cbl-faq__btn cbl-faq__btn--top"><?= L::btn( $s['btn'], L::has( 'manager' ) ? [ 'href' => '#contacts', 'data-cbl-anchor' => '' ] : [ 'data-lnd-popup' => 'catalog', 'data-trigger' => 'faq' ], 'ghost' ) ?></div>
			<?php endif; ?>
		</div>
		<div class="cbl-faq__list">
			<?php foreach ( (array) $s['items'] as $i => $it ) : ?>
				<details class="cbl-faq__item"<?= $i === 0 ? ' open' : '' ?>>
					<summary class="cbl-faq__q"<?= T::t( $s, 'question' ) ?>>
						<span><?= T::inline( $it['q'] ) ?></span>
						<span class="cbl-faq__ico" aria-hidden="true"><?= Icons::svg( 'plus', 'is-plus', 18 ) ?><?= Icons::svg( 'minus', 'is-minus', 18 ) ?></span>
					</summary>
					<div class="cbl-faq__a"<?= T::t( $s, 'answer' ) ?>><?= T::block( $it['a'] ) ?></div>
				</details>
			<?php endforeach; ?>
		</div>
		<?php if ( ! empty( $s['btn'] ) ) : ?>
			<div class="cbl-faq__btn cbl-faq__btn--bottom"><?= L::btn( $s['btn'], L::has( 'manager' ) ? [ 'href' => '#contacts', 'data-cbl-anchor' => '' ] : [ 'data-lnd-popup' => 'catalog', 'data-trigger' => 'faq' ], 'ghost' ) ?></div>
		<?php endif; ?>
	</div>
</section>
