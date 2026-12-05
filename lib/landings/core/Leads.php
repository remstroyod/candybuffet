<?php
/**
 * Landings: leads of all landings («Лендинги → Заявки», post type lnd_lead).
 *
 * The lead is FIRST stored on the site, then sent to KeyCRM (settings of its landing); if KeyCRM does not
 * answer, the manager is notified (email / Telegram) and WP-Cron retries — no lead is lost.
 */

namespace CandyBuffet\Landings;

defined( 'ABSPATH' ) || exit;

final class Leads {

	public const POST_TYPE = 'lnd_lead';

	public const STATUSES = [
		'new'    => 'Нова',
		'sent'   => 'У KeyCRM',
		'retry'  => 'Повтор',
		'failed' => 'Не передано',
		'off'    => 'KeyCRM вимкнено',
	];

	public static function init(): void {
		add_action( 'init', [ __CLASS__, 'register' ] );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', [ __CLASS__, 'columns' ] );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', [ __CLASS__, 'column' ], 10, 2 );
		add_filter( 'post_row_actions', [ __CLASS__, 'row_actions' ], 10, 2 );
		add_action( 'add_meta_boxes_' . self::POST_TYPE, [ __CLASS__, 'metaboxes' ] );
		add_action( 'admin_post_lnd_resend', [ __CLASS__, 'resend' ] );
		add_action( 'restrict_manage_posts', [ __CLASS__, 'filters' ] );
		add_action( 'pre_get_posts', [ __CLASS__, 'filter_query' ] );
	}

	public static function register(): void {
		register_post_type( self::POST_TYPE, [
			'labels'          => [
				'name'          => 'Заявки з лендингів',
				'singular_name' => 'Заявка',
				'menu_name'     => 'Лендинги',
				'all_items'     => 'Заявки',
				'edit_item'     => 'Заявка',
				'search_items'  => 'Шукати заявки',
				'not_found'     => 'Заявок немає',
			],
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_position'   => 26,
			'menu_icon'       => 'dashicons-welcome-widgets-menus',
			'supports'        => [ 'title' ],
			'capability_type' => 'page',
			'capabilities'    => [ 'create_posts' => 'do_not_allow' ],
			'map_meta_cap'    => true,
		] );
	}

	/* ---------------- storage ---------------- */

	public static function store( Landing $l, array $data ): int {
		$form  = $l->forms()[ $data['form'] ]['label'] ?? $data['form'];
		$title = $l->title() . ' · ' . $form . ' · ' . ( $data['company'] ?: $data['name'] ?: '—' ) . ' · ' . $data['phone'];
		$id    = (int) wp_insert_post( [ 'post_type' => self::POST_TYPE, 'post_status' => 'publish', 'post_title' => $title ] );
		update_post_meta( $id, '_lnd_data', wp_slash( wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );
		update_post_meta( $id, '_lnd_landing', $l->id() );
		update_post_meta( $id, '_lnd_form', $data['form'] );
		update_post_meta( $id, '_lnd_status', 'new' );
		update_post_meta( $id, '_lnd_attempts', 0 );

		return $id;
	}

	public static function data( int $id ): array {
		$d = json_decode( (string) get_post_meta( $id, '_lnd_data', true ), true );

		return is_array( $d ) ? $d : [];
	}

	public static function landing( int $id ): ?Landing {
		return Registry::get( (string) get_post_meta( $id, '_lnd_landing', true ) );
	}

	/** Send to KeyCRM + reserve notification. Called on submit and by the retry cron. */
	public static function process( int $id ): void {
		$l = self::landing( $id );
		if ( ! $l ) {
			return;
		}
		$data     = self::data( $id );
		$attempts = (int) get_post_meta( $id, '_lnd_attempts', true );
		$first    = $attempts === 0;

		if ( ! $l->on( 'crm_on' ) || ! (int) $l->setting( 'crm_pipeline_id', 0 ) ) {
			update_post_meta( $id, '_lnd_status', 'off' );
			if ( $first ) {
				Notify::send( $l, $id, $data, 'KeyCRM вимкнено в налаштуваннях лендингу' );
			}

			return;
		}

		$res = KeyCrm::send( $l, $data );
		update_post_meta( $id, '_lnd_attempts', $attempts + 1 );
		update_post_meta( $id, '_lnd_crm_response', wp_slash( mb_substr( (string) $res['body'], 0, 2000 ) ) );

		if ( $res['ok'] ) {
			update_post_meta( $id, '_lnd_status', 'sent' );
			update_post_meta( $id, '_lnd_crm_id', (int) $res['id'] );
			delete_post_meta( $id, '_lnd_error' );
			delete_post_meta( $id, '_lnd_next' );
			if ( $first && Notify::mode( $l ) === 'always' ) {
				Notify::send( $l, $id, $data, '' );
			}

			return;
		}

		update_post_meta( $id, '_lnd_error', wp_slash( $res['error'] ) );
		$max = (int) ( $l->setting( 'crm_retry' ) ?? Core::get( 'crm_retry', 6 ) );
		if ( $attempts + 1 <= $max ) {
			$delays = [ 5, 15, 30, 60, 180, 360, 720, 1440 ];
			update_post_meta( $id, '_lnd_status', 'retry' );
			update_post_meta( $id, '_lnd_next', time() + $delays[ min( $attempts, count( $delays ) - 1 ) ] * MINUTE_IN_SECONDS );
		} else {
			update_post_meta( $id, '_lnd_status', 'failed' );
			delete_post_meta( $id, '_lnd_next' );
		}
		if ( $first ) {
			Notify::send( $l, $id, $data, $res['error'] );
		}
	}

	/** Plain-text summary (CRM comment, notifications). */
	public static function summary( Landing $l, array $data, bool $tech = true ): string {
		$lines = [ 'Лендинг: ' . $l->title() ];
		foreach ( $l->labels() as $k => $label ) {
			$v = $k === 'form' ? ( $l->forms()[ $data['form'] ?? '' ]['label'] ?? '' ) : (string) ( $data[ $k ] ?? '' );
			if ( $v === '' || ( ! $tech && isset( Forms::TECH[ $k ] ) ) ) {
				continue;
			}
			$lines[] = $label . ': ' . $v;
		}

		return implode( "\n", $lines );
	}

	/* ---------------- admin ---------------- */

	public static function columns( array $c ): array {
		return [
			'cb'          => $c['cb'],
			'title'       => 'Заявка',
			'lnd_landing' => 'Лендинг / форма',
			'lnd_phone'   => 'Телефон',
			'lnd_crm'     => 'KeyCRM',
			'date'        => 'Дата',
		];
	}

	public static function column( string $col, int $id ): void {
		$d = self::data( $id );
		$l = self::landing( $id );
		if ( $col === 'lnd_landing' ) {
			echo esc_html( $l ? $l->title() : (string) get_post_meta( $id, '_lnd_landing', true ) );
			echo '<br><small>' . esc_html( $l ? ( $l->forms()[ $d['form'] ?? '' ]['label'] ?? '' ) : '' ) . '</small>';
			if ( ! empty( $d['case_id'] ) ) {
				echo '<br><small>кейс: ' . esc_html( $d['case_id'] ) . '</small>';
			}
		} elseif ( $col === 'lnd_phone' ) {
			echo '<a href="tel:' . esc_attr( $d['phone'] ?? '' ) . '">' . esc_html( $d['phone'] ?? '' ) . '</a>';
			if ( ! empty( $d['messenger'] ) ) {
				echo '<br><small>' . esc_html( $d['messenger'] ) . '</small>';
			}
		} elseif ( $col === 'lnd_crm' ) {
			$s = (string) get_post_meta( $id, '_lnd_status', true );
			echo '<span class="lnd-status lnd-status--' . esc_attr( $s ) . '">' . esc_html( self::STATUSES[ $s ] ?? $s ) . '</span>';
			$crm = (int) get_post_meta( $id, '_lnd_crm_id', true );
			if ( $crm ) {
				echo '<br><small>#' . $crm . '</small>';
			}
			$err = (string) get_post_meta( $id, '_lnd_error', true );
			if ( $err && $s !== 'sent' ) {
				echo '<br><small style="color:#b32d2e">' . esc_html( mb_substr( $err, 0, 120 ) ) . '</small>';
			}
		}
	}

	private static function resend_url( int $id ): string {
		return wp_nonce_url( admin_url( 'admin-post.php?action=lnd_resend&lead=' . $id ), 'lnd_resend_' . $id );
	}

	private static function can_resend( int $id ): bool {
		$l = self::landing( $id );

		return $l && $l->on( 'crm_on' ) && get_post_meta( $id, '_lnd_status', true ) !== 'sent';
	}

	public static function row_actions( array $actions, \WP_Post $post ): array {
		if ( $post->post_type !== self::POST_TYPE ) {
			return $actions;
		}
		unset( $actions['inline hide-if-no-js'] );
		if ( self::can_resend( $post->ID ) ) {
			$actions['lnd_resend'] = '<a href="' . esc_url( self::resend_url( $post->ID ) ) . '">Надіслати в KeyCRM</a>';
		}

		return $actions;
	}

	public static function resend(): void {
		$id = (int) ( $_GET['lead'] ?? 0 );
		if ( ! $id || ! current_user_can( 'edit_post', $id ) || ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'lnd_resend_' . $id ) ) {
			wp_die( 'Немає доступу.' );
		}
		update_post_meta( $id, '_lnd_attempts', max( 1, (int) get_post_meta( $id, '_lnd_attempts', true ) ) ); // no duplicate notification
		self::process( $id );
		Admin::back( wp_get_referer() ?: admin_url( Admin::MENU ) );
		exit;
	}

	public static function metaboxes(): void {
		remove_meta_box( 'submitdiv', self::POST_TYPE, 'side' );
		add_meta_box( 'lnd_lead_data', 'Дані заявки', [ __CLASS__, 'box_data' ], self::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'lnd_lead_crm', 'KeyCRM', [ __CLASS__, 'box_crm' ], self::POST_TYPE, 'side' );
	}

	public static function box_data( \WP_Post $post ): void {
		$d = self::data( $post->ID );
		$l = self::landing( $post->ID );
		echo '<table class="widefat striped"><tbody>';
		echo '<tr><th style="width:220px">Лендинг</th><td>' . esc_html( $l ? $l->title() : '—' ) . '</td></tr>';
		foreach ( $l ? $l->labels() : Forms::FIELDS + Forms::TECH as $k => $label ) {
			$v = $k === 'form' ? ( $l ? ( $l->forms()[ $d['form'] ?? '' ]['label'] ?? '' ) : '' ) : (string) ( $d[ $k ] ?? '' );
			if ( $v === '' ) {
				continue;
			}
			if ( preg_match( '~^https?://~', $v ) ) {
				$v = '<a href="' . esc_url( $v ) . '" target="_blank">' . esc_html( $v ) . '</a>';
			} elseif ( $k === 'phone' ) {
				$v = '<a href="tel:' . esc_attr( $v ) . '">' . esc_html( $v ) . '</a>';
			} else {
				$v = nl2br( esc_html( $v ) );
			}
			echo '<tr><th>' . esc_html( $label ) . '</th><td>' . $v . '</td></tr>'; // phpcs:ignore
		}
		echo '</tbody></table>';
	}

	public static function box_crm( \WP_Post $post ): void {
		$s = (string) get_post_meta( $post->ID, '_lnd_status', true );
		echo '<p><b>' . esc_html( self::STATUSES[ $s ] ?? $s ) . '</b></p>';
		$crm = (int) get_post_meta( $post->ID, '_lnd_crm_id', true );
		if ( $crm ) {
			echo '<p>Картка #' . $crm . '</p>';
		}
		echo '<p>Спроб: ' . (int) get_post_meta( $post->ID, '_lnd_attempts', true ) . '</p>';
		$next = (int) get_post_meta( $post->ID, '_lnd_next', true );
		if ( $next ) {
			echo '<p>Наступна спроба: ' . esc_html( wp_date( 'd.m H:i', $next ) ) . '</p>';
		}
		$err = (string) get_post_meta( $post->ID, '_lnd_error', true );
		if ( $err ) {
			echo '<p style="color:#b32d2e;word-break:break-word">' . esc_html( $err ) . '</p>';
		}
		if ( self::can_resend( $post->ID ) ) {
			echo '<p><a class="button button-primary" href="' . esc_url( self::resend_url( $post->ID ) ) . '">Надіслати в KeyCRM</a></p>';
		}
	}

	public static function filters( string $post_type ): void {
		if ( $post_type !== self::POST_TYPE ) {
			return;
		}
		$cur = sanitize_key( $_GET['lnd_landing'] ?? '' );
		echo '<select name="lnd_landing"><option value="">Усі лендинги</option>';
		foreach ( Registry::all() as $l ) {
			echo '<option value="' . esc_attr( $l->id() ) . '"' . selected( $cur, $l->id(), false ) . '>' . esc_html( $l->title() ) . '</option>';
		}
		echo '</select>';
		$st = sanitize_key( $_GET['lnd_status'] ?? '' );
		echo '<select name="lnd_status"><option value="">Усі статуси</option>';
		foreach ( self::STATUSES as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $st, $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}

	public static function filter_query( \WP_Query $q ): void {
		if ( ! is_admin() || ! $q->is_main_query() || $q->get( 'post_type' ) !== self::POST_TYPE ) {
			return;
		}
		$meta = [];
		foreach ( [ 'lnd_landing' => '_lnd_landing', 'lnd_status' => '_lnd_status' ] as $get => $key ) {
			if ( ! empty( $_GET[ $get ] ) ) {
				$meta[] = [ 'key' => $key, 'value' => sanitize_key( $_GET[ $get ] ) ];
			}
		}
		if ( $meta ) {
			$q->set( 'meta_query', $meta );
		}
	}
}
