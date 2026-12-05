<?php
/**
 * Landings: «Дякуємо» — a virtual page for every landing, no post in the database.
 *
 * URL: /{landing page path}/thank-you/{token}/ (e.g. /corporate-gifts/thank-you/3f9c…/). Rules are built from the
 * slugs of the landing pages and re-flushed automatically when a landing page is saved (slug may have changed).
 * Template: Landing::thanks_template(), wrapper Landing::base_template( true ). noindex, no-cache.
 *
 * Access: a one-off token is issued for every accepted lead (Forms::submit → Thanks::issue) and lives
 * «Загальні налаштування → Сторінка «Дякуємо»» minutes (5 by default; refresh works while it lives).
 * Without a valid token everybody is sent to the landing (302). Editors (edit_pages) can preview it with ?preview=1.
 */

namespace CandyBuffet\Landings;

defined( 'ABSPATH' ) || exit;

final class Thanks {

	public const QUERY_VAR = 'lnd_thanks';
	public const TOKEN_VAR = 'lnd_ty';
	public const SLUG      = 'thank-you';
	private const OPTION   = 'lnd_thanks_paths_v3';
	private const PREFIX   = 'lnd_ty_';
	private const TOKEN_RE = '[a-f0-9]{32}';

	public static function init(): void {
		add_action( 'init', [ __CLASS__, 'rewrite' ], 20 );
		add_filter( 'query_vars', static function ( array $v ): array {
			$v[] = self::QUERY_VAR;
			$v[] = self::TOKEN_VAR;

			return $v;
		} );
		add_action( 'pre_get_posts', [ __CLASS__, 'query' ] );
		add_filter( 'pre_handle_404', static fn( $skip, $q ) => $q->get( self::QUERY_VAR ) ? true : $skip, 10, 2 );
		add_action( 'template_redirect', [ __CLASS__, 'guard' ], 1 );
		add_filter( 'template_include', [ __CLASS__, 'template' ], 99 ); // before the Sage wrapper (109)
		add_filter( 'pre_get_document_title', [ __CLASS__, 'title' ], 20 );
		add_filter( 'wpseo_title', [ __CLASS__, 'title' ] );
		add_filter( 'wpseo_canonical', static fn( $c ) => self::current() ? false : $c );
		add_filter( 'wpseo_robots', static fn( $r ) => self::current() ? 'noindex, nofollow' : $r );
		add_filter( 'wp_robots', static function ( array $r ): array {
			if ( self::current() ) {
				$r = [ 'noindex' => true, 'nofollow' => true ];
			}

			return $r;
		} );
		add_filter( 'wpseo_frontend_presenters', [ __CLASS__, 'yoast_presenters' ] );
		// a landing page saved / its template changed / trashed → rebuild the paths and rules
		add_action( 'save_post_page', [ __CLASS__, 'flush' ] );
		add_action( 'trashed_post', [ __CLASS__, 'flush' ] );
		add_action( 'untrashed_post', [ __CLASS__, 'flush' ] );
		foreach ( [ 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ] as $hook ) {
			add_action( $hook, static function ( $mid, $post_id, $key ) {
				if ( $key === '_wp_page_template' ) {
					self::flush();
				}
			}, 10, 3 );
		}
	}

	public static function flush(): void {
		delete_option( self::OPTION );
		foreach ( Registry::all() as $l ) {
			$l->reset();
		}
	}

	/** id => path of every landing page ('corporate' => 'corporate-gifts'); cached in an option. */
	public static function paths(): array {
		$cached = get_option( self::OPTION, null );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$paths = [];
		foreach ( Registry::all() as $l ) {
			$id = $l->page_id();
			if ( $id ) {
				$paths[ $l->id() ] = trim( (string) get_page_uri( $id ), '/' );
			}
		}
		update_option( self::OPTION, $paths, true );
		flush_rewrite_rules( false );

		return $paths;
	}

	public static function rewrite(): void {
		foreach ( self::paths() as $id => $path ) {
			if ( $path !== '' ) {
				$base = '^' . preg_quote( $path, '' ) . '/' . self::SLUG;
				add_rewrite_rule( $base . '/(' . self::TOKEN_RE . ')/?$', 'index.php?' . self::QUERY_VAR . '=' . $id . '&' . self::TOKEN_VAR . '=$matches[1]', 'top' );
				// without a token: recognised, then redirected to the landing by guard()
				add_rewrite_rule( $base . '/?$', 'index.php?' . self::QUERY_VAR . '=' . $id, 'top' );
			}
		}
	}

	/** URL without a token leads to the landing; the token URL comes from issue(). */
	public static function url( Landing $l, string $token = '' ): string {
		$path = self::paths()[ $l->id() ] ?? $l->id();

		return home_url( user_trailingslashit( $path . '/' . self::SLUG . ( $token !== '' ? '/' . $token : '' ) ) );
	}

	/** Lifetime of a token, seconds («Загальні налаштування», minutes; filter lnd_thanks_ttl). */
	public static function ttl( Landing $l ): int {
		$min = (int) Core::get( 'thanks_ttl', 5 );

		return (int) apply_filters( 'lnd_thanks_ttl', max( 1, min( 1440, $min ?: 5 ) ) * MINUTE_IN_SECONDS, $l );
	}

	/** A new token for an accepted lead → URL of its «Дякуємо» page. */
	public static function issue( Landing $l, int $lead = 0 ): string {
		$token = bin2hex( random_bytes( 16 ) );
		set_transient( self::PREFIX . $token, [ 'l' => $l->id(), 'lead' => $lead ], self::ttl( $l ) );

		return self::url( $l, $token );
	}

	/** The token of the request belongs to this landing and has not expired. */
	public static function valid( string $landing, string $token ): bool {
		if ( ! preg_match( '~^' . self::TOKEN_RE . '$~', $token ) ) {
			return false;
		}
		$t = get_transient( self::PREFIX . $token );

		return is_array( $t ) && ( $t['l'] ?? '' ) === $landing;
	}

	/** No valid token → the landing (302). Never cached: every URL is personal and short-lived. */
	public static function guard(): void {
		$id = self::current();
		if ( $id === '' ) {
			return;
		}
		nocache_headers();
		header( 'X-Accel-Expires: 0' ); // nginx fastcgi/proxy cache
		$preview = ! empty( $_GET['preview'] ) && current_user_can( 'edit_pages' ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( $preview || self::valid( $id, (string) get_query_var( self::TOKEN_VAR ) ) ) {
			return;
		}
		$page = Registry::get( $id )->page_id();
		$to = $page ? (string) get_permalink( $page ) : home_url( '/' );
		if ( headers_sent() ) { // output already started (notices with display_errors on) — redirect in the browser
			echo '<script>location.replace(' . wp_json_encode( $to ) . ');</script>';
			exit;
		}
		wp_safe_redirect( $to, 302, 'Landings' );
		exit;
	}

	/** Id of the landing whose «Дякуємо» is requested, or ''. */
	public static function current(): string {
		$v = (string) get_query_var( self::QUERY_VAR );

		return $v !== '' && Registry::get( $v ) ? $v : '';
	}

	public static function query( \WP_Query $q ): void {
		if ( ! $q->is_main_query() || ! $q->get( self::QUERY_VAR ) ) {
			return;
		}
		$q->set( 'post_type', 'page' );
		$q->set( 'post__in', [ 0 ] );
		$q->set( 'no_found_rows', true );
		$q->is_home = false;
		$q->is_404  = false;
	}

	public static function template( $template ) {
		$id = self::current();
		if ( $id === '' ) {
			return $template;
		}
		status_header( 200 );
		$file = locate_template( Registry::get( $id )->thanks_template() );

		return $file ?: $template;
	}

	public static function title( $title ) {
		$id = self::current();
		if ( $id === '' ) {
			return $title;
		}
		$t = Text::plain( Registry::get( $id )->text( 'ty_title' ) );

		return ( $t !== '' ? $t : 'Дякуємо' ) . ' — ' . get_bloginfo( 'name' );
	}

	/** Yoast: only title + robots on the virtual page (no home-page description / OG). */
	public static function yoast_presenters( $presenters ) {
		if ( ! self::current() || ! is_array( $presenters ) ) {
			return $presenters;
		}

		return array_values( array_filter( $presenters, static function ( $p ) {
			$c = is_object( $p ) ? get_class( $p ) : '';

			return strpos( $c, 'Robots' ) !== false || ( strpos( $c, 'Title' ) !== false && strpos( $c, 'Open_Graph' ) === false );
		} ) );
	}
}
