<?php
use CandyBuffet\Landings\Corporate\Defaults;
use CandyBuffet\Landings\Corporate\Icons;
use CandyBuffet\Landings\Corporate\View as L;
use CandyBuffet\Landings\Corporate\Settings;
use CandyBuffet\Landings\Corporate\Text as T;

$req = static function ( string $name, string $label, string $type = 'text', string $extra = '' ): string {
	return '<label data-lnd-field class="cbl-field"><input class="cbl-field__input" type="' . $type . '" name="' . $name . '" placeholder=" " required' . $extra . '>'
		. '<span class="cbl-field__label">' . esc_html( $label ) . ' <i>*</i></span><span class="cbl-field__hint" data-hint-for="' . $name . '"></span></label>';
};
?>
<div class="cbl-modal" id="cbl-modal-catalog" data-lnd-modal="catalog" data-track-open="catalog_popup_open" role="dialog" aria-modal="true" aria-labelledby="cbl-catalog-title" hidden>
	<div class="cbl-modal__overlay" data-lnd-close></div>
	<div class="cbl-modal__box cbl-modal__box--catalog">
		<button type="button" class="cbl-modal__close" data-lnd-close aria-label="Закрити"><?= Icons::svg( 'close' ) ?></button>
		<div class="cbl-modal__media"><?= L::img( Settings::image( 'popup_image' ), 'cbl-m', '', false, '420px' ) ?></div>
		<form class="cbl-modal__body" data-lnd-form="catalog_popup"<?= \CandyBuffet\Landings\Corporate\CorporateLanding::instance()->required_attr( 'catalog_popup' ) ?> novalidate>
			<div class="cbl-eyebrow"><?= T::inline( Settings::text( 'popup_eyebrow' ) ) ?></div>
			<div class="cbl-title cbl-modal__title" id="cbl-catalog-title"><?= T::inline( Settings::text( 'popup_title' ) ) ?></div>
			<div class="cbl-text cbl-modal__text"><?= T::block( Settings::text( 'popup_text' ) ) ?></div>
			<div class="cbl-hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
			<label data-lnd-field class="cbl-field"><input class="cbl-field__input" type="tel" name="phone" placeholder=" " required autocomplete="tel" inputmode="tel" data-lnd-phone><span class="cbl-field__label"><?= esc_html( Settings::text( 'popup_placeholder' ) ) ?></span><span class="cbl-field__hint" data-hint-for="phone"></span></label>
			<?= L::btn( Settings::text( 'popup_button' ), [ 'type' => 'submit', 'data-lnd-submit' => '' ] ) ?>
			<p class="cbl-form__error" data-lnd-error hidden></p>
		</form>
	</div>
</div>

<div class="cbl-modal" id="cbl-modal-sample" data-lnd-modal="sample" role="dialog" aria-modal="true" aria-labelledby="cbl-sample-title" hidden>
	<div class="cbl-modal__overlay" data-lnd-close></div>
	<div class="cbl-modal__box cbl-modal__box--form">
		<button type="button" class="cbl-modal__close" data-lnd-close aria-label="Закрити"><?= Icons::svg( 'close' ) ?></button>
		<form class="cbl-modal__body" data-lnd-form="sample"<?= \CandyBuffet\Landings\Corporate\CorporateLanding::instance()->required_attr( 'sample' ) ?> novalidate>
			<div class="cbl-title cbl-modal__title" id="cbl-sample-title"><?= T::inline( Settings::text( 'sample_form_title' ) ) ?></div>
			<?php if ( Settings::text( 'sample_form_text' ) ) : ?><div class="cbl-text cbl-modal__text"><?= T::block( Settings::text( 'sample_form_text' ) ) ?></div><?php endif; ?>
			<div class="cbl-hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
			<?= $req( 'name', 'Ім\'я', 'text', ' autocomplete="name" maxlength="120"' ) ?>
			<?= $req( 'company', 'Компанія', 'text', ' autocomplete="organization" maxlength="160"' ) ?>
			<?= $req( 'phone', 'Телефон', 'tel', ' autocomplete="tel" inputmode="tel" data-lnd-phone' ) ?>
			<div class="cbl-quiz__label">Зручний месенджер <i class="cbl-req">*</i></div>
			<div class="cbl-opts">
				<?php foreach ( Defaults::MESSENGERS as $m ) : ?>
					<label class="cbl-opt"><input type="radio" name="messenger" value="<?= esc_attr( $m ) ?>"><span><?= esc_html( $m ) ?></span></label>
				<?php endforeach; ?>
			</div>
			<span class="cbl-field__hint" data-hint-for="messenger"></span>
			<?= L::btn( Settings::text( 'sample_form_button' ), [ 'type' => 'submit', 'data-lnd-submit' => '' ] ) ?>
			<p class="cbl-form__error" data-lnd-error hidden></p>
		</form>
	</div>
</div>
