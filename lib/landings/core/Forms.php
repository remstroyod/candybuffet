<?php
/**
 * Landings: forms of all landings → admin-ajax `lnd_submit`.
 *
 * POST: landing (id), form (key of Landing::forms()), fields of Forms::FIELDS and Landing::fields(),
 * optional file (Landing::forms()[form]['file']). The page is cached, so no nonce: honeypot `website`,
 * minimal fill time `t`, rate limit by IP.
 */

namespace CandyBuffet\Landings;

defined( 'ABSPATH' ) || exit;

final class Forms {

	/** Common lead fields: key => label. */
	public const FIELDS = [
		'form'      => 'Форма',
		'name'      => 'Ім\'я',
		'company'   => 'Компанія',
		'phone'     => 'Телефон',
		'email'     => 'Email',
		'messenger' => 'Месенджер',
		'comment'   => 'Коментар',
	];

	/** Technical data (CRM comment, admin; not shown in reserve notifications header). */
	public const TECH = [
		'utm_source'   => 'utm_source',
		'utm_medium'   => 'utm_medium',
		'utm_campaign' => 'utm_campaign',
		'utm_content'  => 'utm_content',
		'utm_term'     => 'utm_term',
		'gclid'        => 'gclid',
		'fbclid'       => 'fbclid',
		'page_url'     => 'URL сторінки',
	];

	private const UTM = [ 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'gclid', 'fbclid' ];

	private const RATE_LIMIT = 8; // submissions per 10 minutes per IP

	public static function init(): void {
		add_action( 'wp_ajax_lnd_submit', [ __CLASS__, 'submit' ] );
		add_action( 'wp_ajax_nopriv_lnd_submit', [ __CLASS__, 'submit' ] );
		// UTM / gclid / fbclid → cookie for 30 days on every page of the site
		add_action( 'wp_head', [ __CLASS__, 'utm_script' ], 1 );
	}

	public static function submit(): void {
		// PHP notices of other plugins printed before (display_errors on) would break the JSON — drop them
		while ( ob_get_level() > 0 && ob_get_length() ) {
			ob_end_clean();
		}
		$l    = Registry::get( sanitize_key( $_POST['landing'] ?? '' ) );
		$form = sanitize_key( $_POST['form'] ?? '' );
		$def  = $l ? ( $l->forms()[ $form ] ?? null ) : null;
		if ( ! $l || ! $def ) {
			wp_send_json_error( [ 'message' => Core::defaults()['msg_error'] ], 400 );
		}
		// bots: honeypot filled or the form sent faster than a human can — pretend success
		if ( ! empty( $_POST['website'] ) || ( isset( $_POST['t'] ) && (int) $_POST['t'] < 1500 ) ) {
			wp_send_json_success( [ 'redirect' => $l->thanks_url(), 'event_id' => wp_generate_uuid4() ] ); // no token → the landing
		}
		$key = 'lnd_rl_' . md5( self::ip() );
		$n   = (int) get_transient( $key );
		if ( $n >= self::RATE_LIMIT ) {
			wp_send_json_error( [ 'message' => $l->message( 'rate' ) ], 429 );
		}
		set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );

		$data   = self::collect( $l, $form );
		$errors = [];
		foreach ( (array) ( $def['required'] ?? [] ) as $f ) {
			if ( ( $data[ $f ] ?? '' ) === '' ) {
				$errors[ $f ] = $l->message( $f === 'messenger' ? 'messenger' : 'required' );
			}
		}
		if ( $data['phone'] !== '' && ! self::phone_ok( $data['phone'] ) ) {
			$errors['phone'] = $l->message( 'phone' );
		}
		if ( $errors ) {
			wp_send_json_error( [ 'message' => $l->message( 'required' ), 'fields' => $errors ], 422 );
		}

		if ( ! empty( $def['file'] ) ) {
			$file = self::upload( (string) $def['file'], $l );
			if ( is_wp_error( $file ) ) {
				wp_send_json_error( [ 'message' => $file->get_error_message(), 'fields' => [ $def['file'] => $file->get_error_message() ] ], 422 );
			}
			$data[ $def['file'] ] = $file;
		}
		$data['event_id'] = preg_match( '~^[\w-]{8,64}$~', (string) ( $_POST['event_id'] ?? '' ) ) ? (string) $_POST['event_id'] : wp_generate_uuid4();

		$id = Leads::store( $l, $data );
		// the lead is saved — nothing after this point may break the response (CRM / CAPI errors → retry by cron)
		try {
			Leads::process( $id );
		} catch ( \Throwable $e ) {
			update_post_meta( $id, '_lnd_error', 'PHP: ' . $e->getMessage() );
		}
		try {
			Capi::lead( $l, $data );
		} catch ( \Throwable $e ) {
			// analytics only
		}

		wp_send_json_success( [ 'redirect' => Thanks::issue( $l, (int) $id ), 'event_id' => $data['event_id'], 'lead' => $id ] );
	}

	private static function collect( Landing $l, string $form ): array {
		$p = static fn( string $k, int $max = 200 ) => mb_substr( sanitize_text_field( wp_unslash( (string) ( $_POST[ $k ] ?? '' ) ) ), 0, $max );

		$email  = $p( 'email', 120 );
		$cookie = json_decode( wp_unslash( (string) ( $_COOKIE['lnd_utm'] ?? '' ) ), true );
		$cookie = is_array( $cookie ) ? $cookie : [];

		$data = [
			'landing'   => $l->id(),
			'form'      => $form,
			'name'      => $p( 'name', 120 ),
			'company'   => $p( 'company', 160 ),
			'phone'     => self::phone( $p( 'phone', 40 ) ),
			'email'     => is_email( $email ) ? $email : '',
			'messenger' => $p( 'messenger', 40 ),
			'comment'   => mb_substr( sanitize_textarea_field( wp_unslash( (string) ( $_POST['comment'] ?? '' ) ) ), 0, 2000 ),
			'page_url'  => esc_url_raw( wp_unslash( (string) ( $_POST['page_url'] ?? wp_get_referer() ) ) ),
			'ip'        => self::ip(),
			'ua'        => mb_substr( (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ), 0, 300 ),
			'fbp'       => sanitize_text_field( (string) ( $_COOKIE['_fbp'] ?? '' ) ),
			'fbc'       => sanitize_text_field( (string) ( $_COOKIE['_fbc'] ?? '' ) ),
		];
		// landing-specific fields (text)
		foreach ( array_keys( $l->fields() ) as $k ) {
			if ( ! isset( $data[ $k ] ) ) {
				$data[ $k ] = $p( $k );
			}
		}
		// dates from <input type=date> → dd.mm.yyyy
		foreach ( $data as $k => $v ) {
			if ( is_string( $v ) && preg_match( '~^(\d{4})-(\d{2})-(\d{2})$~', $v, $m ) ) {
				$data[ $k ] = $m[3] . '.' . $m[2] . '.' . $m[1];
			}
		}
		foreach ( self::UTM as $k ) {
			$data[ $k ] = mb_substr( sanitize_text_field( wp_unslash( (string) ( $_POST[ $k ] ?? ( $cookie[ $k ] ?? '' ) ) ) ), 0, 200 );
		}

		return $data;
	}

	/**
	 * E.164: +380XXXXXXXXX for Ukraine (KeyCRM finds duplicates by it), +<country><number> for any other country.
	 * Same rules as phoneDigits() in landings.js: «0XX…» / «80XX…» / 9 digits → +380, «00…» → «+…».
	 */
	public static function phone( string $raw ): string {
		$raw  = trim( $raw );
		$d    = preg_replace( '~\D+~', '', $raw );
		$plus = strpos( $raw, '+' ) === 0;
		if ( $d === '' ) {
			return '';
		}
		if ( ! $plus && strpos( $d, '00' ) === 0 ) {
			$d    = substr( $d, 2 );
			$plus = true;
		}
		if ( ! $plus ) {
			if ( strlen( $d ) === 10 && $d[0] === '0' ) {
				$d = '38' . $d;
			} elseif ( strlen( $d ) === 11 && strpos( $d, '80' ) === 0 ) {
				$d = '3' . $d;
			} elseif ( strlen( $d ) === 9 ) {
				$d = '380' . $d;
			}
		}

		return '+' . $d;
	}

	/** Ukraine: +380 + 9 digits; any other country: 8–15 digits with the country code. */
	public static function phone_ok( string $phone ): bool {
		return strpos( $phone, '+380' ) === 0
			? (bool) preg_match( '~^\+380\d{9}$~', $phone )
			: (bool) preg_match( '~^\+[1-9]\d{7,14}$~', $phone );
	}

	public static function ip(): string {
		foreach ( [ 'HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'REMOTE_ADDR' ] as $h ) {
			if ( ! empty( $_SERVER[ $h ] ) && filter_var( $_SERVER[ $h ], FILTER_VALIDATE_IP ) ) {
				return (string) $_SERVER[ $h ];
			}
		}

		return '';
	}

	/** File (logo, brief…): ≤ 15 MB, images / PDF / AI / EPS / ZIP, random name, uploads/lnd-leads/. */
	private static function upload( string $field, Landing $l ) {
		if ( empty( $_FILES[ $field ]['name'] ) || (int) ( $_FILES[ $field ]['error'] ?? 4 ) === UPLOAD_ERR_NO_FILE ) {
			return '';
		}
		$f = $_FILES[ $field ];
		if ( (int) $f['error'] !== UPLOAD_ERR_OK ) {
			return new \WP_Error( 'upload', 'Не вдалося завантажити файл.' );
		}
		if ( (int) $f['size'] > 15 * MB_IN_BYTES ) {
			return new \WP_Error( 'upload', 'Файл завеликий (до 15 МБ).' );
		}
		$ext   = strtolower( pathinfo( (string) $f['name'], PATHINFO_EXTENSION ) );
		$mimes = [ 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'svg' => 'image/svg+xml', 'pdf' => 'application/pdf', 'ai' => 'application/postscript', 'eps' => 'application/postscript', 'zip' => 'application/zip' ];
		if ( ! isset( $mimes[ $ext ] ) ) {
			return new \WP_Error( 'upload', 'Підходять PNG, JPG, SVG, PDF, AI, EPS або ZIP.' );
		}
		if ( $ext === 'svg' && preg_match( '~<script|on\w+\s*=|javascript:|<foreignObject~i', (string) file_get_contents( $f['tmp_name'] ) ) ) {
			return new \WP_Error( 'upload', 'SVG містить скрипти — надішліть PNG або PDF.' );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$dir = static function ( $d ) {
			$d['subdir'] = '/lnd-leads' . $d['subdir'];
			$d['path']   = $d['basedir'] . $d['subdir'];
			$d['url']    = $d['baseurl'] . $d['subdir'];

			return $d;
		};
		add_filter( 'upload_dir', $dir );
		$name = $l->id() . '-' . $field . '-' . wp_generate_password( 12, false ) . '.' . $ext;
		$file = [ 'name' => $name ] + $f; // wp_handle_upload() takes the file by reference — a variable, not an expression
		try {
			$res = wp_handle_upload( $file, [ 'test_form' => false, 'mimes' => $mimes, 'test_type' => ! in_array( $ext, [ 'ai', 'eps' ], true ) ] );
		} catch ( \Throwable $e ) {
			$res = [ 'error' => $e->getMessage() ];
		} finally {
			remove_filter( 'upload_dir', $dir );
		}
		if ( ! empty( $res['error'] ) ) {
			return new \WP_Error( 'upload', 'Не вдалося завантажити файл: ' . $res['error'] );
		}

		return (string) $res['url'];
	}

	public static function utm_script(): void {
		if ( is_admin() ) {
			return;
		}
		?>
<script>(function(){try{var q=new URLSearchParams(location.search),k=['utm_source','utm_medium','utm_campaign','utm_content','utm_term','gclid','fbclid'],o={},h=0;k.forEach(function(n){var v=q.get(n);if(v){o[n]=v.slice(0,200);h=1;}});if(h){o.landing=location.pathname;document.cookie='lnd_utm='+encodeURIComponent(JSON.stringify(o))+';path=/;max-age='+(30*86400)+';SameSite=Lax'+(location.protocol==='https:'?';Secure':'');}}catch(e){}})();</script>
		<?php
	}
}
