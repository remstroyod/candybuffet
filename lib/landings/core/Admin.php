<?php
/**
 * Landings: admin menu «Лендинги» — Заявки, Загальні налаштування, settings page of every landing, Сервіс.
 */

namespace CandyBuffet\Landings;

defined( 'ABSPATH' ) || exit;

final class Admin {

	public const MENU = 'edit.php?post_type=' . Leads::POST_TYPE;

	public static function init(): void {
		add_action( 'acf/init', [ __CLASS__, 'settings' ], 20 );
		add_action( 'admin_menu', [ __CLASS__, 'menu' ], 20 );
		add_action( 'admin_post_lnd_setup', [ __CLASS__, 'handle_setup' ] );
		add_action( 'admin_notices', [ __CLASS__, 'notices' ] );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'assets' ] );
		add_filter( 'display_post_states', [ __CLASS__, 'post_states' ], 10, 2 );
	}

	public static function assets(): void {
		$file = '/assets/landings/core/admin.css';
		if ( file_exists( get_template_directory() . $file ) ) {
			wp_enqueue_style( 'lnd-admin', get_template_directory_uri() . $file, [], (string) filemtime( get_template_directory() . $file ) );
		}
	}

	public static function post_states( array $states, \WP_Post $post ): array {
		if ( $post->post_type === 'page' ) {
			$tpl = get_page_template_slug( $post );
			foreach ( Registry::all() as $l ) {
				if ( $tpl === $l->template() ) {
					$states['lnd'] = 'Лендинг: ' . $l->title();
				}
			}
		}

		return $states;
	}

	public static function menu(): void {
		add_submenu_page( self::MENU, 'Лендинги — сервіс', 'Сервіс', 'edit_pages', 'lnd-service', [ __CLASS__, 'service_page' ] );
	}

	/* ---------------- settings pages ---------------- */

	public static function settings(): void {
		if ( ! function_exists( 'acf_add_options_sub_page' ) ) {
			return;
		}
		$d = Core::defaults();

		// shared settings
		acf_add_options_sub_page( [
			'page_title'  => 'Лендинги — загальні налаштування',
			'menu_title'  => 'Загальні налаштування',
			'menu_slug'   => 'lnd-settings',
			'parent_slug' => self::MENU,
			'capability'  => 'edit_pages',
			'post_id'     => Core::OPTIONS,
		] );
		acf_add_local_field_group( [
			'key'      => 'group_lnd_core',
			'title'    => 'Загальні налаштування лендингів',
			'style'    => 'seamless',
			'location' => [ [ [ 'param' => 'options_page', 'operator' => '==', 'value' => 'lnd-settings' ] ] ],
			'fields'   => Acf::keyed( array_merge( [
				Acf::tab( 'Сповіщення' ),
				[ 'name' => 'notify_mode', 'label' => 'Коли надсилати менеджеру', 'type' => 'radio', 'choices' => [ 'fail' => 'Лише якщо KeyCRM не прийняв заявку', 'always' => 'Про кожну заявку' ], 'default_value' => 'fail', 'layout' => 'horizontal' ],
				Acf::text( 'notify_email', 'Email(и) за замовчуванням', '', [ 'instructions' => 'Через кому. Лендинг може задати свої. Порожньо — адреса адміністратора сайту.' ] ),
				Acf::text( 'tg_token', 'Telegram: токен бота', '', Acf::w( 50 ) ),
				Acf::text( 'tg_chat', 'Telegram: chat_id за замовчуванням', '', Acf::w( 50 ) + [ 'instructions' => 'Лендинг може задати свій чат.' ] ),
				Acf::tab( 'Аналітика' ),
				Acf::on( 'capi_on', 'Meta Conversions API (Lead з сервера)' ),
				Acf::text( 'capi_pixel', 'Pixel ID', '', Acf::w( 30 ) ),
				Acf::text( 'capi_token', 'Access token', '', Acf::w( 50 ) ),
				Acf::text( 'capi_test', 'Test event code', '', Acf::w( 20 ) ),
				Acf::text( 'ads_send_to', 'Google Ads: send_to конверсії за замовчуванням', '', [ 'instructions' => 'AW-XXXXXXXXX/xxxxxxxx. Порожньо — конверсію налаштовують у GTM за подією generate_lead.' ] ),
				Acf::tab( 'Сторінка «Дякуємо»' ),
				Acf::number( 'thanks_ttl', 'Скільки хвилин доступна сторінка після заявки', $d['thanks_ttl'], [ 'min' => 1, 'max' => 1440, 'instructions' => 'Після заявки відвідувач отримує персональне посилання /…/thank-you/{код}/. Коли час минув або код невірний — переадресація на лендинг. Попередній перегляд для адміністратора: …/thank-you/?preview=1.' ] ),
				Acf::tab( 'KeyCRM' ),
				Acf::number( 'crm_retry', 'Повторні спроби за замовчуванням', $d['crm_retry'], [ 'min' => 0, 'max' => 20, 'instructions' => 'Якщо KeyCRM не відповідає: 5 хв, 15 хв, 30 хв, 1 год, 3 год, 6 год…' ] ),
				Acf::tab( 'Тексти форм' ),
			], self::messages( true ) ), 'lnd_core' ),
		] );

		// every landing: its own page with its design settings + KeyCRM / notifications / texts of forms
		foreach ( Registry::all() as $l ) {
			acf_add_options_sub_page( [
				'page_title'  => 'Лендинг: ' . $l->title(),
				'menu_title'  => $l->title(),
				'menu_slug'   => $l->settings_slug(),
				'parent_slug' => self::MENU,
				'capability'  => 'edit_pages',
				'post_id'     => $l->options_id(),
			] );
			$labels = [];
			foreach ( $l->labels() as $k => $v ) {
				$labels[ $k ] = $v;
			}
			$core = [
				Acf::tab( 'KeyCRM' ),
				Acf::on( 'crm_on', 'Передавати заявки в KeyCRM', 0, [ 'instructions' => 'API-ключ і адреса — ті самі, що для замовлень (Simplebasket Settings → KeyCRM).' ] ),
				Acf::number( 'crm_pipeline_id', 'ID воронки', '', Acf::w( 25 ) ),
				Acf::number( 'crm_status_id', 'ID статусу (необов\'язково)', '', Acf::w( 25 ) ),
				Acf::number( 'crm_source_id', 'ID джерела (source_id)', '', Acf::w( 25 ) ),
				Acf::number( 'crm_manager_id', 'ID менеджера (необов\'язково)', '', Acf::w( 25 ) ),
				Acf::repeater( 'crm_fields', 'Кастомні поля картки (UUID з KeyCRM)', [
					[ 'name' => 'field', 'label' => 'Дані', 'type' => 'select', 'choices' => $labels ] + Acf::w( 50 ),
					Acf::text( 'uuid', 'UUID поля в KeyCRM', '', Acf::w( 50 ) + [ 'instructions' => 'Напр.: LD_1001' ] ),
				], [ 'layout' => 'table', 'instructions' => 'Усі дані заявки в будь-якому разі йдуть у коментар картки.' ] ),
				Acf::number( 'crm_retry', 'Повторні спроби', '', [ 'instructions' => 'Порожньо — як у загальних налаштуваннях.' ] ),
				Acf::tab( 'Сповіщення' ),
				[ 'name' => 'notify_mode', 'label' => 'Коли надсилати менеджеру', 'type' => 'radio', 'choices' => [ 'default' => 'Як у загальних налаштуваннях', 'fail' => 'Лише якщо KeyCRM не прийняв заявку', 'always' => 'Про кожну заявку' ], 'default_value' => 'default', 'layout' => 'horizontal' ],
				Acf::text( 'notify_email', 'Email(и) менеджера цього лендингу', '', Acf::w( 50 ) + [ 'instructions' => 'Порожньо — із загальних налаштувань.' ] ),
				Acf::text( 'notify_tg_chat', 'Telegram chat_id цього лендингу', '', Acf::w( 50 ) + [ 'instructions' => 'Порожньо — із загальних налаштувань. Бот — загальний.' ] ),
				Acf::tab( 'Аналітика' ),
				Acf::text( 'ads_send_to', 'Google Ads: send_to конверсії', '', [ 'instructions' => 'Порожньо — із загальних налаштувань.' ] ),
				Acf::tab( 'Тексти форм' ),
			];
			acf_add_local_field_group( [
				'key'      => 'group_lnd_' . $l->id(),
				'title'    => 'Лендинг: ' . $l->title(),
				'style'    => 'seamless',
				'location' => [ [ [ 'param' => 'options_page', 'operator' => '==', 'value' => $l->settings_slug() ] ] ],
				'fields'   => array_merge(
					$l->settings_fields(), // already keyed by the landing (its own prefix)
					Acf::keyed( array_merge( $core, self::messages( false ) ), 'lnd_' . $l->id() )
				),
			] );
		}
	}

	/** Texts of the form hints/errors; on a landing page empty = from the shared settings. */
	private static function messages( bool $shared ): array {
		$d   = Core::defaults();
		$out = [];
		foreach ( [ 'required' => 'Обов\'язкове поле', 'phone' => 'Телефон', 'messenger' => 'Месенджер не обрано', 'choose' => 'Варіант не обрано', 'error' => 'Помилка відправки', 'rate' => 'Забагато спроб' ] as $k => $label ) {
			$out[] = Acf::text( 'msg_' . $k, $label, $shared ? $d[ 'msg_' . $k ] : '', Acf::w( 50 ) + ( $shared ? [] : [ 'placeholder' => $d[ 'msg_' . $k ] ] ) );
		}

		return $out;
	}

	/* ---------------- service page ---------------- */

	public static function service_page(): void {
		$url   = admin_url( 'admin-post.php' );
		$nonce = wp_nonce_field( 'lnd_setup', '_wpnonce', true, false );
		?>
		<div class="wrap lnd-service">
			<h1>Лендинги — сервіс</h1>
			<table class="widefat striped" style="max-width:1100px">
				<thead><tr><th>Лендинг</th><th>Сторінка</th><th>«Дякуємо»</th><th></th></tr></thead>
				<tbody>
				<?php foreach ( Registry::all() as $l ) :
					$page = $l->page_id();
					?>
					<tr>
						<td><b><?= esc_html( $l->title() ) ?></b><br><a href="<?= esc_url( admin_url( 'admin.php?page=' . $l->settings_slug() ) ) ?>">налаштування</a></td>
						<td>
							<?php if ( $page ) : ?>
								<a href="<?= esc_url( get_permalink( $page ) ) ?>" target="_blank"><?= esc_html( get_permalink( $page ) ) ?></a><br>
								<a href="<?= esc_url( get_edit_post_link( $page ) ) ?>">редагувати</a> · <?= esc_html( get_post_status( $page ) ) ?>
							<?php else : ?>
								— не створено
							<?php endif; ?>
						</td>
						<td><?= $page ? '<a href="' . esc_url( add_query_arg( 'preview', 1, $l->thanks_url() ) ) . '" target="_blank">' . esc_html( $l->thanks_url() ) . '</a><br><small>віртуальна, noindex; відкривається лише за персональним кодом після заявки (посилання — перегляд для адміністратора)</small>' : '—' ?></td>
						<td>
							<form method="post" action="<?= esc_url( $url ) ?>">
								<?= $nonce // phpcs:ignore ?>
								<input type="hidden" name="action" value="lnd_setup">
								<input type="hidden" name="landing" value="<?= esc_attr( $l->id() ) ?>">
								<?php if ( ! $page ) : ?>
									<button class="button button-primary" name="op" value="create">Створити сторінку</button>
								<?php else : ?>
									<button class="button" name="op" value="fill" onclick="return confirm('Замінити всі блоки лендингу заглушками?')">Заповнити заглушками</button>
								<?php endif; ?>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<h2>Як редагувати тексти</h2>
			<ul style="list-style:disc;padding-left:20px;max-width:860px">
				<li><b>Enter</b> — перенос рядка, <b>порожній рядок</b> — новий абзац.</li>
				<li><code>[d]</code> — перенос лише на desktop, <code>[m]</code> — лише на mobile.</li>
				<li><code>~</code> — нерозривний пробіл (напр. <code>24~години</code>).</li>
			</ul>
			<h2>Новий лендинг</h2>
			<ol style="padding-left:20px;max-width:860px">
				<li>Клас <code>lib/landings/{id}/{Name}.php extends CandyBuffet\Landings\Landing</code>: id, назва, форми, шаблони.</li>
				<li>Свій дизайн: <code>templates/landings/{id}/</code>, <code>assets/landings/{id}/</code>.</li>
				<li>Реєстрація в <code>lib/landings.php</code>: <code>Registry::add( new MyLanding() )</code>. Заявки, KeyCRM, «Дякуємо» і сторінка налаштувань з'являться самі.</li>
			</ol>
		</div>
		<?php
	}

	public static function handle_setup(): void {
		if ( ! current_user_can( 'edit_pages' ) || ! check_admin_referer( 'lnd_setup' ) ) {
			wp_die( 'Немає доступу.' );
		}
		$l   = Registry::get( sanitize_key( $_POST['landing'] ?? '' ) );
		$op  = sanitize_key( $_POST['op'] ?? '' );
		$msg = '';
		if ( $l && $op === 'create' && ! $l->page_id() ) {
			$id = (int) wp_insert_post( [
				'post_type'   => 'page',
				'post_status' => 'draft',
				'post_title'  => $l->title(),
				'post_name'   => $l->slug(),
			] );
			update_post_meta( $id, '_wp_page_template', $l->template() );
			$l->fill_placeholders( $id );
			$msg = 'created';
		} elseif ( $l && $op === 'fill' && $l->page_id() ) {
			$msg = $l->fill_placeholders( $l->page_id() ) ? 'filled' : 'nofill';
		}
		self::back( add_query_arg( 'lnd_msg', $msg, admin_url( self::MENU . '&page=lnd-service' ) ) );
	}

	/**
	 * Redirect back to the admin page. When something already printed output (PHP notices of other plugins on a
	 * server with display_errors on), headers can't be sent — fall back to a link + JS/meta redirect.
	 */
	public static function back( string $url ): void {
		if ( ! headers_sent() ) {
			wp_safe_redirect( $url );
			exit;
		}
		$u = esc_url( $url );
		echo '<meta http-equiv="refresh" content="0;url=' . $u . '"><script>location.replace(' . wp_json_encode( $url ) . ');</script>'
			. '<p style="font:14px sans-serif">Готово. <a href="' . $u . '">Повернутися до «Лендинги → Сервіс»</a></p>';
		exit;
	}

	public static function notices(): void {
		$m = sanitize_key( $_GET['lnd_msg'] ?? '' );
		$t = [
			'created' => 'Сторінку лендингу створено (чернетка).',
			'filled'  => 'Лендинг заповнено заглушками.',
			'nofill'  => 'Цей лендинг не має заглушок.',
		];
		if ( isset( $t[ $m ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $t[ $m ] ) . '</p></div>';
		}
	}
}
