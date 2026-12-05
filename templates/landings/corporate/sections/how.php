<?php
/** 07 · Як ми працюємо. */
use CandyBuffet\Landings\Corporate\View as L;
use CandyBuffet\Landings\Corporate\Text as T;

/** @var array $s */
?>
<section class="cbl-sec cbl-sec--lav cbl-how" id="how">
	<div class="cbl-wrap">
		<?= L::head_html( $s ) ?>
		<ol class="cbl-how__steps">
			<?php foreach ( (array) $s['steps'] as $i => $st ) : ?>
				<li class="cbl-how__step">
					<div class="cbl-how__num"><?= sprintf( '%02d', $i + 1 ) ?></div>
					<div class="cbl-how__body">
						<div class="cbl-how__title"<?= T::t( $s, 'step_title' ) ?>><?= T::inline( $st['title'] ) ?></div>
						<?php if ( ! empty( $st['badge'] ) ) : ?><div class="cbl-badge"><?= T::inline( $st['badge'] ) ?></div><?php endif; ?>
						<div class="cbl-how__text"<?= T::t( $s, 'step_text' ) ?>><?= T::inline( $st['text'] ) ?></div>
					</div>
				</li>
			<?php endforeach; ?>
		</ol>
		<?php if ( ! empty( $s['note'] ) ) : ?>
			<p class="cbl-note"><?= T::inline( $s['note'] ) ?></p>
		<?php endif; ?>
	</div>
</section>
