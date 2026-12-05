<?php

namespace CandyBuffet\Landings;

defined( 'ABSPATH' ) || exit;

abstract class Landing {

	/** Machine id: 'corporate'. Used in URLs of assets, options post_id, lead meta. */
	abstract public function id(): string;

	/** Human title: «Корпоративні подарунки» (admin menu, leads list). */
	abstract public function title(): string;

	abstract public function forms(): array;

	/** Slug of the page created by «Сервіс → Створити сторінку». */
	public function slug(): string {
		return $this->id();
	}

	/** Page template (path relative to the theme): 'templates/landings/corporate/landing.php'. */
	abstract public function template(): string;

	/** Template of the «Дякуємо» page: 'templates/landings/corporate/thanks.php'. */
	public function thanks_template(): string {
		return 'templates/landings/' . $this->id() . '/thanks.php';
	}

	/** Sage wrapper of the landing pages (own header/footer): 'templates/landings/{id}/base.php'. */
	public function base_template( bool $thanks ): string {
		return 'templates/landings/' . $this->id() . '/' . ( $thanks ? 'base-thanks.php' : 'base.php' );
	}

	/** Extra lead fields of this landing: key => label (CRM comment, admin, custom fields mapping). */
	public function fields(): array {
		return [];
	}

	/** Default values of the landing settings (options page), name => value. */
	public function defaults(): array {
		return [];
	}

	/** ACF fields of the landing settings page (tabs); the core appends KeyCRM / notifications tabs. */
	public function settings_fields(): array {
		return [];
	}

	/** Hook point: ACF field groups of the page, assets, filters… Called once on load. */
	public function boot(): void {
	}

	/** Front assets on the landing and its «Дякуємо» page (core JS is enqueued by the Registry). */
	public function assets( bool $thanks ): void {
	}

	/** Extra config for the front (merged into window.lndConfig). */
	public function js_config( bool $thanks ): array {
		return [];
	}

	/** Old page template paths of this landing (migrated to template() automatically). */
	public function legacy_templates(): array {
		return [];
	}

	/** Content for «Сервіс → Заповнити заглушками» (null — not supported). */
	public function fill_placeholders( int $page_id ): bool {
		return false;
	}

	/* ---------------- settings ---------------- */

	/** ACF options post_id of the landing settings. */
	public function options_id(): string {
		return 'lnd_' . $this->id();
	}

	/** Admin slug of the settings page. */
	public function settings_slug(): string {
		return 'lnd-' . $this->id();
	}

	private array $cache = [];

	/** Raw setting (never saved → defaults()). */
	public function setting( string $name, $fallback = null ) {
		if ( array_key_exists( $name, $this->cache ) ) {
			return $this->cache[ $name ];
		}
		$v = function_exists( 'get_field' ) ? get_field( $name, $this->options_id(), false ) : null;
		if ( $v === null ) {
			$v = $this->defaults()[ $name ] ?? Core::defaults()[ $name ] ?? $fallback;
		}

		return $this->cache[ $name ] = $v;
	}

	public function text( string $name ): string {
		return (string) $this->setting( $name, '' );
	}

	public function on( string $name ): bool {
		return (bool) $this->setting( $name, 0 );
	}

	/** Formatted value (repeaters, groups). */
	public function field( string $name ) {
		return function_exists( 'get_field' ) ? get_field( $name, $this->options_id() ) : null;
	}

	/** Message of the forms (required / phone / messenger / choose / error / rate). */
	public function message( string $key ): string {
		$v = $this->text( 'msg_' . $key );

		return $v !== '' ? $v : (string) ( Core::defaults()[ 'msg_' . $key ] ?? '' );
	}

	/* ---------------- pages ---------------- */

	private ?int $page = null;

	/** Landing page id (page with template()). */
	public function page_id(): int {
		if ( $this->page !== null ) {
			return $this->page;
		}
		$ids = get_posts( [
			'post_type'      => 'page',
			'post_status'    => [ 'publish', 'draft', 'private', 'pending', 'future' ],
			'meta_key'       => '_wp_page_template',
			'meta_value'     => $this->template(),
			'fields'         => 'ids',
			'posts_per_page' => 1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
		] );

		return $this->page = (int) ( $ids[0] ?? 0 );
	}

	/** Forget cached lookups (after a template migration / page creation). */
	public function reset(): void {
		$this->page  = null;
		$this->cache = [];
	}

	/** Is the current request the landing page? */
	public function is_page(): bool {
		return is_page() && get_page_template_slug( get_queried_object_id() ) === $this->template();
	}

	public function is_thanks(): bool {
		return Thanks::current() === $this->id();
	}

	public function thanks_url(): string {
		return Thanks::url( $this );
	}

	/** Data of a lead field for CRM / admin: labels of core + landing fields. */
	public function labels(): array {
		return Forms::FIELDS + $this->fields() + Forms::TECH;
	}
}
