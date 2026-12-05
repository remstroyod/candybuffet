<?php
/** 04 · Подарунки під кожну задачу. Click on a card → quiz with the reason already chosen (step 1). */
use CandyBuffet\Landings\Corporate\View as L;
use CandyBuffet\Landings\Corporate\Text as T;

/** @var array $s */
$to_quiz = L::has( 'quiz' );
?>
<section class="cbl-sec cbl-sec--lav cbl-occ" id="<?= esc_attr( L::anchor( 'occasions' ) ) ?>">
	<div class="cbl-wrap">
		<?= L::head_html( $s ) ?>
		<div class="cbl-occ__grid">
			<?php foreach ( (array) $s['cards'] as $c ) :
				$tag  = $to_quiz ? 'a' : 'div';
				$attr = $to_quiz ? ' href="#quiz" data-cbl-reason="' . esc_attr( $c['reason'] ) . '"' : '';
				?>
				<<?= $tag ?> class="cbl-occ__card<?= ! empty( $c['accent'] ) ? ' is-accent' : '' ?>"<?= $attr ?>>
					<span class="cbl-occ__img"><?= L::img( $c['image'], 'cbl-m', '', false, '(max-width: 767px) 33vw, 400px' ) ?></span>
					<span class="cbl-occ__body">
						<span class="cbl-occ__num"><?= esc_html( $c['num'] ) ?></span>
						<span class="cbl-occ__title"<?= T::t( $s, 'card_title' ) ?>><?= T::inline( $c['title'] ) ?></span>
						<span class="cbl-occ__text"<?= T::t( $s, 'card_text' ) ?>><?= T::inline( $c['text'] ) ?></span>
					</span>
				</<?= $tag ?>>
			<?php endforeach; ?>
		</div>
	</div>
</section>
