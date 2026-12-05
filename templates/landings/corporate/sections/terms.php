<?php
/** 11 · Умови співпраці. */
use CandyBuffet\Landings\Corporate\Contacts;
use CandyBuffet\Landings\Corporate\Icons;
use CandyBuffet\Landings\Corporate\View as L;
use CandyBuffet\Landings\Corporate\Text as T;

/** @var array $s */
?>
<section class="cbl-sec cbl-terms" id="terms">
	<div class="cbl-wrap">
		<?= L::head_html( $s ) ?>
		<div class="cbl-terms__grid">
			<?php foreach ( (array) $s['columns'] as $col ) : ?>
				<div class="cbl-terms__col">
					<span class="cbl-circle"><?= Icons::svg( $col['icon'] ?: 'doc' ) ?></span>
					<h3 class="cbl-terms__title"<?= T::t( $s, 'col_title' ) ?>><?= T::inline( $col['title'] ) ?></h3>
					<ul class="cbl-dashlist"<?= T::t( $s, 'col_text' ) ?>>
						<?php foreach ( (array) $col['items'] as $it ) :
							$url = Contacts::placeholders( (string) ( $it['url'] ?? '' ) );
							?>
							<li>
								<?php if ( $url ) : ?>
									<a href="<?= esc_url( $url ) ?>" target="_blank" rel="noopener"><?= T::inline( $it['text'] ) ?></a><?= Icons::svg( 'external', 'cbl-ext', 12 ) ?>
								<?php else : ?>
									<?= T::inline( $it['text'] ) ?>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
					<?php if ( ! empty( $col['badge'] ) ) : ?>
						<div class="cbl-terms__badge"><?= T::inline( $col['badge'] ) ?></div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
