<?php
/**
 * 05 · Кейси. Desktop — 3 cards per row, arrows scroll; mobile — swipe, 1 card.
 * «Отримати прорахунок» opens the quiz with the case ID in a hidden field (event case_cta).
 * «Більше кейсів» (mockup: ghost button under the slider): a link if set, otherwise shows all cases as a grid
 * (only when there are more than 3).
 */
use CandyBuffet\Landings\Corporate\Icons;
use CandyBuffet\Landings\Corporate\View as L;
use CandyBuffet\Landings\Corporate\Text as T;

/** @var array $s */
$items   = array_values( (array) $s['items'] );
$count   = count( $items );
$to_quiz = L::has( 'quiz' );
?>
<section class="cbl-sec cbl-cases" id="cases">
	<div class="cbl-wrap">
		<div class="cbl-headrow">
			<div><?= L::head_html( $s ) ?></div>
			<?php if ( $count > 3 ) : ?>
				<div class="cbl-arrows" data-cbl-arrows>
					<button type="button" class="cbl-arrow" data-dir="-1" aria-label="Попередні кейси"><?= Icons::svg( 'arrow-left' ) ?></button>
					<button type="button" class="cbl-arrow" data-dir="1" aria-label="Наступні кейси"><?= Icons::svg( 'arrow-right' ) ?></button>
				</div>
			<?php endif; ?>
		</div>
		<div class="cbl-slider" data-cbl-slider>
			<div class="cbl-slider__track cbl-cases__track" data-cbl-track>
				<?php foreach ( $items as $c ) :
					$imgs = array_values( array_filter( (array) ( $c['images'] ?? [] ) ) );
					$cid  = $c['case_id'] ?: sanitize_title( $c['client'] );
					?>
					<article class="cbl-case" data-case="<?= esc_attr( $cid ) ?>">
						<div class="cbl-case__head"<?= T::t( $s, 'case_title' ) ?>>
							<span class="cbl-case__client"><?= T::inline( $c['client'] ) ?></span>
							<?php if ( $c['industry'] ) : ?><span class="cbl-case__industry">· <?= T::inline( $c['industry'] ) ?></span><?php endif; ?>
						</div>
						<div class="cbl-case__imgs cbl-case__imgs--<?= max( 1, min( 2, count( $imgs ) ) ) ?>">
							<?php foreach ( array_slice( $imgs, 0, 2 ) as $img ) : ?>
								<?= L::img( is_array( $img ) ? $img['ID'] : $img, 'cbl-m', '', false, '(max-width: 767px) 80vw, 360px' ) ?>
							<?php endforeach; ?>
						</div>
						<div class="cbl-case__body"<?= T::t( $s, 'case_text' ) ?>>
							<div class="cbl-case__label">Задача</div>
							<div class="cbl-case__task"><?= T::inline( $c['task'] ) ?></div>
							<div class="cbl-case__label">Рішення</div>
							<div class="cbl-case__solution"><?= T::inline( $c['solution'] ) ?></div>
						</div>
						<dl class="cbl-case__nums">
							<div><dt><?= T::inline( $c['qty'] ) ?></dt><dd>тираж</dd></div>
							<div><dt><?= T::inline( $c['days'] ) ?></dt><dd>термін</dd></div>
							<div><dt><?= T::inline( $c['price'] ) ?></dt><dd>грн / подарунок</dd></div>
						</dl>
						<?php if ( $to_quiz && ! empty( $s['btn_case'] ) ) : ?>
							<?= L::btn( $s['btn_case'], [ 'href' => '#quiz', 'data-cbl-case' => $cid ], 'ghost' ) ?>
						<?php endif; ?>
					</article>
				<?php endforeach; ?>
			</div>
			<?php if ( $count > 1 ) : ?>
				<div class="cbl-dots" data-cbl-dots aria-hidden="true"></div>
			<?php endif; ?>
		</div>
		<?php if ( ! empty( $s['btn_more'] ) && ( ! empty( $s['more_url'] ) || $count > 3 ) ) : ?>
			<div class="cbl-center">
				<?php if ( ! empty( $s['more_url'] ) ) : ?>
					<?= L::btn( $s['btn_more'], [ 'href' => $s['more_url'], 'target' => '_blank', 'rel' => 'noopener' ], 'ghost' ) ?>
				<?php else : ?>
					<?= L::btn( $s['btn_more'], [ 'data-cbl-expand' => 'cases' ], 'ghost' ) ?>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
