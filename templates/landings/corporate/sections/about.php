<?php
/** 02 · Про подарунки з турботою. «Залишити заявку» → quiz, «Написати в Direct» → Instagram Direct. */
use CandyBuffet\Landings\Corporate\Contacts;
use CandyBuffet\Landings\Corporate\Icons;
use CandyBuffet\Landings\Corporate\View as L;
use CandyBuffet\Landings\Corporate\Text as T;

/** @var array $s */
?>
<section class="cbl-sec cbl-about" id="about">
	<div class="cbl-wrap cbl-about__grid">
		<div class="cbl-about__head"><?= L::head_html( $s ) ?></div>
		<div class="cbl-about__body">
			<?php if ( ! empty( $s['lead'] ) ) : ?>
				<div class="cbl-about__lead"<?= T::t( $s, 'lead' ) ?>><?= T::block( $s['lead'] ) ?></div>
			<?php endif; ?>
			<div class="cbl-text"<?= T::t( $s, 'text' ) ?>><?= T::block( $s['text'] ) ?></div>
			<div class="cbl-btns">
				<?php if ( ! empty( $s['btn_main'] ) && L::has( 'quiz' ) ) : ?>
					<?= L::btn( $s['btn_main'], [ 'href' => '#quiz', 'data-cbl-anchor' => '' ] ) ?>
				<?php endif; ?>
				<?php if ( ! empty( $s['btn_direct'] ) ) : ?>
					<a class="cbl-btn cbl-btn--link"<?= Contacts::attrs( 'direct' ) ?>><?= Icons::svg( 'instagram', 'cbl-btn__ico', 20 ) ?><span><?= T::inline( $s['btn_direct'] ) ?></span></a>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>
