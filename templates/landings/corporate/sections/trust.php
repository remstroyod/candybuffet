<?php
/** 03 · Нам довіряють. Counters — count-up when visible; logos — grid. */
use CandyBuffet\Landings\Corporate\View as L;
use CandyBuffet\Landings\Corporate\Text as T;

/** @var array $s */
?>
<section class="cbl-sec cbl-trust" id="trust">
	<div class="cbl-wrap">
		<?= L::head_html( $s ) ?>
		<?php if ( ! empty( $s['counters'] ) ) : ?>
			<ul class="cbl-trust__stats">
				<?php foreach ( $s['counters'] as $c ) :
					$v   = str_replace( [ ' ', ',' ], [ '', '.' ], (string) $c['value'] );
					$dec = strpos( $v, '.' ) !== false ? strlen( substr( strrchr( $v, '.' ), 1 ) ) : 0;
					$fmt = $dec ? number_format( (float) $v, $dec, '.', ' ' ) : number_format( (float) $v, 0, '.', ' ' );
					?>
					<li class="cbl-trust__stat">
						<div class="cbl-trust__num"<?= T::t( $s, 'counter' ) ?>>
							<span data-cbl-count="<?= esc_attr( $v ) ?>" data-dec="<?= (int) $dec ?>"><?= esc_html( $fmt ) ?></span><?php if ( ! empty( $c['suffix'] ) ) : ?><span class="cbl-trust__suffix<?= trim( $c['suffix'] ) === '★' ? ' is-star' : '' ?>"><?= esc_html( $c['suffix'] ) ?></span><?php endif; ?>
						</div>
						<div class="cbl-trust__label"<?= T::t( $s, 'label' ) ?>><?= T::inline( $c['label'] ) ?></div>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<?php if ( ! empty( $s['logos'] ) ) : ?>
			<div class="cbl-trust__logos<?= count( $s['logos'] ) === 1 ? ' is-single' : '' ?>">
				<?php foreach ( $s['logos'] as $l ) : ?>
					<div class="cbl-trust__logo"><?= wp_get_attachment_image( (int) $l['image'], 'cbl-l', false, [ 'loading' => 'lazy', 'alt' => esc_attr( $l['name'] ), 'decoding' => 'async' ] ) ?></div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
