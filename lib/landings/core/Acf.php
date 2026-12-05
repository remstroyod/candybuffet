<?php
/**
 * Landings: ACF field builders (ACF Pro 5.7 compatible) + text formatting helpers for all landings.
 */

namespace CandyBuffet\Landings;

defined( 'ABSPATH' ) || exit;

final class Acf {

	/** Stable key of a field from its path (the same path → the same key → saved values stay). */
	public static function key( string $path, string $prefix = 'field_lnd_' ): string {
		return $prefix . substr( md5( $path ), 0, 13 );
	}

	/** Assigns keys recursively; fields without a name (tab / accordion) are keyed by type + label + index. */
	public static function keyed( array $fields, string $path, string $prefix = 'field_lnd_' ): array {
		foreach ( $fields as $i => &$f ) {
			$id       = $path . '/' . ( ( $f['name'] ?? '' ) !== '' ? $f['name'] : $f['type'] . ':' . ( $f['label'] ?? '' ) . ':' . $i );
			$f['key'] = self::key( $id, $prefix );
			if ( ! empty( $f['sub_fields'] ) ) {
				$f['sub_fields'] = self::keyed( $f['sub_fields'], $id, $prefix );
			}
			if ( ! empty( $f['layouts'] ) ) {
				foreach ( $f['layouts'] as $name => &$l ) {
					$l['key']        = 'layout_' . rtrim( substr( $prefix, 6 ), '_' ) . '_' . $name;
					$l['name']       = $name;
					$l['display']    = $l['display'] ?? 'block';
					$l['sub_fields'] = self::keyed( $l['sub_fields'], $id . '/' . $name, $prefix );
				}
				unset( $l );
			}
		}
		unset( $f );

		return $fields;
	}

	public static function text( string $name, string $label, string $default = '', array $o = [] ): array {
		return $o + [ 'name' => $name, 'label' => $label, 'type' => 'text', 'default_value' => $default ];
	}

	public static function area( string $name, string $label, string $default = '', int $rows = 3, array $o = [] ): array {
		return $o + [
			'name'          => $name,
			'label'         => $label,
			'type'          => 'textarea',
			'rows'          => $rows,
			'new_lines'     => '',
			'default_value' => $default,
			'instructions'  => $o['instructions'] ?? Text::HELP,
		];
	}

	public static function image( string $name, string $label, array $o = [] ): array {
		return $o + [ 'name' => $name, 'label' => $label, 'type' => 'image', 'return_format' => 'id', 'preview_size' => 'thumbnail', 'library' => 'all' ];
	}

	public static function repeater( string $name, string $label, array $sub, array $o = [] ): array {
		return $o + [ 'name' => $name, 'label' => $label, 'type' => 'repeater', 'layout' => 'block', 'button_label' => 'Додати', 'sub_fields' => $sub ];
	}

	public static function tab( string $label ): array {
		return [ 'type' => 'tab', 'label' => $label, 'name' => '', 'placement' => 'top' ];
	}

	public static function on( string $name, string $label, int $default = 0, array $o = [] ): array {
		return $o + [ 'name' => $name, 'label' => $label, 'type' => 'true_false', 'ui' => 1, 'default_value' => $default ];
	}

	public static function number( string $name, string $label, $default = '', array $o = [] ): array {
		return $o + [ 'name' => $name, 'label' => $label, 'type' => 'number', 'default_value' => $default ];
	}

	public static function w( int $width ): array {
		return [ 'wrapper' => [ 'width' => $width ] ];
	}
}

/**
 * Text rules for editors (all landings):
 *   Enter — line break; empty line — new paragraph; [d] / [m] — line break on desktop / mobile only;
 *   ~ — non-breaking space; <b>, <strong>, <em>, <a href> are allowed.
 */
final class Text {

	public const HELP = 'Enter — перенос рядка; порожній рядок — новий абзац; [d] — перенос лише на desktop, [m] — лише на mobile; ~ — нерозривний пробіл.';

	private const ALLOWED = [
		'b'      => [],
		'strong' => [],
		'em'     => [],
		'i'      => [],
		'span'   => [ 'class' => true ],
		'a'      => [ 'href' => true, 'target' => true, 'rel' => true, 'class' => true ],
		'br'     => [ 'class' => true ],
	];

	/** Inline text (titles, labels, buttons): line breaks only. */
	public static function inline( $value ): string {
		$value = preg_replace( "~\n{2,}~", "\n", self::prepare( (string) $value ) );

		return self::breaks( $value );
	}

	/** Block text: empty line → new paragraph. */
	public static function block( $value ): string {
		$value = trim( self::prepare( (string) $value ) );
		if ( $value === '' ) {
			return '';
		}
		$out = '';
		foreach ( preg_split( "~\n{2,}~", $value ) as $p ) {
			$out .= '<p>' . self::breaks( trim( $p ) ) . '</p>';
		}

		return $out;
	}

	/** Plain text (attributes, JSON-LD, CRM): markers and tags removed. */
	public static function plain( $value ): string {
		$value = str_replace( [ '[d]', '[m]', '~' ], [ '', '', ' ' ], (string) $value );

		return trim( preg_replace( '~[ \t]+~', ' ', wp_strip_all_tags( $value ) ) );
	}

	private static function prepare( string $value ): string {
		$value = wp_kses( str_replace( [ "\r\n", "\r" ], "\n", $value ), self::ALLOWED );
		$parts = preg_split( '~(<[^>]*>)~', $value, -1, PREG_SPLIT_DELIM_CAPTURE );
		foreach ( $parts as $i => $part ) {
			if ( $part !== '' && $part[0] !== '<' ) {
				$parts[ $i ] = str_replace( '~', "\u{00A0}", $part ); // not inside tags (href="…/~user")
			}
		}

		return implode( '', $parts );
	}

	private static function breaks( string $value ): string {
		$value = str_replace( [ "[d]\n", "[m]\n" ], [ '[d]', '[m]' ], $value );
		$value = str_replace( [ '[d]', '[m]' ], [ '<br class="lnd-br-d">', '<br class="lnd-br-m">' ], $value );

		return nl2br( $value, false );
	}

	/**
	 * CSS variables of a «Типографіка» group: --fs-d / --fs-m / --ff.
	 *
	 * @param array|null    $t      [ 'font' => slug, 'd' => px, 'm' => px ]
	 * @param callable|null $family slug → CSS font-family (fonts are defined by each landing)
	 */
	public static function vars( $t, ?callable $family = null ): string {
		if ( ! is_array( $t ) ) {
			return '';
		}
		$css = [];
		if ( ! empty( $t['d'] ) && (float) $t['d'] > 0 ) {
			$css[] = '--fs-d:' . (float) $t['d'] . 'px';
		}
		if ( ! empty( $t['m'] ) && (float) $t['m'] > 0 ) {
			$css[] = '--fs-m:' . (float) $t['m'] . 'px';
		}
		if ( ! empty( $t['font'] ) && $family ) {
			$f = (string) $family( (string) $t['font'] );
			if ( $f !== '' ) {
				$css[] = '--ff:' . $f;
			}
		}

		return implode( ';', $css );
	}

	public static function style( $t, ?callable $family = null ): string {
		$css = self::vars( $t, $family );

		return $css ? ' style="' . esc_attr( $css ) . '"' : '';
	}
}
