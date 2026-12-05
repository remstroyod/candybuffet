<?php
use CandyBuffet\Landings\Corporate\Contacts;
use CandyBuffet\Landings\Corporate\Icons;
use CandyBuffet\Landings\Corporate\View as L;
use CandyBuffet\Landings\Corporate\Settings;
?>
<?php if ( Settings::on( 'float_on' ) ) : ?>
	<div class="cbl-float" data-cbl-float>
		<ul class="cbl-float__list" id="cbl-float-list" hidden>
			<?php foreach ( [ 'telegram', 'viber', 'whatsapp', 'phone' ] as $type ) : ?>
				<li><a class="cbl-float__item" aria-label="<?= esc_attr( Contacts::link( $type )['label'] ?: 'Телефон' ) ?>"<?= Contacts::attrs( $type ) ?>><?= Icons::svg( $type, '', 22 ) ?></a></li>
			<?php endforeach; ?>
		</ul>
		<button type="button" class="cbl-float__toggle" aria-expanded="false" aria-controls="cbl-float-list" aria-label="Написати нам" data-cbl-float-toggle>
			<?= Icons::svg( 'chat', 'is-open', 26 ) ?><?= Icons::svg( 'close', 'is-close', 24 ) ?>
		</button>
	</div>
<?php endif; ?>
<?php if ( Settings::on( 'sticky_on' ) && L::has( 'quiz' ) ) : ?>
	<div class="cbl-sticky" data-cbl-sticky hidden>
		<a class="cbl-btn cbl-btn--main cbl-btn--block" href="#quiz" data-cbl-anchor><span><?= esc_html( Settings::text( 'sticky_text' ) ) ?></span></a>
	</div>
<?php endif; ?>
