<?php
/**
 * 06 · Квіз (4 кроки). Progress bar, «Назад», answers kept when going back.
 * Hidden fields: case ID, reason from a scenario card, UTM (cookie). Step 4 — all fields required (ТЗ v3).
 */
use CandyBuffet\Landings\Corporate\Defaults;
use CandyBuffet\Landings\Corporate\Icons;
use CandyBuffet\Landings\Corporate\View as L;
use CandyBuffet\Landings\Corporate\Text as T;

/** @var array $s */
$opts  = static function ( $rows ): array {
	$out = [];
	foreach ( (array) $rows as $r ) {
		if ( ! empty( $r['label'] ) ) {
			$out[] = (string) $r['label'];
		}
	}

	return $out;
};
$radio = static function ( string $name, array $options, string $class = '', bool $big = false ) use ( $s ): string {
	$html = '<div class="cbl-opts ' . esc_attr( $class ) . '"' . T::t( $s, 'option' ) . '>';
	foreach ( $options as $o ) {
		$html .= '<label class="cbl-opt' . ( $big ? ' cbl-opt--big' : '' ) . '"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $o ) . '"><span>'
			. ( $big ? '<i class="cbl-opt__dot" aria-hidden="true"></i>' : '' ) . esc_html( $o ) . '</span></label>';
	}

	return $html . '</div>';
};
$steps = [
	1 => [ $s['step1_label'], $s['step1_q'] ],
	2 => [ $s['step2_label'], $s['step2_q'] ],
	3 => [ $s['step3_label'], $s['step3_q'] ],
	4 => [ $s['step4_label'], $s['step4_q'] ],
];
$field = static function ( string $name, string $label, string $type = 'text', array $extra = [] ): string {
	$attrs = '';
	foreach ( $extra as $k => $v ) {
		$attrs .= ' ' . $k . '="' . esc_attr( $v ) . '"';
	}

	return '<label data-lnd-field class="cbl-field"><input class="cbl-field__input" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" placeholder=" " required' . $attrs . '>'
		. '<span class="cbl-field__label">' . esc_html( $label ) . ' <i>*</i></span><span class="cbl-field__hint" data-hint-for="' . esc_attr( $name ) . '"></span></label>';
};
?>
<section class="cbl-sec cbl-sec--lav cbl-quiz" id="quiz">
	<div class="cbl-wrap">
		<div class="cbl-quiz__head">
			<div><?= L::head_html( $s ) ?></div>
			<?php if ( ! empty( $s['text'] ) ) : ?>
				<div class="cbl-text cbl-quiz__lead"<?= T::t( $s, 'text' ) ?>><?= T::block( $s['text'] ) ?></div>
			<?php endif; ?>
		</div>
		<form class="cbl-quiz__card" data-lnd-form="quiz"<?= \CandyBuffet\Landings\Corporate\CorporateLanding::instance()->required_attr( 'quiz' ) ?> data-cbl-quiz novalidate enctype="multipart/form-data">
			<input type="hidden" name="case_id" value="">
			<input type="hidden" name="card_reason" value="">
			<div class="cbl-hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>

			<?php foreach ( $steps as $n => [ $label, $question ] ) : ?>
				<fieldset class="cbl-quiz__step" data-step="<?= $n ?>" aria-labelledby="cbl-quiz-q<?= $n ?>"<?= $n > 1 ? ' hidden' : '' ?>>
					<div class="cbl-quiz__top">
						<span>Крок <?= $n ?> з 4</span>
						<span><?= esc_html( $label ) ?></span>
					</div>
					<div class="cbl-quiz__progress" aria-hidden="true"><span style="width: <?= $n * 25 ?>%"></span></div>
					<div class="cbl-quiz__q" id="cbl-quiz-q<?= $n ?>"<?= T::t( $s, 'question' ) ?>><?= T::inline( $question ) ?></div>

					<?php if ( $n === 1 ) : ?>
						<?= $radio( 'reason', $opts( $s['reasons'] ) ?: Defaults::REASONS, 'cbl-opts--grid', true ) ?>
						<span class="cbl-field__hint" data-hint-for="reason"></span>
					<?php elseif ( $n === 2 ) : ?>
						<div class="cbl-quiz__label"><?= esc_html( $s['qty_label'] ) ?></div>
						<?= $radio( 'qty', $opts( $s['qty'] ) ?: Defaults::QTY ) ?>
						<span class="cbl-field__hint" data-hint-for="qty"></span>
						<div class="cbl-quiz__label"><?= esc_html( $s['budget_label'] ) ?></div>
						<?= $radio( 'budget', $opts( $s['budget'] ) ?: Defaults::BUDGET ) ?>
						<span class="cbl-field__hint" data-hint-for="budget"></span>
					<?php elseif ( $n === 3 ) : ?>
						<label data-lnd-field class="cbl-field cbl-field--date">
							<input class="cbl-field__input" type="date" name="date" placeholder=" " data-lnd-value min="<?= esc_attr( wp_date( 'Y-m-d' ) ) ?>">
							<span class="cbl-field__label"><?= esc_html( $s['date_label'] ) ?></span>
							<?= Icons::svg( 'chev-down', 'cbl-field__chev', 20 ) ?>
						</label>
						<div class="cbl-quiz__label"><?= esc_html( $s['branding_label'] ) ?></div>
						<?= $radio( 'branding', $opts( $s['branding'] ) ?: [ 'Так', 'Ні' ] ) ?>
						<div class="cbl-quiz__label"><?= esc_html( $s['delivery_label'] ) ?></div>
						<?= $radio( 'delivery', $opts( $s['delivery'] ) ?: [ 'В офіс', 'Адресно за списком' ] ) ?>
						<label class="cbl-file">
							<input type="file" name="logo" accept=".png,.jpg,.jpeg,.webp,.svg,.pdf,.ai,.eps,.zip" data-lnd-file>
							<?= Icons::svg( 'upload', '', 18 ) ?>
							<span data-lnd-file-name data-default="<?= esc_attr( $s['file_label'] ) ?>"><?= esc_html( $s['file_label'] ) ?></span>
						</label>
						<span class="cbl-field__hint" data-hint-for="logo"></span>
					<?php else : ?>
						<div class="cbl-quiz__fields">
							<?= $field( 'name', $s['name_label'], 'text', [ 'autocomplete' => 'name', 'maxlength' => 120 ] ) ?>
							<?= $field( 'company', $s['company_label'], 'text', [ 'autocomplete' => 'organization', 'maxlength' => 160 ] ) ?>
							<?= $field( 'phone', $s['phone_label'], 'tel', [ 'autocomplete' => 'tel', 'inputmode' => 'tel', 'data-lnd-phone' => '' ] ) ?>
						</div>
						<div class="cbl-quiz__label"><?= esc_html( $s['messenger_label'] ) ?> <i class="cbl-req">*</i></div>
						<?= $radio( 'messenger', Defaults::MESSENGERS ) ?>
						<span class="cbl-field__hint" data-hint-for="messenger"></span>
					<?php endif; ?>

					<div class="cbl-quiz__nav">
						<button type="button" class="cbl-quiz__back" data-cbl-back<?= $n === 1 ? ' disabled' : '' ?>><?= Icons::svg( 'arrow-left', '', 16 ) ?><span><?= esc_html( $s['btn_back'] ) ?></span></button>
						<?php if ( $n < 4 ) : ?>
							<?= L::btn( $s['btn_next'], [ 'data-cbl-next' => '' ] ) ?>
						<?php else : ?>
							<?= L::btn( $s['btn_submit'], [ 'type' => 'submit', 'data-lnd-submit' => '' ] ) ?>
						<?php endif; ?>
					</div>
					<?php if ( $n === 4 ) : ?>
						<p class="cbl-form__error" data-lnd-error hidden></p>
					<?php endif; ?>
				</fieldset>
			<?php endforeach; ?>
		</form>
	</div>
</section>
