<?php
/**
 * Фірмові пакети в кошику (Основні налаштування → «Пакет з фото»: назва, ціна, фото, «Показувати»).
 *
 * Покупець може взяти кілька різних пакетів, кожен — у своїй кількості (2 × S + 3 × M).
 * Тема відповідає за перелік пакетів, вибір покупця (сесія) і запис пакетів у замовлення.
 * Кошик (плагін cb-black-friday) рахує суму і показує рядки в підсумку — через хуки:
 *   apply_filters( 'cb_packs', [] )            — доступні пакети [ key, label, price, image ];
 *   apply_filters( 'cb_packs_title', '' )      — заголовок блоку;
 *   apply_filters( 'cb_packs_selected', [] )   — обрані: [ [ key, label, price (за 1 шт), image, qty, total ], … ];
 *   do_action( 'cb_pack_set', $key, $qty )     — кількість пакета $key (0 — прибрати);
 *   do_action( 'cb_packs_set', [ key => qty ] ) — замінити весь вибір (оформлення замовлення);
 *   do_action( 'cb_packs_clear' )              — «Без пакета».
 * Старі хуки (один пакет) лишаються: cb_pack_selected — перший обраний, cb_pack_select( $key, $qty ).
 */

use SimpleBasket\Helper;

final class CB_Packs {

	/** Chosen packs: [ key => qty ]. */
	public const SESSION = 'cbbf_packs';
	/** Earlier versions: one pack (+ its amount) — read once and converted. */
	private const SESSION_OLD     = 'cbbf_pack';
	private const SESSION_OLD_QTY = 'cbbf_pack_qty';
	public const MAX_QTY          = 99;

	private static ?array $cache = null;

	public static function init(): void {
		add_filter( 'cb_packs', [ __CLASS__, 'all' ] );
		add_filter( 'cb_packs_title', [ __CLASS__, 'title' ] );
		add_filter( 'cb_packs_selected', [ __CLASS__, 'selected_list' ] );
		add_action( 'cb_pack_set', [ __CLASS__, 'set' ], 10, 2 );
		add_action( 'cb_packs_set', [ __CLASS__, 'set_all' ] );
		add_action( 'cb_packs_clear', [ __CLASS__, 'clear' ] );
		// one-pack API of earlier versions
		add_filter( 'cb_pack_selected', [ __CLASS__, 'selected' ] );
		add_action( 'cb_pack_select', [ __CLASS__, 'select' ], 10, 2 );
		// order: write the pack before the cart is emptied, forget the choice afterwards
		add_action( 'simplebasket_order/new_order', [ __CLASS__, 'save_to_order' ], 2 );
		add_action( 'simplebasket_order/new_order', [ __CLASS__, 'clear' ], 200 );
	}

	/**
	 * Packs shown to customers: rows with a name and «Показувати» on (old rows without the switch are shown).
	 *
	 * @return array<int,array{key:int,label:string,price:int,image:string}>
	 */
	public static function all(): array {
		if ( self::$cache !== null ) {
			return self::$cache;
		}
		self::$cache = [];
		if ( ! function_exists( 'get_field' ) ) {
			return self::$cache;
		}
		$group = get_field( 'paket_z_foto', 'option' );
		if ( empty( $group['pakety'] ) || ! is_array( $group['pakety'] ) ) {
			return self::$cache;
		}
		foreach ( $group['pakety'] as $i => $row ) {
			$label  = trim( (string) ( $row['name'] ?? '' ) );
			$active = $row['active'] ?? true;
			if ( $label === '' || $active === false || $active === 0 || $active === '0' ) {
				continue;
			}
			$price = (int) round( (float) preg_replace( '/[^\d.]/', '', (string) ( $row['price'] ?? '0' ) ) );
			$img   = '';
			if ( ! empty( $row['image'] ) ) {
				$img = is_array( $row['image'] )
					? ( $row['image']['sizes']['medium'] ?? $row['image']['url'] ?? '' )
					: (string) wp_get_attachment_image_url( (int) $row['image'], 'medium' );
			}
			// the key is the row number in the settings — it identifies the choice in the session
			self::$cache[] = [ 'key' => (int) $i, 'label' => $label, 'price' => max( 0, $price ), 'image' => $img ];
		}

		return self::$cache;
	}

	public static function title(): string {
		$group = function_exists( 'get_field' ) ? get_field( 'paket_z_foto', 'option' ) : null;
		$title = trim( (string) ( $group['title'] ?? '' ) );

		return $title !== '' ? $title : 'Фірмовий пакет з логотипом Candy Buffet';
	}

	public static function find( $key ): ?array {
		if ( $key === null || $key === '' || $key === 'none' || ! is_numeric( $key ) ) {
			return null;
		}
		foreach ( self::all() as $p ) {
			if ( $p['key'] === (int) $key ) {
				return $p;
			}
		}

		return null;
	}

	/* ---------------- the choice (session) ---------------- */

	/** @return array<int,int> key => qty (only packs that are still offered) */
	public static function choice(): array {
		if ( ! class_exists( Helper::class ) ) {
			return [];
		}
		$raw = Helper::get_session_value( self::SESSION, null );
		if ( ! is_array( $raw ) ) {
			// a choice made before several packs were possible
			$old = Helper::get_session_value( self::SESSION_OLD, null );
			$raw = self::find( $old ) ? [ (int) $old => (int) Helper::get_session_value( self::SESSION_OLD_QTY, 1 ) ] : [];
		}
		$out = [];
		foreach ( $raw as $key => $qty ) {
			if ( self::find( $key ) && (int) $qty > 0 ) {
				$out[ (int) $key ] = self::clamp( $qty );
			}
		}

		return $out;
	}

	/**
	 * Chosen packs in the order of the settings, a hidden pack is dropped from the order.
	 *
	 * @return array<int,array{key:int,label:string,price:int,image:string,qty:int,total:int}>
	 */
	public static function selected_list(): array {
		$choice = self::choice();
		$out    = [];
		foreach ( self::all() as $p ) {
			if ( isset( $choice[ $p['key'] ] ) ) {
				$p['qty']   = $choice[ $p['key'] ];
				$p['total'] = $p['price'] * $p['qty'];
				$out[]      = $p;
			}
		}

		return $out;
	}

	/** Sum of all chosen packs. */
	public static function total(): int {
		return (int) array_sum( array_column( self::selected_list(), 'total' ) );
	}

	public static function clamp( $qty ): int {
		return max( 1, min( self::MAX_QTY, (int) $qty ) );
	}

	/** @param array<int|string,int|string> $choice key => qty */
	private static function save( array $choice ): void {
		if ( ! class_exists( Helper::class ) ) {
			return;
		}
		$clean = [];
		foreach ( $choice as $key => $qty ) {
			if ( self::find( $key ) && (int) $qty > 0 ) {
				$clean[ (int) $key ] = self::clamp( $qty );
			}
		}
		Helper::update_session_value( self::SESSION, $clean );
		Helper::update_session_value( self::SESSION_OLD, null );
		Helper::update_session_value( self::SESSION_OLD_QTY, null );
	}

	/**
	 * @param int|string $key pack key
	 * @param int|string $qty how many; 0 — remove this pack
	 */
	public static function set( $key, $qty = 1 ): void {
		if ( ! self::find( $key ) || ! is_scalar( $qty ) ) {
			return;
		}
		$choice = self::choice();
		if ( (int) $qty > 0 ) {
			$choice[ (int) $key ] = self::clamp( $qty );
		} else {
			unset( $choice[ (int) $key ] );
		}
		self::save( $choice );
	}

	/** @param mixed $choice key => qty — the whole choice (checkout form) */
	public static function set_all( $choice ): void {
		self::save( is_array( $choice ) ? $choice : [] );
	}

	public static function clear(): void {
		self::save( [] );
	}

	/* ---------------- one-pack API of earlier versions ---------------- */

	/** The first chosen pack or null. */
	public static function selected(): ?array {
		return self::selected_list()[0] ?? null;
	}

	/**
	 * @param int|string|null $key pack key; '', 'none' or null — no packs
	 * @param int|string|null $qty how many; null — keep the current amount (1 for a new pack)
	 */
	public static function select( $key = null, $qty = null ): void {
		if ( ! self::find( is_array( $key ) ? null : $key ) ) {
			self::clear();

			return;
		}
		$current = self::choice()[ (int) $key ] ?? 1;
		self::set( $key, $qty !== null && $qty !== '' ? $qty : $current );
	}

	/** Meta read by the order screen, the thank-you page and KeyCRM. */
	public static function save_to_order( $order ): void {
		$order_id = ( is_object( $order ) && isset( $order->ID ) ) ? (int) $order->ID : (int) $order;
		$list     = self::selected_list();
		if ( $order_id <= 0 || ! $list ) {
			return;
		}
		$labels = array_map( static fn( $p ) => $p['label'] . ' × ' . $p['qty'], $list );
		update_post_meta( $order_id, 'photo_packs', array_map( static fn( $p ) => [
			'label' => $p['label'],
			'price' => $p['price'],
			'qty'   => $p['qty'],
			'total' => $p['total'],
		], $list ) );
		// one-line fields of earlier versions: all packs together
		update_post_meta( $order_id, 'photo_pack_label', implode( '; ', $labels ) );
		update_post_meta( $order_id, 'photo_pack_qty', (int) array_sum( array_column( $list, 'qty' ) ) );
		update_post_meta( $order_id, 'photo_pack_price', self::total() );
		update_post_meta( $order_id, 'photo_pack_total', self::total() );
	}
}

CB_Packs::init();
