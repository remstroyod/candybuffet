<?php

namespace CandyBuffet\Landings\Corporate;

use CandyBuffet\Landings\Landing;
use CandyBuffet\Landings\Registry;

defined( 'ABSPATH' ) || exit;

final class CorporateLanding extends Landing {

	/** Image sizes of this landing (no crop) — srcset for mobile/desktop. */
	public const SIZES = [ 'cbl-s' => 480, 'cbl-m' => 800, 'cbl-l' => 1200 ];

	public static function instance(): self {
		/** @var self $l */
		$l = Registry::get( 'corporate' );

		return $l;
	}

	public function id(): string {
		return 'corporate';
	}

	public function title(): string {
		return 'Корпоративні подарунки';
	}

	public function slug(): string {
		return 'corporate-gifts';
	}

	public function template(): string {
		return Fields::TEMPLATE;
	}

	public function legacy_templates(): array {
		return [ 'templates/template-corporate-landing.php' ];
	}

	public function forms(): array {
		return [
			'quiz'          => [ 'label' => 'Квіз', 'required' => [ 'name', 'company', 'phone', 'messenger' ], 'file' => 'logo' ],
			'catalog_popup' => [ 'label' => 'Pop-up каталогу', 'required' => [ 'phone' ] ],
			'manager_form'  => [ 'label' => 'Форма менеджера', 'required' => [ 'name', 'phone' ] ],
			'sample'        => [ 'label' => 'Семпл-бокс', 'required' => [ 'name', 'company', 'phone', 'messenger' ] ],
		];
	}

	public function fields(): array {
		return [
			'reason'      => 'Привід',
			'qty'         => 'Кількість',
			'budget'      => 'Бюджет на подарунок',
			'date'        => 'Дата, до якої потрібно',
			'branding'    => 'Брендування',
			'delivery'    => 'Доставка',
			'logo'        => 'Файл лого',
			'case_id'     => 'ID кейсу',
			'card_reason' => 'Привід з картки сценарію',
		];
	}

	public function defaults(): array {
		return Defaults::settings();
	}

	public function settings_fields(): array {
		return Fields::settings();
	}

	public function boot(): void {
		Fields::init();
		add_action( 'after_setup_theme', static function () {
			foreach ( self::SIZES as $name => $w ) {
				add_image_size( $name, $w, 0, false );
			}
		}, 20 );
		add_action( 'wp_head', function () {
			if ( Registry::current() === $this ) {
				Fonts::preconnect();
			}
		}, 2 );
		add_action( 'wp_footer', [ View::class, 'faq_schema' ], 5 );
	}

	public function assets( bool $thanks ): void {
		$dir = get_template_directory();
		$uri = get_template_directory_uri();
		// site fonts (lib/setup.php, 'cb/fonts') → only the weights of the landing, display=swap
		wp_dequeue_style( 'cb/fonts' );
		Fonts::enqueue();
		$css = '/dist/landings/corporate/corporate.css';
		wp_enqueue_style( 'lnd-corporate', $uri . $css, [ 'sage/main' ], file_exists( $dir . $css ) ? (string) filemtime( $dir . $css ) : null );
		$bt = Text::vars( Settings::field( 'buttons_typo' ) );
		if ( $bt ) {
			wp_add_inline_style( 'lnd-corporate', '.cbl-btn{' . wp_strip_all_tags( $bt ) . '}' );
		}
		$js = '/assets/landings/corporate/js/corporate.js';
		wp_enqueue_script( 'lnd-corporate', $uri . $js, [ 'lnd-core' ], file_exists( $dir . $js ) ? (string) filemtime( $dir . $js ) : null, true );
		if ( function_exists( 'wp_script_add_data' ) ) {
			wp_script_add_data( 'lnd-corporate', 'strategy', 'defer' );
		}
	}

	public function js_config( bool $thanks ): array {
		return [
			'popup' => [
				'modal'      => 'catalog',
				'auto'       => Settings::on( 'popup_on' ),
				'exitIntent' => Settings::on( 'popup_exit_intent' ),
				'delayMin'   => max( 5, (int) Settings::get( 'popup_delay_min', 40 ) ),
				'delayMax'   => max( 5, (int) Settings::get( 'popup_delay_max', 60 ) ),
			],
		];
	}

	public function fill_placeholders( int $page_id ): bool {
		Placeholders::fill( $page_id );

		return true;
	}

	/** data-required of a form (client-side validation = the server rules). */
	public function required_attr( string $form ): string {
		return ' data-required="' . esc_attr( implode( ',', $this->forms()[ $form ]['required'] ?? [] ) ) . '"';
	}
}
