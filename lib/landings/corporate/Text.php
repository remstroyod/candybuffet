<?php

namespace CandyBuffet\Landings\Corporate;

use CandyBuffet\Landings\Text as Core;

defined( 'ABSPATH' ) || exit;

final class Text {

	public static function inline( $value ): string {
		return Core::inline( $value );
	}

	public static function block( $value ): string {
		return Core::block( $value );
	}

	public static function plain( $value ): string {
		return Core::plain( $value );
	}

	/** CSS variables of a «Типографіка» group (font from this landing's list). */
	public static function vars( $t ): string {
		return Core::vars( $t, [ Fonts::class, 'family' ] );
	}

	public static function style( $t ): string {
		return Core::style( $t, [ Fonts::class, 'family' ] );
	}

	/** Typography of one element of a section: $s['typo']['title'] etc. */
	public static function t( array $s, string $element ): string {
		return self::style( $s['typo'][ $element ] ?? null );
	}
}
