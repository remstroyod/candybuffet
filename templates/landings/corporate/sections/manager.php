<?php
/** 13 · Персональний менеджер + форма. Messenger buttons — deep links; qty/budget — the same ranges as in the quiz. */
use CandyBuffet\Landings\Corporate\Contacts;
use CandyBuffet\Landings\Corporate\Icons;
use CandyBuffet\Landings\Corporate\View as L;
use CandyBuffet\Landings\Corporate\Settings;
use CandyBuffet\Landings\Corporate\Text as T;

/** @var array $s */
$select = static function ( string $name, string $label, array $options ): string {
	$html = '<label data-lnd-field class="cbl-field cbl-field--select"><select class="cbl-field__input" name="' . esc_attr( $name ) . '" data-lnd-value>'
		. '<option value="" selected></option>';
	foreach ( $options as $o ) {
		$html .= '<option value="' . esc_attr( $o ) . '">' . esc_html( $o ) . '</option>';
	}

	return $html . '</select><span class="cbl-field__label">' . esc_html( $label ) . '</span>' . Icons::svg( 'chev-down', 'cbl-field__chev', 20 ) . '</label>';
};
?>
<section class="cbl-sec cbl-manager" id="<?= esc_attr( L::anchor( 'manager' ) ) ?>">
	<div class="cbl-wrap cbl-manager__grid">
		<div class="cbl-manager__info">
			<?= L::head_html( $s ) ?>
			<div class="cbl-manager__person">
				<span class="cbl-manager__photo">
					<?php if ( ! empty( $s['photo'] ) ) : ?>
						<?= L::img( $s['photo'], 'cbl-s' ) ?>
					<?php else : ?>
						<span class="cbl-manager__nophoto">Фото<br>менеджера</span>
					<?php endif; ?>
				</span>
				<span>
					<span class="cbl-manager__name"<?= T::t( $s, 'name' ) ?>><?= T::inline( $s['name'] ) ?></span>
					<span class="cbl-manager__pos"><?= T::inline( $s['position'] ) ?></span>
				</span>
			</div>
			<?php if ( ! empty( $s['quote'] ) ) : ?>
				<blockquote class="cbl-manager__quote"<?= T::t( $s, 'quote' ) ?>><?= Icons::svg( 'quote', 'cbl-manager__q', 26 ) ?><?= T::inline( $s['quote'] ) ?></blockquote>
			<?php endif; ?>
			<ul class="cbl-manager__contacts">
				<?php foreach ( [ 'telegram' => 'Telegram', 'viber' => 'Viber', 'whatsapp' => 'WhatsApp', 'phone' => 'Телефон', 'email' => 'Email' ] as $type => $label ) : ?>
					<li><a class="cbl-mbtn"<?= Contacts::attrs( $type ) ?>><?= Icons::svg( $type === 'email' ? 'mail' : $type, '', 22 ) ?><span><?= esc_html( $label ) ?></span></a></li>
				<?php endforeach; ?>
			</ul>
			<div class="cbl-manager__hours"><?= Icons::svg( 'clock', '', 20 ) ?><?= esc_html( Settings::text( 'hours' ) ) ?></div>
		</div>
		<form class="cbl-manager__form" data-lnd-form="manager_form"<?= \CandyBuffet\Landings\Corporate\CorporateLanding::instance()->required_attr( 'manager_form' ) ?> novalidate>
			<div class="cbl-manager__form-title"><?= T::inline( $s['form_title'] ) ?></div>
			<?php if ( ! empty( $s['form_text'] ) ) : ?><p class="cbl-manager__form-text"><?= T::inline( $s['form_text'] ) ?></p><?php endif; ?>
			<div class="cbl-hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
			<label data-lnd-field class="cbl-field"><input class="cbl-field__input" type="text" name="name" placeholder=" " required autocomplete="name" maxlength="120"><span class="cbl-field__label"><?= esc_html( $s['name_label'] ) ?></span><span class="cbl-field__hint" data-hint-for="name"></span></label>
			<label data-lnd-field class="cbl-field"><input class="cbl-field__input" type="tel" name="phone" placeholder=" " required autocomplete="tel" inputmode="tel" data-lnd-phone><span class="cbl-field__label"><?= esc_html( $s['phone_label'] ) ?></span><span class="cbl-field__hint" data-hint-for="phone"></span></label>
			<?= $select( 'qty', $s['qty_label'], L::options( 'qty' ) ) ?>
			<?= $select( 'budget', $s['budget_label'], L::options( 'budget' ) ) ?>
			<label data-lnd-field class="cbl-field cbl-field--area"><textarea class="cbl-field__input" name="comment" rows="3" placeholder=" " maxlength="2000"></textarea><span class="cbl-field__label"><?= esc_html( $s['comment_label'] ) ?></span></label>
			<?= L::btn( $s['btn'], [ 'type' => 'submit', 'data-lnd-submit' => '' ] ) ?>
			<p class="cbl-form__error" data-lnd-error hidden></p>
			<p class="cbl-manager__privacy"><?= T::inline( Contacts::placeholders( (string) $s['privacy'] ) ) ?></p>
		</form>
	</div>
</section>
