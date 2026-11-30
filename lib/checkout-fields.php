<?php
/**
 * Контактні дані в кошику: Ім’я, Прізвище, Телефон, E-mail — усі обов’язкові;
 * для замовлення «На подарунок» — ще й прізвище отримувача (потрібне Новій Пошті).
 *
 * Перевірка на сервері до Simple Basket і кошика (wp_ajax simplebasket_process_checkout, пріоритет -1):
 * помилки повертаються у форматі кошика { errors: { 'billing[last_name]': '…' } } і показуються під полями.
 * Після перевірки billing[name] = «Ім’я Прізвище» — повне ім’я йде в замовлення, листи і KeyCRM;
 * окремо зберігаються billing[first_name] і billing[last_name].
 * Так само gift[to_name] = «Ім’я Прізвище» отримувача (окремо — gift[to_first_name], gift[to_last_name]).
 */

final class CB_Checkout_Fields {

	public static function init(): void {
		add_action( 'wp_ajax_simplebasket_process_checkout', [ __CLASS__, 'validate' ], -1 );
		add_action( 'wp_ajax_nopriv_simplebasket_process_checkout', [ __CLASS__, 'validate' ], -1 );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'assets' ] );
	}

	private static function post( string $key, string $group = 'billing' ): string {
		$v = $_POST[ $group ][ $key ] ?? '';

		return is_scalar( $v ) ? trim( sanitize_text_field( wp_unslash( (string) $v ) ) ) : '';
	}

	/** @return array<string,string> field name => error */
	public static function errors( string $first, string $last, string $email ): array {
		$errors = [];
		if ( mb_strlen( $first ) < 2 ) {
			$errors['billing[name]'] = 'Вкажіть ім’я';
		}
		if ( mb_strlen( $last ) < 2 ) {
			$errors['billing[last_name]'] = 'Вкажіть прізвище';
		}
		if ( $email === '' ) {
			$errors['billing[email]'] = 'Вкажіть e-mail';
		} elseif ( ! is_email( $email ) ) {
			$errors['billing[email]'] = 'Перевірте e-mail';
		}

		return $errors;
	}

	public static function validate(): void {
		if ( ! isset( $_POST['billing']['last_name'] ) ) {
			return; // an old form without the surname field
		}
		$first  = self::post( 'name' );
		$last   = self::post( 'last_name' );
		$email  = sanitize_email( self::post( 'email' ) );
		$errors = self::errors( $first, $last, $email );

		// «На подарунок»: recipient's first and last name
		$isGift = isset( $_POST['order_for'] ) && $_POST['order_for'] === 'gift' && isset( $_POST['gift']['to_last_name'] );
		if ( $isGift ) {
			$toFirst = self::post( 'to_name', 'gift' );
			$toLast  = self::post( 'to_last_name', 'gift' );
			if ( mb_strlen( $toFirst ) < 2 ) {
				$errors['gift[to_name]'] = 'Вкажіть ім’я отримувача';
			}
			if ( mb_strlen( $toLast ) < 2 ) {
				$errors['gift[to_last_name]'] = 'Вкажіть прізвище отримувача';
			}
		}

		// the phone is checked here too, so that all contact errors are shown at once (normalized in lib/phone.php)
		if ( class_exists( 'CB_Phone' ) && isset( $_POST['billing']['phone_cc'] ) ) {
			$n = CB_Phone::normalize( self::post( 'phone_cc' ), self::post( 'phone' ) );
			if ( ! $n['valid'] ) {
				$errors['billing[phone]'] = $n['ua'] ? 'Вкажіть телефон у форматі +380 XX XXX XX XX' : 'Перевірте номер телефону: код країни і номер повністю';
			}
		}

		if ( $errors ) {
			wp_send_json_error( [ 'errors' => $errors ] );
		}

		$_POST['billing']['first_name'] = $first;
		$_POST['billing']['last_name']  = $last;
		$_POST['billing']['name']       = $first . ' ' . $last;
		$_POST['billing']['email']      = $email;
		if ( $isGift ) {
			$_POST['gift']['to_first_name'] = $toFirst;
			$_POST['gift']['to_last_name']  = $toLast;
			$_POST['gift']['to_name']       = $toFirst . ' ' . $toLast;
		}
	}

	public static function assets(): void {
		if ( ! is_page_template( 'templates/template-cart.php' ) ) {
			return;
		}
		$file = get_template_directory() . '/assets/checkout/checkout-fields.js';
		wp_enqueue_script( 'cb-checkout-fields', get_template_directory_uri() . '/assets/checkout/checkout-fields.js', [], (string) @filemtime( $file ), true );
	}
}

CB_Checkout_Fields::init();
