<?php
/**
 * Corporate landing: rendering helpers for the templates (sections, header menu, images, buttons, FAQPage JSON-LD).
 */

namespace CandyBuffet\Landings\Corporate;

defined( 'ABSPATH' ) || exit;

final class View {

	/** Sections of the current page (enabled only) — cached. */
	private static ?array $sections = null;

	/** Enabled sections of the landing page. */
	public static function sections( int $page_id = 0 ): array {
		if ( self::$sections !== null && ! $page_id ) {
			return self::$sections;
		}
		$id   = $page_id ?: (int) get_queried_object_id();
		$rows = function_exists( 'get_field' ) ? get_field( 'sections', $id ) : null;
		$out  = [];
		foreach ( is_array( $rows ) ? $rows : [] as $i => $row ) {
			if ( empty( $row['show'] ) ) {
				continue;
			}
			$row['_i'] = $i;
			$out[]     = self::only_visible( $row );
		}
		if ( ! $page_id ) {
			self::$sections = $out;
		}

		return $out;
	}

	/**
	 * Rows of the repeaters (cards, cases, questions…) switched off by «Показувати» are dropped — everywhere at once:
	 * the section, counts («Більше кейсів», slider arrows) and the FAQ schema. Rows without the switch are shown.
	 */
	private static function only_visible( array $row ): array {
		foreach ( $row as $k => $v ) {
			if ( ! is_array( $v ) || ! $v || ! isset( $v[0] ) || ! is_array( $v[0] ) ) {
				continue;
			}
			$row[ $k ] = array_values( array_filter( $v, static function ( $r ) {
				return ! is_array( $r ) || ! array_key_exists( 'visible', $r ) || $r['visible'] === null || (bool) $r['visible'];
			} ) );
		}

		return $row;
	}

	public static function has( string $layout ): bool {
		foreach ( self::sections() as $s ) {
			if ( $s['acf_fc_layout'] === $layout ) {
				return true;
			}
		}

		return false;
	}

	public static function find( string $layout, int $page_id = 0 ): ?array {
		foreach ( self::sections( $page_id ) as $s ) {
			if ( $s['acf_fc_layout'] === $layout ) {
				return $s;
			}
		}

		return null;
	}

	/** Anchor id of a section (first of its type keeps the clean name). */
	public static function anchor( string $layout ): string {
		$map = [ 'occasions' => 'scenarios', 'manager' => 'contacts' ];

		return $map[ $layout ] ?? $layout;
	}

	/** «Шапка лендингу з меню-якорями»: off — the site header of all pages. Not saved yet — on. */
	public static function own_header(): bool {
		$v = function_exists( 'get_field' ) ? get_field( 'menu_on', get_queried_object_id() ) : null;

		return $v === null || (bool) $v;
	}

	/** Header anchor menu — items of disabled/removed sections are hidden. */
	public static function menu(): array {
		$rows = function_exists( 'get_field' ) ? get_field( 'menu', get_queried_object_id() ) : null;
		$rows = is_array( $rows ) && $rows ? $rows : Defaults::menu();
		$out  = [];
		foreach ( $rows as $r ) {
			if ( ! empty( $r['label'] ) && ! empty( $r['target'] ) && self::has( $r['target'] ) ) {
				$out[] = [ 'label' => $r['label'], 'href' => '#' . self::anchor( $r['target'] ) ];
			}
		}

		return $out;
	}

	public static function render(): void {
		foreach ( self::sections() as $s ) {
			$file = locate_template( 'templates/landings/corporate/sections/' . $s['acf_fc_layout'] . '.php' );
			if ( $file ) {
				( static function ( array $s, string $file ) {
					include $file;
				} )( $s, $file );
			}
		}
	}

	/** Quiz options (shared with the manager form: same ranges). */
	public static function options( string $key ): array {
		$q    = self::find( 'quiz' ) ?? [];
		$rows = $q[ $key ] ?? [];
		$out  = [];
		foreach ( is_array( $rows ) ? $rows : [] as $r ) {
			if ( ! empty( $r['label'] ) ) {
				$out[] = (string) $r['label'];
			}
		}
		if ( ! $out ) {
			$def = [ 'qty' => Defaults::QTY, 'budget' => Defaults::BUDGET, 'reasons' => Defaults::REASONS ];
			$out = $def[ $key ] ?? [];
		}

		return $out;
	}

	/** Steps «Як ми працюємо» (landing section or defaults) — also on «Дякуємо». */
	public static function steps(): array {
		$landing = CorporateLanding::instance()->page_id();
		$how     = $landing ? self::find( 'how', $landing ) : null;

		return ! empty( $how['steps'] ) ? $how['steps'] : Defaults::steps();
	}

	/* ---------------- SEO ---------------- */

	public static function faq_schema(): void {
		if ( ! CorporateLanding::instance()->is_page() ) {
			return;
		}
		$faq = self::find( 'faq' );
		if ( ! $faq || empty( $faq['items'] ) ) {
			return;
		}
		$items = [];
		foreach ( $faq['items'] as $it ) {
			if ( empty( $it['q'] ) || empty( $it['a'] ) ) {
				continue;
			}
			$items[] = [
				'@type'          => 'Question',
				'name'           => Text::plain( $it['q'] ),
				'acceptedAnswer' => [ '@type' => 'Answer', 'text' => Text::plain( $it['a'] ) ],
			];
		}
		if ( $items ) {
			echo '<script type="application/ld+json">' . wp_json_encode( [ '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $items ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
		}
	}

	/* ---------------- render helpers ---------------- */

	/** Eyebrow + title (same in every section). */
	public static function head_html( array $s, string $tag = 'h2', string $class = '' ): string {
		$out = '';
		if ( ! empty( $s['eyebrow'] ) ) {
			$out .= '<div class="cbl-eyebrow"' . Text::t( $s, 'eyebrow' ) . '>' . Text::inline( $s['eyebrow'] ) . '</div>';
		}
		if ( ! empty( $s['title'] ) ) {
			$out .= '<' . $tag . ' class="cbl-title' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '"' . Text::t( $s, 'title' ) . '>' . Text::inline( $s['title'] ) . '</' . $tag . '>';
		}

		return $out;
	}

	/** <img> with srcset; $eager for the first screen (no lazy-load, fetchpriority=high). */
	public static function img( $id, string $size, string $class = '', bool $eager = false, string $sizes = '' ): string {
		$id = (int) $id;
		if ( ! $id ) {
			return '';
		}
		$attr = [ 'class' => $class, 'decoding' => 'async' ];
		if ( $eager ) {
			$attr['loading']       = 'eager';
			$attr['fetchpriority'] = 'high';
		} else {
			$attr['loading'] = 'lazy';
		}
		if ( $sizes ) {
			$attr['sizes'] = $sizes;
		}

		return wp_get_attachment_image( $id, $size, false, $attr );
	}

	public static function btn( string $text, array $attr = [], string $variant = 'main', string $icon = '' ): string {
		$tag  = isset( $attr['href'] ) ? 'a' : 'button';
		$html = '';
		foreach ( $attr + ( $tag === 'button' ? [ 'type' => 'button' ] : [] ) as $k => $v ) {
			$html .= ' ' . $k . '="' . esc_attr( (string) $v ) . '"';
		}

		return '<' . $tag . ' class="cbl-btn cbl-btn--' . esc_attr( $variant ) . '"' . $html . '>'
			. ( $icon ? Icons::svg( $icon, 'cbl-btn__ico', 18 ) : '' )
			. '<span>' . Text::inline( $text ) . '</span></' . $tag . '>';
	}
}
