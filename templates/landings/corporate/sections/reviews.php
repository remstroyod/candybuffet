<?php
/** 09 · Відгуки. Rating plaque → Google profile. Mobile — slider. «Більше відгуків»: link, else the rest on the page, else Google. */
use CandyBuffet\Landings\Corporate\Icons;
use CandyBuffet\Landings\Corporate\View as L;
use CandyBuffet\Landings\Corporate\Settings;
use CandyBuffet\Landings\Corporate\Text as T;

/** @var array $s */
$items  = array_values( (array) $s['items'] );
$google = Settings::text( 'google_url' );
$more   = $s['more_url'] ?: ( count( $items ) > 3 ? '' : $google );
?>
<section class="cbl-sec cbl-sec--lav cbl-reviews" id="reviews">
	<div class="cbl-wrap">
		<div class="cbl-headrow">
			<div><?= L::head_html( $s ) ?></div>
			<?php if ( ! empty( $s['rating'] ) ) : ?>
				<a class="cbl-rating" href="<?= esc_url( $google ) ?>" target="_blank" rel="noopener">
					<span class="cbl-rating__num"><?= esc_html( $s['rating'] ) ?></span>
					<span class="cbl-rating__side">
						<span class="cbl-rating__stars" aria-hidden="true">★★★★★</span>
						<span class="cbl-rating__text"><?= T::inline( $s['rating_text'] ) ?></span>
					</span>
				</a>
			<?php endif; ?>
		</div>
		<div class="cbl-slider" data-cbl-slider>
			<div class="cbl-slider__track cbl-reviews__track" data-cbl-track>
				<?php foreach ( $items as $r ) : ?>
					<figure class="cbl-review">
						<?= Icons::svg( 'quote', 'cbl-review__q', 34 ) ?>
						<blockquote class="cbl-review__text"<?= T::t( $s, 'review' ) ?>><?= T::block( $r['text'] ) ?></blockquote>
						<figcaption class="cbl-review__author">
							<span class="cbl-review__photo"><?= ! empty( $r['photo'] ) ? L::img( $r['photo'], 'thumbnail' ) : '' ?></span>
							<span class="cbl-review__who">
								<b><?= T::inline( $r['name'] ) ?></b>
								<span><?= T::inline( $r['position'] ) ?></span>
							</span>
							<?php if ( ! empty( $r['tag'] ) ) : ?><span class="cbl-review__tag"><?= esc_html( $r['tag'] ) ?></span><?php endif; ?>
						</figcaption>
					</figure>
				<?php endforeach; ?>
			</div>
			<?php if ( count( $items ) > 1 ) : ?>
				<div class="cbl-dots" data-cbl-dots aria-hidden="true"></div>
			<?php endif; ?>
		</div>
		<?php if ( ! empty( $s['btn_more'] ) ) : ?>
			<div class="cbl-center">
				<?php if ( $more ) : ?>
					<?= L::btn( $s['btn_more'], [ 'href' => $more, 'target' => '_blank', 'rel' => 'noopener' ], 'ghost' ) ?>
				<?php else : ?>
					<?= L::btn( $s['btn_more'], [ 'data-cbl-expand' => 'reviews' ], 'ghost' ) ?>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
