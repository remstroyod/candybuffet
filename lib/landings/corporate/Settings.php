<?php
/**
 * Corporate landing: settings, contacts (deep links), fonts.
 */

namespace CandyBuffet\Landings\Corporate;

defined( 'ABSPATH' ) || exit;

/** Settings of the corporate landing (its settings page; post_id lnd_corporate). */
final class Settings {

	public static function landing(): CorporateLanding {
		return CorporateLanding::instance();
	}

	public static function get( string $name, $fallback = null ) {
		return self::landing()->setting( $name, $fallback );
	}

	/** Formatted value (repeaters, groups). */
	public static function field( string $name ) {
		return self::landing()->field( $name );
	}

	public static function text( string $name ): string {
		return self::landing()->text( $name );
	}

	public static function on( string $name ): bool {
		return self::landing()->on( $name );
	}

	/** Image id: saved one, or the placeholder from assets/landings/corporate/placeholders. */
	public static function image( string $name ): int {
		$v = self::get( $name, '' );
		// saved empty (the settings page was saved before a photo was chosen) → the placeholder from Defaults
		if ( $v === '' || $v === null || $v === false || ( is_numeric( $v ) && ! get_post( (int) $v ) ) ) {
			$v = Defaults::settings()[ $name ] ?? '';
		}
		if ( is_numeric( $v ) && (int) $v > 0 ) {
			return (int) $v;
		}
		if ( is_string( $v ) && strpos( $v, 'img:' ) === 0 ) {
			return Placeholders::image_id( substr( $v, 4 ) );
		}

		return 0;
	}
}

final class Contacts {

	public static function digits( string $phone ): string {
		return preg_replace( '~\D+~', '', $phone );
	}

	/** Links for every contact: href + analytics attributes (click_phone / click_email / click_messenger). */
	public static function link( string $type ): array {
		switch ( $type ) {
			case 'phone':
				$e = Settings::text( 'phone_e164' ) ?: '+' . self::digits( Settings::text( 'phone' ) );

				return [ 'href' => 'tel:' . $e, 'event' => 'phone', 'label' => Settings::text( 'phone' ) ];
			case 'email':
				$subject = Settings::text( 'email_subject' );

				return [ 'href' => 'mailto:' . Settings::text( 'email' ) . ( $subject ? '?subject=' . rawurlencode( $subject ) : '' ), 'event' => 'email', 'label' => Settings::text( 'email' ) ];
			case 'telegram':
				$v = trim( Settings::text( 'telegram' ) );
				if ( preg_match( '~^(?:https?://)?t\.me/([\w\d_]+)~i', $v, $m ) ) {
					$v = $m[1];
				}
				$href = preg_match( '~^(tg|https?):~i', $v ) ? $v : 'tg://resolve?domain=' . ltrim( $v, '@' );

				return [ 'href' => $href, 'event' => 'messenger', 'messenger' => 'telegram', 'label' => 'Telegram' ];
			case 'viber':
				return [ 'href' => 'viber://chat?number=%2B' . self::digits( Settings::text( 'viber' ) ), 'event' => 'messenger', 'messenger' => 'viber', 'label' => 'Viber' ];
			case 'whatsapp':
				return [ 'href' => 'https://wa.me/' . self::digits( Settings::text( 'whatsapp' ) ), 'event' => 'messenger', 'messenger' => 'whatsapp', 'label' => 'WhatsApp' ];
			case 'instagram':
				return [ 'href' => Settings::text( 'instagram' ), 'event' => 'messenger', 'messenger' => 'instagram', 'label' => 'Instagram' ];
			case 'direct':
				return [ 'href' => Settings::text( 'instagram_dm' ) ?: Settings::text( 'instagram' ), 'event' => 'messenger', 'messenger' => 'instagram', 'label' => 'Instagram Direct' ];
			case 'maps':
				return [ 'href' => Settings::text( 'maps_url' ), 'event' => '', 'label' => Settings::text( 'address' ) ];
		}

		return [ 'href' => '#', 'event' => '', 'label' => '' ];
	}

	/** <a> attributes string. */
	public static function attrs( string $type ): string {
		$l   = self::link( $type );
		$out = ' href="' . esc_url( $l['href'], [ 'http', 'https', 'tel', 'mailto', 'tg', 'viber' ] ) . '"';
		if ( $l['event'] ) {
			$out .= ' data-lnd-click="' . esc_attr( $l['event'] ) . '"';
		}
		if ( ! empty( $l['messenger'] ) ) {
			$out .= ' data-messenger="' . esc_attr( $l['messenger'] ) . '"';
		}
		if ( preg_match( '~^https?://~', $l['href'] ) ) {
			$out .= ' target="_blank" rel="noopener"';
		}

		return $out;
	}

	/** Replaces {maps}, {privacy} etc. in editor-entered URLs/texts. */
	public static function placeholders( string $value ): string {
		return strtr( $value, [
			'{maps}'    => Settings::text( 'maps_url' ),
			'{privacy}' => Settings::text( 'privacy_url' ),
			'{phone}'   => Settings::text( 'phone' ),
			'{email}'   => Settings::text( 'email' ),
		] );
	}
}

final class Fonts {

	public const BUILTIN = [
		'oswald'     => [ 'Oswald', 'sans-serif' ],
		'montserrat' => [ 'Montserrat', 'sans-serif' ],
	];

	public static function custom(): array {
		$rows = Settings::field( 'fonts' );
		$out  = [];
		foreach ( is_array( $rows ) ? $rows : [] as $r ) {
			$name = trim( (string) ( $r['name'] ?? '' ) );
			if ( $name === '' ) {
				continue;
			}
			$out[ sanitize_title( $name ) ] = [
				'name'     => $name,
				'fallback' => (string) ( $r['fallback'] ?? 'sans-serif' ),
				'css_url'  => (string) ( $r['css_url'] ?? '' ),
				'file'     => (string) ( $r['file'] ?? '' ),
			];
		}

		return $out;
	}

	public static function choices(): array {
		$c = [];
		foreach ( self::BUILTIN as $slug => [ $name ] ) {
			$c[ $slug ] = $name;
		}
		foreach ( self::custom() as $slug => $f ) {
			$c[ $slug ] = $f['name'];
		}

		return $c;
	}

	public static function family( string $slug ): string {
		if ( isset( self::BUILTIN[ $slug ] ) ) {
			return "'" . self::BUILTIN[ $slug ][0] . "'," . self::BUILTIN[ $slug ][1];
		}
		$c = self::custom();
		if ( isset( $c[ $slug ] ) ) {
			return "'" . str_replace( "'", '', $c[ $slug ]['name'] ) . "'," . $c[ $slug ]['fallback'];
		}

		return '';
	}

	/** Only the weights the landing uses, font-display: swap. */
	public static function enqueue(): void {
		wp_enqueue_style( 'cbl-fonts', 'https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,500;0,600;1,400&family=Oswald:wght@400;500&display=swap', [], null );
		$inline = '';
		foreach ( self::custom() as $slug => $f ) {
			if ( $f['css_url'] && preg_match( '~^https://~', $f['css_url'] ) ) {
				wp_enqueue_style( 'cbl-font-' . $slug, $f['css_url'], [], null );
			} elseif ( $f['file'] ) {
				$inline .= sprintf( "@font-face{font-family:'%s';src:url('%s') format('%s');font-display:swap}", esc_attr( $f['name'] ), esc_url( $f['file'] ), substr( $f['file'], -5 ) === 'woff2' ? 'woff2' : 'woff' );
			}
		}
		if ( $inline ) {
			wp_register_style( 'cbl-fonts-custom', false, [], null );
			wp_enqueue_style( 'cbl-fonts-custom' );
			wp_add_inline_style( 'cbl-fonts-custom', $inline );
		}
	}

	public static function preconnect(): void {
		echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
	}
}
