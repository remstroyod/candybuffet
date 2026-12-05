<?php
/** 10 · Семпл-бокс. The button opens a short form (name, company, phone, messenger) → «Дякуємо». */
use CandyBuffet\Landings\Corporate\Icons;
use CandyBuffet\Landings\Corporate\View as L;
use CandyBuffet\Landings\Corporate\Text as T;

/** @var array $s */
?>
<section class="cbl-sec cbl-sample" id="sample">
	<div class="cbl-wrap">
		<div class="cbl-sample__box">
			<div class="cbl-sample__media"><?= L::img( $s['image'] ?? 0, 'cbl-l', '', false, '(max-width: 767px) 100vw, 540px' ) ?></div>
			<div class="cbl-sample__body">
				<?= L::head_html( $s ) ?>
				<ul class="cbl-sample__list"<?= T::t( $s, 'item' ) ?>>
					<?php foreach ( (array) $s['items'] as $it ) : ?>
						<li><span class="cbl-circle"><?= Icons::svg( $it['icon'] ?: 'gift' ) ?></span><span><?= T::inline( $it['text'] ) ?></span></li>
					<?php endforeach; ?>
				</ul>
				<?php if ( ! empty( $s['btn'] ) ) : ?>
					<?= L::btn( $s['btn'], [ 'data-lnd-popup' => 'sample', 'data-trigger' => 'sample' ] ) ?>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>
