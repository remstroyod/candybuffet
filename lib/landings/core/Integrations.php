<?php

namespace CandyBuffet\Landings;

defined( 'ABSPATH' ) || exit;

final class KeyCrm {

	/**
	 *
	 * @return array{ok:bool,id:int,body:string,error:string}
	 */
	public static function send( Landing $l, array $d ): array {
		$crm = function_exists( 'cb_keycrm_credentials' ) ? cb_keycrm_credentials() : [ 'token' => '', 'url' => '' ];
		if ( empty( $crm['token'] ) ) {
			return [ 'ok' => false, 'id' => 0, 'body' => '', 'error' => 'Не задано API key KeyCRM (Simplebasket Settings → KeyCRM).' ];
		}
		$form    = $l->forms()[ $d['form'] ]['label'] ?? $d['form'];
		$int     = static fn( string $k ) => (int) $l->setting( $k, 0 ) ?: null;
		$payload = array_filter( [
			'title'           => $l->title() . ' · ' . $form . ' · ' . ( $d['company'] ?: $d['name'] ?: $d['phone'] ),
			'pipeline_id'     => $int( 'crm_pipeline_id' ),
			'status_id'       => $int( 'crm_status_id' ),
			'source_id'       => $int( 'crm_source_id' ),
			'manager_id'      => $int( 'crm_manager_id' ),
			'manager_comment' => Leads::summary( $l, $d ),
			'contact'         => array_filter( [
				'full_name' => trim( $d['name'] . ( $d['company'] ? ' (' . $d['company'] . ')' : '' ) ) ?: $d['phone'],
				'phone'     => $d['phone'],
				'email'     => $d['email'] ?: null,
			] ),
			'utm_source'      => $d['utm_source'] ?: null,
			'utm_medium'      => $d['utm_medium'] ?: null,
			'utm_campaign'    => $d['utm_campaign'] ?: null,
			'utm_content'     => $d['utm_content'] ?: null,
			'utm_term'        => $d['utm_term'] ?: null,
		], static fn( $v ) => $v !== null && $v !== '' && $v !== [] );

		$custom = [];
		foreach ( (array) $l->field( 'crm_fields' ) as $row ) {
			$key  = (string) ( $row['field'] ?? '' );
			$uuid = trim( (string) ( $row['uuid'] ?? '' ) );
			$val  = $key === 'form' ? $form : (string) ( $d[ $key ] ?? '' );
			if ( $uuid !== '' && $val !== '' ) {
				$custom[] = [ 'uuid' => $uuid, 'value' => $val ];
			}
		}
		if ( $custom ) {
			$payload['custom_fields'] = $custom;
		}

		$res = self::post( $crm, $payload );
		if ( $res['code'] === 422 ) {
			$body = strtolower( $res['body'] );
			if ( strpos( $body, 'email' ) !== false ) {
				unset( $payload['contact']['email'] );
			}
			if ( strpos( $body, 'custom_fields' ) !== false ) {
				unset( $payload['custom_fields'] );
			}
			foreach ( [ 'status_id', 'manager_id', 'source_id' ] as $k ) {
				if ( strpos( $body, $k ) !== false ) {
					unset( $payload[ $k ] );
				}
			}
			$res = self::post( $crm, $payload );
		}
		$json = json_decode( $res['body'], true );
		if ( $res['code'] >= 200 && $res['code'] < 300 && ! empty( $json['id'] ) ) {
			return [ 'ok' => true, 'id' => (int) $json['id'], 'body' => $res['body'], 'error' => '' ];
		}

		return [ 'ok' => false, 'id' => 0, 'body' => $res['body'], 'error' => $res['error'] ?: 'HTTP ' . $res['code'] . ': ' . mb_substr( $res['body'], 0, 300 ) ];
	}

	private static function post( array $crm, array $payload ): array {
		$r = wp_remote_post( rtrim( $crm['url'], '/' ) . '/pipelines/cards', [
			'timeout' => 15,
			'headers' => [ 'Content-Type' => 'application/json', 'Accept' => 'application/json', 'Authorization' => 'Bearer ' . $crm['token'] ],
			'body'    => wp_json_encode( $payload, JSON_UNESCAPED_UNICODE ),
		] );
		if ( is_wp_error( $r ) ) {
			return [ 'code' => 0, 'body' => '', 'error' => 'HTTP: ' . $r->get_error_message() ];
		}

		return [ 'code' => (int) wp_remote_retrieve_response_code( $r ), 'body' => (string) wp_remote_retrieve_body( $r ), 'error' => '' ];
	}
}

final class Notify {

	/** 'fail' — only when KeyCRM did not accept the lead, 'always' — every lead. */
	public static function mode( Landing $l ): string {
		$m = $l->text( 'notify_mode' );

		return $m !== '' && $m !== 'default' ? $m : ( Core::text( 'notify_mode' ) ?: 'fail' );
	}

	public static function send( Landing $l, int $id, array $d, string $reason ): void {
		$form    = $l->forms()[ $d['form'] ]['label'] ?? $d['form'];
		$subject = 'Заявка: ' . $l->title() . ' · ' . $form . ' · ' . ( $d['company'] ?: $d['name'] ?: $d['phone'] );
		$text    = Leads::summary( $l, $d );
		if ( $reason !== '' ) {
			$text = "⚠ Не передано в KeyCRM: {$reason}\nЗаявка збережена на сайті, повторна відправка — автоматично.\n\n" . $text;
		}
		$text .= "\n\nЗаявка на сайті: " . admin_url( 'post.php?post=' . $id . '&action=edit' );

		$emails = $l->text( 'notify_email' ) ?: Core::text( 'notify_email' );
		$to     = array_filter( array_map( 'trim', explode( ',', $emails ) ), 'is_email' );
		wp_mail( $to ?: [ get_option( 'admin_email' ) ], $subject, $text );

		$token = trim( Core::text( 'tg_token' ) );
		$chat  = trim( $l->text( 'notify_tg_chat' ) ?: Core::text( 'tg_chat' ) );
		if ( $token !== '' && $chat !== '' ) {
			wp_remote_post( 'https://api.telegram.org/bot' . rawurlencode( $token ) . '/sendMessage', [
				'timeout'  => 5,
				'blocking' => false,
				'body'     => [ 'chat_id' => $chat, 'text' => $subject . "\n\n" . $text, 'disable_web_page_preview' => 'true' ],
			] );
		}
	}
}

final class Capi {

	/** Meta Conversions API: Lead with the same event_id as the browser pixel (deduplication). */
	public static function lead( Landing $l, array $d ): void {
		$pixel = trim( Core::text( 'capi_pixel' ) );
		$token = trim( Core::text( 'capi_token' ) );
		if ( ! Core::on( 'capi_on' ) || $pixel === '' || $token === '' ) {
			return;
		}
		$h    = static fn( string $v ) => $v === '' ? null : hash( 'sha256', strtolower( trim( $v ) ) );
		$user = array_filter( [
			'ph'                => $h( preg_replace( '~\D+~', '', $d['phone'] ) ),
			'em'                => $h( $d['email'] ),
			'fn'                => $h( $d['name'] ),
			'client_ip_address' => $d['ip'] ?: null,
			'client_user_agent' => $d['ua'] ?: null,
			'fbp'               => $d['fbp'] ?: null,
			'fbc'               => $d['fbc'] ?: ( $d['fbclid'] ? 'fb.1.' . ( time() * 1000 ) . '.' . $d['fbclid'] : null ),
		] );
		$body = [
			'data' => [ [
				'event_name'       => 'Lead',
				'event_time'       => time(),
				'event_id'         => $d['event_id'],
				'action_source'    => 'website',
				'event_source_url' => $d['page_url'],
				'user_data'        => $user,
				'custom_data'      => [ 'landing' => $l->id(), 'form' => $d['form'] ],
			] ],
		];
		if ( trim( Core::text( 'capi_test' ) ) !== '' ) {
			$body['test_event_code'] = trim( Core::text( 'capi_test' ) );
		}
		wp_remote_post( 'https://graph.facebook.com/v21.0/' . rawurlencode( $pixel ) . '/events?access_token=' . rawurlencode( $token ), [
			'timeout'  => 5,
			'blocking' => false,
			'headers'  => [ 'Content-Type' => 'application/json' ],
			'body'     => wp_json_encode( $body ),
		] );
	}
}

final class Cron {

	public const HOOK = 'lnd_leads_retry';

	public static function init(): void {
		add_filter( 'cron_schedules', static function ( array $s ): array {
			$s['lnd_5min'] = [ 'interval' => 5 * MINUTE_IN_SECONDS, 'display' => 'Кожні 5 хвилин (лендинги)' ];

			return $s;
		} );
		add_action( self::HOOK, [ __CLASS__, 'run' ] );
		add_action( 'init', static function () {
			if ( ! wp_next_scheduled( self::HOOK ) ) {
				wp_schedule_event( time() + 300, 'lnd_5min', self::HOOK );
			}
			// the hook of the first version of the corporate landing
			if ( wp_next_scheduled( 'cbl_leads_retry' ) ) {
				wp_clear_scheduled_hook( 'cbl_leads_retry' );
			}
		} );
	}

	public static function run(): void {
		$ids = get_posts( [
			'post_type'      => Leads::POST_TYPE,
			'post_status'    => 'publish',
			'fields'         => 'ids',
			'posts_per_page' => 10,
			'meta_query'     => [
				[ 'key' => '_lnd_status', 'value' => 'retry' ],
				[ 'key' => '_lnd_next', 'value' => time(), 'compare' => '<=', 'type' => 'NUMERIC' ],
			],
		] );
		foreach ( $ids as $id ) {
			Leads::process( (int) $id );
		}
	}
}
