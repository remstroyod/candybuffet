<?php
/**
 * 08 · Чому Candy Buffet. Video: poster + play button, the player loads on click (lazy). On mobile the video goes
 * right after the title. No video in the admin yet → placeholders/video-demo.mp4.
 */
use CandyBuffet\Landings\Corporate\Icons;
use CandyBuffet\Landings\Corporate\View as L;
use CandyBuffet\Landings\Corporate\Text as T;

/** @var array $s */
$video = '';
if ( ! empty( $s['video_file'] ) ) {
	$video = 'file:' . $s['video_file'];
} elseif ( ! empty( $s['video_url'] ) ) {
	$u = $s['video_url'];
	if ( preg_match( '~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([\w-]{11})~', $u, $m ) ) {
		$video = 'embed:https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0';
	} elseif ( preg_match( '~vimeo\.com/(\d+)~', $u, $m ) ) {
		$video = 'embed:https://player.vimeo.com/video/' . $m[1] . '?autoplay=1';
	}
}
// nothing set yet → the demo clip from the theme (placeholder like the images; replace it in the admin)
if ( $video === '' ) {
	$video = 'file:' . get_template_directory_uri() . '/assets/landings/corporate/placeholders/video-demo.mp4';
}
?>
<section class="cbl-sec cbl-why" id="why">
	<div class="cbl-wrap cbl-why__grid">
		<div class="cbl-why__head"><?= L::head_html( $s ) ?></div>
		<div class="cbl-why__media">
			<div class="cbl-video" data-cbl-video="<?= esc_attr( $video ) ?>" role="button" tabindex="0" aria-label="Дивитися відео">
				<?= L::img( $s['poster'] ?? 0, 'cbl-l', 'cbl-video__poster', false, '(max-width: 767px) 100vw, 575px' ) ?>
				<span class="cbl-video__frame" aria-hidden="true"></span>
				<span class="cbl-video__center">
					<span class="cbl-video__play"><?= Icons::svg( 'play', '', 34 ) ?></span>
					<?php if ( ! empty( $s['video_title'] ) ) : ?><span class="cbl-video__title"><?= T::inline( $s['video_title'] ) ?></span><?php endif; ?>
					<?php if ( ! empty( $s['video_caption'] ) ) : ?><span class="cbl-video__caption"><?= T::inline( $s['video_caption'] ) ?></span><?php endif; ?>
				</span>
			</div>
		</div>
		<ul class="cbl-why__list">
			<?php foreach ( (array) $s['items'] as $it ) : ?>
				<li class="cbl-why__item">
					<span class="cbl-circle"><?= Icons::svg( $it['icon'] ?: 'star' ) ?></span>
					<div>
						<div class="cbl-why__title"<?= T::t( $s, 'item_title' ) ?>><?= T::inline( $it['title'] ) ?></div>
						<div class="cbl-why__text"<?= T::t( $s, 'item_text' ) ?>><?= T::inline( $it['text'] ) ?></div>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
