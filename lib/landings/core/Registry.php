<?php
/**
 * Landings: registry of the landings + shared settings (Core).
 */

namespace CandyBuffet\Landings;

defined( 'ABSPATH' ) || exit;

final class Registry {

	/** @var array<string, Landing> */
	private static array $landings = [];

	private static bool $booted = false;

	public static function add( Landing $l ): void {
		self::$landings[ $l->id() ] = $l;
	}

	/** @return array<string, Landing> */
	public static function all(): array {
		return self::$landings;
	}

	public static function get( string $id ): ?Landing {
		return self::$landings[ $id ] ?? null;
	}

	/** Landing of the current request (its page or its «Дякуємо»). */
	public static function current(): ?Landing {
		static $cur = false;
		if ( $cur !== false && did_action( 'wp' ) ) {
			return $cur;
		}
		$found = null;
		$t     = Thanks::current();
		if ( $t !== '' ) {
			$found = self::get( $t );
		} elseif ( is_page() ) {
			$tpl = get_page_template_slug( get_queried_object_id() );
			foreach ( self::$landings as $l ) {
				if ( $tpl === $l->template() ) {
					$found = $l;
					break;
				}
			}
		}
		if ( did_action( 'wp' ) ) {
			$cur = $found;
		}

		return $found;
	}

	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		foreach ( self::$landings as $l ) {
			$l->boot();
		}

		add_filter( 'theme_page_templates', static function ( array $t ): array {
			foreach ( self::$landings as $l ) {
				$t[ $l->template() ] = 'Лендинг: ' . $l->title();
			}

			return $t;
		} );

		// Sage wrapper: every landing has its own base (header / footer)
		add_filter( 'sage/wrap_base', static function ( $templates ) {
			$l = self::current();
			if ( $l ) {
				array_unshift( $templates, $l->base_template( $l->is_thanks() ) );
			}

			return $templates;
		} );

		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'assets' ], 120 );
		add_filter( 'body_class', static function ( array $c ): array {
			$l = self::current();
			if ( $l ) {
				$c[] = 'lnd-page';
				$c[] = 'lnd-' . $l->id();
				$c[] = $l->is_thanks() ? 'lnd-page--thanks' : 'lnd-page--landing';
			}

			return $c;
		} );
		add_action( 'init', static function () {
			if ( is_admin() ) {
				self::migrate_templates();
			}
		}, 5 ); // before the «Дякуємо» rewrite rules (init 20)

		Thanks::init();
		Forms::init();
		Leads::init();
		Cron::init();
		Admin::init();
	}

	/** Shared front script (forms, analytics, modals) + the landing's own assets. */
	public static function assets(): void {
		$l = self::current();
		if ( ! $l ) {
			return;
		}
		$thanks = $l->is_thanks();
		$dir    = get_template_directory();
		$uri    = get_template_directory_uri();
		$js     = '/assets/landings/core/landings.js';
		wp_enqueue_script( 'lnd-core', $uri . $js, [], file_exists( $dir . $js ) ? (string) filemtime( $dir . $js ) : null, true );
		if ( function_exists( 'wp_script_add_data' ) ) {
			wp_script_add_data( 'lnd-core', 'strategy', 'defer' );
		}
		wp_localize_script( 'lnd-core', 'lndConfig', array_merge( [
			'ajax'      => admin_url( 'admin-ajax.php' ),
			'landing'   => $l->id(),
			'thanks'    => $l->thanks_url(),
			'isThanks'  => $thanks,
			'adsSendTo' => trim( $l->text( 'ads_send_to' ) ) ?: trim( Core::text( 'ads_send_to' ) ),
			'hints'     => [
				'required'  => $l->message( 'required' ),
				'phone'     => $l->message( 'phone' ),
				'messenger' => $l->message( 'messenger' ),
				'choose'    => $l->message( 'choose' ),
				'error'     => $l->message( 'error' ),
			],
		], $l->js_config( $thanks ) ) );
		$l->assets( $thanks );
	}

	/** Pages created with an old template path of a landing get the current one. */
	public static function migrate_templates(): void {
		foreach ( self::$landings as $l ) {
			foreach ( $l->legacy_templates() as $old ) {
				$ids = get_posts( [ 'post_type' => 'page', 'post_status' => 'any', 'meta_key' => '_wp_page_template', 'meta_value' => $old, 'fields' => 'ids', 'posts_per_page' => 20 ] );
				foreach ( $ids as $id ) {
					update_post_meta( (int) $id, '_wp_page_template', $l->template() );
				}

			}
		}
	}
}

/** Shared settings of all landings («Лендинги → Загальні налаштування», ACF options post_id 'lnd_options'). */
final class Core {

	public const OPTIONS = 'lnd_options';

	public static function defaults(): array {
		return [
			'msg_required'  => 'Заповніть це поле',
			'msg_phone'     => 'Вкажіть номер з кодом країни, напр. +380 XX XXX XX XX',
			'msg_messenger' => 'Оберіть зручний месенджер',
			'msg_choose'    => 'Оберіть варіант',
			'msg_error'     => 'Не вдалося надіслати заявку. Спробуйте ще раз або зателефонуйте нам.',
			'msg_rate'      => 'Забагато спроб. Спробуйте за кілька хвилин або зателефонуйте нам.',
			'crm_retry'     => 6,
			'notify_mode'   => 'fail',
			'thanks_ttl'    => 5,
		];
	}

	public static function get( string $name, $fallback = null ) {
		static $cache = [];
		if ( ! array_key_exists( $name, $cache ) ) {
			$v              = function_exists( 'get_field' ) ? get_field( $name, self::OPTIONS, false ) : null;
			$cache[ $name ] = $v ?? ( self::defaults()[ $name ] ?? $fallback );
		}

		return $cache[ $name ];
	}

	public static function text( string $name ): string {
		return (string) self::get( $name, '' );
	}

	public static function on( string $name ): bool {
		return (bool) self::get( $name, 0 );
	}
}
