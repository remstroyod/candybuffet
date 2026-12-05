<?php
/**
 * Corporate landing: inline line icons (24×24, stroke = currentColor).
 */

namespace CandyBuffet\Landings\Corporate;

defined( 'ABSPATH' ) || exit;

final class Icons {

	private const PATHS = [
		'wallet'      => '<path d="M4 7.5h14.5a1.5 1.5 0 0 1 1.5 1.5v9a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 18V7.5Z"/><path d="M4 7.5 15.5 4.6a1 1 0 0 1 1.2 1V7.5"/><path d="M15.5 12h4.5v3h-4.5a1.5 1.5 0 0 1 0-3Z"/>',
		'clock'       => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
		'stamp'       => '<path d="M9.5 11.5V9a2.5 2.5 0 1 1 5 0v2.5"/><path d="M8 11.5h8l1.5 4.5h-11L8 11.5Z"/><path d="M5.5 19.5h13"/>',
		'pen'         => '<path d="m14.5 5.5 4 4L9 19H5v-4l9.5-9.5Z"/><path d="m12.5 7.5 4 4"/>',
		'gift'        => '<rect x="4" y="9" width="16" height="4" rx=".5"/><path d="M5.5 13v6.5h13V13M12 9v10.5"/><path d="M12 9c-1.5-3.5-5-4-5-1.5C7 9 12 9 12 9Zm0 0c1.5-3.5 5-4 5-1.5C17 9 12 9 12 9Z"/>',
		'truck'       => '<path d="M3.5 7h10v9h-10zM13.5 10h3.5l3 3v3h-6.5"/><circle cx="7" cy="17" r="1.6"/><circle cx="16.5" cy="17" r="1.6"/>',
		'factory'     => '<path d="M3.5 19.5V10l5 3v-3l5 3v-3l5 3V5h2v14.5h-17Z"/><path d="M7 16.5h2M11 16.5h2M15 16.5h2"/>',
		'candy'       => '<ellipse cx="12" cy="12" rx="4" ry="3.2"/><path d="M8 12 4 9v6l4-3Zm8 0 4-3v6l-4-3Z"/>',
		'star'        => '<path d="m12 4.5 2.3 4.7 5.2.8-3.8 3.6.9 5.1L12 16.3l-4.6 2.4.9-5.1-3.8-3.6 5.2-.8L12 4.5Z"/>',
		'doc'         => '<path d="M7 3.5h7l4 4v13H7z"/><path d="M14 3.5v4h4M9.5 12h6M9.5 15h6M9.5 18h4"/>',
		'shield'      => '<path d="M12 3.5 5.5 6v5.5c0 4 2.8 7.2 6.5 9 3.7-1.8 6.5-5 6.5-9V6L12 3.5Z"/><path d="m9 12 2.2 2.2L15.5 10"/>',
		'heart'       => '<path d="M12 19.5s-7-4.3-7-9.3A3.7 3.7 0 0 1 12 8.3a3.7 3.7 0 0 1 7 1.9c0 5-7 9.3-7 9.3Z"/>',
		'check'       => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
		'chat'        => '<path d="M4.5 5.5h15v10h-9l-4 3.5v-3.5h-2z"/><path d="M8 9h8M8 12h5"/>',
		'telegram'    => '<path d="M20.5 4.5 3.5 11l5.5 2 2 6 3-4 5 3.5 1.5-14Z"/><path d="m9 13 8.5-6-6.5 8"/>',
		'viber'       => '<path d="M12 3.5c-4.7 0-7.5 1.6-7.5 7 0 3.3 1 5.3 3 6.3v3.7l3-2.7c.5 0 1 .1 1.5.1 4.7 0 7.5-1.6 7.5-7.4 0-5.4-2.8-7-7.5-7Z"/><path d="M9.3 8c.3-.3.8-.3 1 0l.8 1.2c.2.3.1.7-.2.9l-.4.3c.4 1 1.2 1.8 2.2 2.2l.3-.4c.2-.3.6-.4.9-.2l1.2.8c.3.2.3.7 0 1l-.6.6c-.4.4-1 .5-1.5.3-2.1-.8-3.8-2.5-4.6-4.6-.2-.5-.1-1.1.3-1.5L9.3 8Z"/>',
		'whatsapp'    => '<path d="M5 19.5 6 16a8 8 0 1 1 2.9 2.7L5 19.5Z"/><path d="M9.3 8.3c.3-.3.7-.3.9 0l.8 1.2c.2.3.1.6-.1.8l-.4.4c.5 1.1 1.3 1.9 2.4 2.4l.4-.4c.2-.2.5-.3.8-.1l1.2.8c.3.2.3.6 0 .9l-.5.5c-.4.4-1 .5-1.5.3-2-.8-3.6-2.4-4.4-4.4-.2-.5-.1-1.1.3-1.5l.1-.9Z"/>',
		'phone'       => '<path d="M6.5 4h3l1.5 4-2 1.3a9.5 9.5 0 0 0 5.7 5.7l1.3-2 4 1.5v3a1.5 1.5 0 0 1-1.6 1.5C10.8 18.5 5.5 13.2 5 5.6A1.5 1.5 0 0 1 6.5 4Z"/>',
		'mail'        => '<rect x="3.5" y="6" width="17" height="12" rx="1"/><path d="m4 7 8 6 8-6"/>',
		'instagram'   => '<rect x="4" y="4" width="16" height="16" rx="4.5"/><circle cx="12" cy="12" r="3.8"/><circle cx="16.8" cy="7.2" r=".6" fill="currentColor"/>',
		'play'        => '<path d="M8 5.5v13l10.5-6.5L8 5.5Z" fill="currentColor" stroke="none"/>',
		'download'    => '<path d="M12 4v11m-4.5-4.5L12 15l4.5-4.5M5 19.5h14"/>',
		'upload'      => '<path d="M12 16V5m-4.5 4.5L12 5l4.5 4.5M5 19.5h14"/>',
		'arrow-left'  => '<path d="m14.5 6-6 6 6 6"/>',
		'arrow-right' => '<path d="m9.5 6 6 6-6 6"/>',
		'chev-down'   => '<path d="m6 9.5 6 6 6-6"/>',
		'plus'        => '<path d="M12 6v12M6 12h12"/>',
		'minus'       => '<path d="M6 12h12"/>',
		'close'       => '<path d="m6.5 6.5 11 11m0-11-11 11"/>',
		'map-pin'     => '<path d="M12 20.5s6-5.4 6-10.5a6 6 0 1 0-12 0c0 5.1 6 10.5 6 10.5Z"/><circle cx="12" cy="10" r="2.2"/>',
		'external'    => '<path d="M9 6.5h-3v11h11v-3M13 5h6v6M19 5l-8 8"/>',
		'quote'       => '<path d="M5 17v-4.5C5 9 6.7 7 9.5 6.5V9C8 9.5 7.5 10.5 7.5 12H10v5H5Zm8.5 0v-4.5c0-3.5 1.7-5.5 4.5-6V9c-1.5.5-2 1.5-2 3h2.5v5h-5Z" fill="currentColor" stroke="none"/>',
	];

	public static function svg( string $name, string $class = '', int $size = 24 ): string {
		$path = self::PATHS[ $name ] ?? self::PATHS['gift'];

		return sprintf(
			'<svg class="cbl-ico%s" width="%d" height="%d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%s</svg>',
			$class ? ' ' . esc_attr( $class ) : '',
			$size,
			$size,
			$path
		);
	}
}
