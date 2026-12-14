<?php
/**
 * Corporate landing: ACF fields (ACF Pro 5.7 compatible).
 *
 * - page group: Flexible Content `sections` — every block of the mockup is a layout (drag to reorder,
 *   «Показувати на сайті» switch, «Типографіка» accordion) + anchor menu of the header.
 *   Keys keep the 'field_cbl_' prefix of the first version — saved content stays.
 * - settings(): design settings of the landing (contacts, fonts, pop-up, floating elements, «Дякуємо»);
 *   KeyCRM / notifications / analytics / form texts are added by the core (lib/landings/core/Admin.php).
 */

namespace CandyBuffet\Landings\Corporate;

use CandyBuffet\Landings\Acf;
use CandyBuffet\Landings\Text as CoreText;

defined( 'ABSPATH' ) || exit;

final class Fields {

	public const TEMPLATE = 'templates/landings/corporate/landing.php';
	public const PREFIX   = 'field_cbl_';

	public const ICONS = [
		'wallet'  => 'Гаманець',
		'clock'   => 'Годинник',
		'stamp'   => 'Штамп / брендування',
		'pen'     => 'Олівець / персоналізація',
		'gift'    => 'Подарунок',
		'truck'   => 'Доставка',
		'factory' => 'Виробництво',
		'candy'   => 'Цукерка',
		'star'    => 'Зірка',
		'doc'     => 'Документ',
		'shield'  => 'Щит / гарантія',
		'heart'   => 'Серце',
		'check'   => 'Галочка',
		'chat'    => 'Повідомлення',
	];

	public static function init(): void {
		add_action( 'acf/init', [ __CLASS__, 'register' ] );
		add_filter( 'acf/load_field/type=select', [ __CLASS__, 'font_choices' ] );
	}

	/* ---------------- builders ---------------- */

	/** Key of a top-level field of the landing page group: Fields::key( 'sections' ). */
	public static function key( string $name, string $group = 'cbl' ): string {
		return Acf::key( $group . '/' . $name, self::PREFIX );
	}

	private static function keyed( array $fields, string $path ): array {
		return Acf::keyed( $fields, $path, self::PREFIX );
	}

	private static function text( string $name, string $label, string $default = '', array $o = [] ): array {
		return $o + [ 'name' => $name, 'label' => $label, 'type' => 'text', 'default_value' => $default ];
	}

	private static function area( string $name, string $label, string $default = '', int $rows = 3, array $o = [] ): array {
		return $o + [
			'name'          => $name,
			'label'         => $label,
			'type'          => 'textarea',
			'rows'          => $rows,
			'new_lines'     => '',
			'default_value' => $default,
			'instructions'  => $o['instructions'] ?? CoreText::HELP,
		];
	}

	private static function image( string $name, string $label, array $o = [] ): array {
		return $o + [ 'name' => $name, 'label' => $label, 'type' => 'image', 'return_format' => 'id', 'preview_size' => 'thumbnail', 'library' => 'all' ];
	}

	private static function icon( string $name = 'icon', string $label = 'Іконка' ): array {
		return [ 'name' => $name, 'label' => $label, 'type' => 'select', 'choices' => self::ICONS, 'default_value' => 'gift', 'ui' => 0 ];
	}

	private static function repeater( string $name, string $label, array $sub, array $o = [] ): array {
		return $o + [
			'name'         => $name,
			'label'        => $label,
			'type'         => 'repeater',
			'layout'       => 'block',
			'button_label' => 'Додати',
			'collapsed'    => '',
			'sub_fields'   => $sub,
		];
	}

	private static function tab( string $label ): array {
		return [ 'type' => 'tab', 'label' => $label, 'name' => '', 'placement' => 'top' ];
	}

	/** «Показувати» of one repeater row (card, case, question): off — the row is kept but not shown on the site. */
	private static function visible( int $width = 20 ): array {
		return [
			'name'          => 'visible',
			'label'         => 'Показувати',
			'type'          => 'true_false',
			'ui'            => 1,
			'ui_on_text'    => 'Так',
			'ui_off_text'   => 'Ні',
			'default_value' => 1,
			'wrapper'       => [ 'width' => $width, 'class' => 'lnd-visible' ],
		];
	}

	private static function show(): array {
		return [
			'name'          => 'show',
			'label'         => 'Показувати на сайті',
			'type'          => 'true_false',
			'ui'            => 1,
			'default_value' => 1,
			'instructions'  => 'Вимкнений блок не виводиться і не залишає порожнього місця; пункт меню до нього теж ховається. Тексти й фото зберігаються.',
			'wrapper'       => [ 'width' => 100, 'class' => 'lnd-show' ],
		];
	}

	/**
	 * «Типографіка» accordion: one row (font / desktop px / mobile px) per text element of the section.
	 *
	 * @param array<string,array{0:string,1:string}> $elements name => [label, default sizes text]
	 */
	private static function typo( array $elements ): array {
		$groups = [];
		foreach ( $elements as $name => [ $label, $def ] ) {
			$groups[] = [
				'name'         => $name,
				'label'        => $label,
				'type'         => 'group',
				'layout'       => 'table',
				'instructions' => $def ? 'За замовчуванням: ' . $def : '',
				'sub_fields'   => [
					[ 'name' => 'font', 'label' => 'Шрифт', 'type' => 'select', 'choices' => [], 'allow_null' => 1, 'placeholder' => 'Як у макеті', 'ui' => 0, 'wrapper' => [ 'width' => 50 ] ],
					[ 'name' => 'd', 'label' => 'Desktop, px', 'type' => 'number', 'min' => 8, 'max' => 160, 'step' => 1, 'wrapper' => [ 'width' => 25 ] ],
					[ 'name' => 'm', 'label' => 'Mobile, px', 'type' => 'number', 'min' => 8, 'max' => 120, 'step' => 1, 'wrapper' => [ 'width' => 25 ] ],
				],
			];
		}

		return [
			[ 'type' => 'accordion', 'label' => 'Типографіка (шрифт і розмір)', 'name' => '', 'open' => 0, 'multi_expand' => 1, 'endpoint' => 0 ],
			[ 'name' => 'typo', 'label' => '', 'type' => 'group', 'layout' => 'block', 'sub_fields' => $groups, 'wrapper' => [ 'class' => 'lnd-typo' ] ],
			[ 'type' => 'accordion', 'label' => '', 'name' => '', 'endpoint' => 1 ],
		];
	}

	private static function head_typo( array $more = [] ): array {
		return self::typo( [
			'eyebrow' => [ 'Надзаголовок', 'Oswald 22 / 16 px' ],
			'title'   => [ 'Заголовок блоку', 'Oswald 48 / 30 px' ],
		] + $more );
	}

	private static function head( array $d ): array {
		return [
			self::text( 'eyebrow', 'Надзаголовок', $d['eyebrow'] ?? '', [ 'wrapper' => [ 'width' => 35 ] ] ),
			self::area( 'title', 'Заголовок', $d['title'] ?? '', 2, [ 'wrapper' => [ 'width' => 65 ] ] ),
		];
	}

	/* ---------------- registration ---------------- */

	public static function register(): void {
		if ( ! function_exists( 'acf_add_local_field_group' ) ) {
			return;
		}
		$d = [];
		foreach ( Defaults::sections() as $row ) {
			$d[ $row['acf_fc_layout'] ] = $row;
		}

		$layouts = [
			'hero'      => [ 'label' => '01 · Hero-екран', 'sub_fields' => array_merge( [ self::show() ], [
				self::text( 'crumb', 'Назва в хлібних крихтах', $d['hero']['crumb'] ),
			], self::head( $d['hero'] ), [
				self::area( 'text', 'Підзаголовок', $d['hero']['text'], 2 ),
				self::repeater( 'facts', 'Факти з іконками', [
					self::icon(),
					self::area( 'text', 'Текст', '', 2, [ 'instructions' => '' ] ),
				], [ 'layout' => 'table', 'max' => 6 ] ),
				self::text( 'btn_main', 'Основна кнопка (скрол до квізу)', $d['hero']['btn_main'], [ 'wrapper' => [ 'width' => 50 ] ] ),
				self::text( 'btn_catalog', 'Кнопка «Каталог PDF» (pop-up з телефоном)', $d['hero']['btn_catalog'], [ 'wrapper' => [ 'width' => 50 ] ] ),
				self::text( 'note', 'Примітка під кнопками', $d['hero']['note'] ),
				self::image( 'image', 'Фото першого екрана', [ 'instructions' => 'Вертикальне фото ~1200×1800. Завантажується без lazy-load (LCP).' ] ),
			], self::head_typo( [ 'text' => [ 'Підзаголовок', 'Montserrat 18 / 16 px' ], 'facts' => [ 'Факти', 'Montserrat 16 / 14 px' ] ] ) ) ],

			'about'     => [ 'label' => '02 · Про подарунки з турботою', 'sub_fields' => array_merge( [ self::show() ], self::head( $d['about'] ), [
				self::area( 'lead', 'Вступ (темний текст)', $d['about']['lead'], 2 ),
				self::area( 'text', 'Текст', $d['about']['text'], 6 ),
				self::text( 'btn_main', 'Кнопка (скрол до квізу)', $d['about']['btn_main'], [ 'wrapper' => [ 'width' => 50 ] ] ),
				self::text( 'btn_direct', 'Кнопка «Написати в Direct»', $d['about']['btn_direct'], [ 'wrapper' => [ 'width' => 50 ], 'instructions' => 'Посилання — у Налаштуваннях → Контакти.' ] ),
			], self::head_typo( [ 'lead' => [ 'Вступ', 'Montserrat 18 / 16 px' ], 'text' => [ 'Текст', 'Montserrat 16 / 14 px' ] ] ) ) ],

			'trust'     => [ 'label' => '03 · Нам довіряють', 'sub_fields' => array_merge( [ self::show() ], self::head( $d['trust'] ), [
				self::repeater( 'counters', 'Лічильники (анімація count-up)', [
					self::text( 'value', 'Число', '', [ 'instructions' => 'Тільки число: 2000, 100000, 4.8', 'wrapper' => [ 'width' => 25 ] ] ),
					self::text( 'suffix', 'Після числа', '', [ 'instructions' => '+ або ★', 'wrapper' => [ 'width' => 20 ] ] ),
					self::text( 'label', 'Підпис', '', [ 'wrapper' => [ 'width' => 55 ] ] ),
				], [ 'layout' => 'table', 'max' => 6 ] ),
				self::repeater( 'logos', 'Логотипи клієнтів', [
					self::image( 'image', 'Логотип (SVG / PNG)', [ 'wrapper' => [ 'width' => 40 ] ] ),
					self::text( 'name', 'Назва компанії (alt)', '', [ 'wrapper' => [ 'width' => 60 ] ] ),
				], [ 'layout' => 'table' ] ),
			], self::head_typo( [ 'counter' => [ 'Число лічильника', 'Oswald 70 / 34 px' ], 'label' => [ 'Підпис лічильника', 'Montserrat 16 / 14 px' ] ] ) ) ],

			'occasions' => [ 'label' => '04 · Подарунки під кожну задачу', 'sub_fields' => array_merge( [ self::show() ], self::head( $d['occasions'] ), [
				self::repeater( 'cards', 'Картки (клік → квіз з обраним приводом)', [
					self::text( 'num', 'Номер', '', [ 'wrapper' => [ 'width' => 15 ] ] ),
					self::area( 'title', 'Назва', '', 2, [ 'wrapper' => [ 'width' => 40 ], 'instructions' => '' ] ),
					self::area( 'text', 'Опис', '', 2, [ 'wrapper' => [ 'width' => 45 ], 'instructions' => '' ] ),
					self::image( 'image', 'Фото', [ 'wrapper' => [ 'width' => 25 ] ] ),
					self::text( 'reason', 'Привід у квізі', '', [ 'wrapper' => [ 'width' => 35 ], 'instructions' => 'Точно як варіант кроку 1 квізу (напр. «Команді»).' ] ),
					[ 'name' => 'accent', 'label' => 'Виділити (шампань)', 'type' => 'true_false', 'ui' => 1, 'wrapper' => [ 'width' => 20 ] ],
					self::visible(),
				], [ 'button_label' => 'Додати картку' ] ),
			], self::head_typo( [ 'card_title' => [ 'Назва картки', 'Oswald 24 / 18 px' ], 'card_text' => [ 'Опис картки', 'Montserrat 16 / 14 px' ] ] ) ) ],

			'cases'     => [ 'label' => '05 · Кейси', 'sub_fields' => array_merge( [ self::show() ], self::head( $d['cases'] ), [
				self::repeater( 'items', 'Кейси (desktop — по 3 зі стрілками, mobile — свайп)', [
					self::text( 'case_id', 'ID кейсу (для менеджера)', '', [ 'wrapper' => [ 'width' => 22 ], 'instructions' => 'Латиницею: vidi' ] ),
					self::text( 'client', 'Клієнт', '', [ 'wrapper' => [ 'width' => 29 ] ] ),
					self::text( 'industry', 'Сфера', '', [ 'wrapper' => [ 'width' => 29 ] ] ),
					self::visible(),
					[ 'name' => 'images', 'label' => 'Фото (1–2)', 'type' => 'gallery', 'return_format' => 'id', 'preview_size' => 'thumbnail', 'max' => 2 ],
					self::area( 'task', 'Задача', '', 2, [ 'wrapper' => [ 'width' => 50 ], 'instructions' => '' ] ),
					self::area( 'solution', 'Рішення', '', 2, [ 'wrapper' => [ 'width' => 50 ], 'instructions' => '' ] ),
					self::text( 'qty', 'Тираж', '', [ 'wrapper' => [ 'width' => 33 ] ] ),
					self::text( 'days', 'Термін', '', [ 'wrapper' => [ 'width' => 33 ] ] ),
					self::text( 'price', 'Ціна, грн / подарунок', '', [ 'wrapper' => [ 'width' => 34 ] ] ),
				], [ 'button_label' => 'Додати кейс' ] ),
				self::text( 'btn_case', 'Кнопка в картці (відкриває квіз з ID кейсу)', $d['cases']['btn_case'] ),
				self::text( 'btn_more', 'Кнопка «Більше кейсів»', $d['cases']['btn_more'], [ 'wrapper' => [ 'width' => 40 ] ] ),
				[ 'name' => 'more_url', 'label' => 'Посилання «Більше кейсів»', 'type' => 'url', 'wrapper' => [ 'width' => 60 ], 'instructions' => 'Порожньо — кнопка показує решту кейсів сіткою на цій же сторінці (якщо їх більше 3).' ],
			], self::head_typo( [ 'case_title' => [ 'Клієнт', 'Oswald 18 / 16 px' ], 'case_text' => [ 'Задача / рішення', 'Montserrat 16 / 14 px' ] ] ) ) ],

			'quiz'      => [ 'label' => '06 · Квіз', 'sub_fields' => array_merge( [ self::show() ], self::head( $d['quiz'] ), [
				self::area( 'text', 'Текст праворуч', $d['quiz']['text'], 2 ),
				self::tab( 'Крок 1 · Привід' ),
				self::text( 'step1_label', 'Назва кроку', $d['quiz']['step1_label'], [ 'wrapper' => [ 'width' => 30 ] ] ),
				self::text( 'step1_q', 'Запитання', $d['quiz']['step1_q'], [ 'wrapper' => [ 'width' => 70 ] ] ),
				self::repeater( 'reasons', 'Варіанти приводу', [ self::text( 'label', 'Варіант' ) ], [ 'layout' => 'table' ] ),
				self::tab( 'Крок 2 · Кількість і бюджет' ),
				self::text( 'step2_label', 'Назва кроку', $d['quiz']['step2_label'], [ 'wrapper' => [ 'width' => 30 ] ] ),
				self::text( 'step2_q', 'Запитання', $d['quiz']['step2_q'], [ 'wrapper' => [ 'width' => 70 ] ] ),
				self::text( 'qty_label', 'Підпис «Кількість»', $d['quiz']['qty_label'] ),
				self::repeater( 'qty', 'Діапазони кількості (ті самі — у формі менеджера)', [ self::text( 'label', 'Варіант' ) ], [ 'layout' => 'table' ] ),
				self::text( 'budget_label', 'Підпис «Бюджет»', $d['quiz']['budget_label'] ),
				self::repeater( 'budget', 'Діапазони бюджету (ті самі — у формі менеджера)', [ self::text( 'label', 'Варіант' ) ], [ 'layout' => 'table' ] ),
				self::tab( 'Крок 3 · Деталі' ),
				self::text( 'step3_label', 'Назва кроку', $d['quiz']['step3_label'], [ 'wrapper' => [ 'width' => 30 ] ] ),
				self::text( 'step3_q', 'Запитання', $d['quiz']['step3_q'], [ 'wrapper' => [ 'width' => 70 ] ] ),
				self::text( 'date_label', 'Поле дати', $d['quiz']['date_label'] ),
				self::text( 'branding_label', 'Підпис «Брендування»', $d['quiz']['branding_label'] ),
				self::repeater( 'branding', 'Варіанти брендування', [ self::text( 'label', 'Варіант' ) ], [ 'layout' => 'table' ] ),
				self::text( 'delivery_label', 'Підпис «Доставка»', $d['quiz']['delivery_label'] ),
				self::repeater( 'delivery', 'Варіанти доставки', [ self::text( 'label', 'Варіант' ) ], [ 'layout' => 'table' ] ),
				self::text( 'file_label', 'Завантаження лого', $d['quiz']['file_label'] ),
				self::tab( 'Крок 4 · Контакти' ),
				self::text( 'step4_label', 'Назва кроку', $d['quiz']['step4_label'], [ 'wrapper' => [ 'width' => 30 ] ] ),
				self::text( 'step4_q', 'Запитання', $d['quiz']['step4_q'], [ 'wrapper' => [ 'width' => 70 ] ] ),
				self::text( 'name_label', 'Поле «Ім\'я»', $d['quiz']['name_label'], [ 'wrapper' => [ 'width' => 33 ] ] ),
				self::text( 'company_label', 'Поле «Компанія»', $d['quiz']['company_label'], [ 'wrapper' => [ 'width' => 33 ] ] ),
				self::text( 'phone_label', 'Поле «Телефон»', $d['quiz']['phone_label'], [ 'wrapper' => [ 'width' => 34 ] ] ),
				self::text( 'messenger_label', 'Підпис «Месенджер»', $d['quiz']['messenger_label'] ),
				self::tab( 'Кнопки' ),
				self::text( 'btn_next', 'Далі', $d['quiz']['btn_next'], [ 'wrapper' => [ 'width' => 25 ] ] ),
				self::text( 'btn_back', 'Назад', $d['quiz']['btn_back'], [ 'wrapper' => [ 'width' => 25 ] ] ),
				self::text( 'btn_submit', 'Відправити', $d['quiz']['btn_submit'], [ 'wrapper' => [ 'width' => 50 ] ] ),
				self::tab( 'Типографіка' ),
			], self::head_typo( [ 'text' => [ 'Текст праворуч', 'Montserrat 16 / 14 px' ], 'question' => [ 'Запитання кроку', 'Oswald 30 / 22 px' ], 'option' => [ 'Варіанти відповідей', 'Montserrat 16 / 14 px' ] ] ) ) ],

			'how'       => [ 'label' => '07 · Як ми працюємо', 'sub_fields' => array_merge( [ self::show() ], self::head( $d['how'] ), [
				self::repeater( 'steps', 'Етапи (також на сторінці «Дякуємо»)', [
					self::area( 'title', 'Назва', '', 2, [ 'wrapper' => [ 'width' => 35 ], 'instructions' => '' ] ),
					self::text( 'badge', 'Термін', '', [ 'wrapper' => [ 'width' => 25 ] ] ),
					self::area( 'text', 'Опис', '', 2, [ 'wrapper' => [ 'width' => 40 ], 'instructions' => '' ] ),
				], [ 'layout' => 'table' ] ),
				self::area( 'note', 'Примітка', $d['how']['note'], 1 ),
			], self::head_typo( [ 'step_title' => [ 'Назва етапу', 'Oswald 24 / 18 px' ], 'step_text' => [ 'Опис етапу', 'Montserrat 16 / 14 px' ] ] ) ) ],

			'why'       => [ 'label' => '08 · Чому Candy Buffet', 'sub_fields' => array_merge( [ self::show() ], self::head( $d['why'] ), [
				self::repeater( 'items', 'Переваги', [
					self::icon(),
					self::text( 'title', 'Назва' ),
					self::area( 'text', 'Текст', '', 2, [ 'instructions' => '' ] ),
				] ),
				self::image( 'poster', 'Постер відео' ),
				[ 'name' => 'video_file', 'label' => 'Відео (mp4)', 'type' => 'file', 'return_format' => 'url', 'mime_types' => 'mp4,webm', 'wrapper' => [ 'width' => 50 ], 'instructions' => 'Завантажується лише по кліку.' ],
				[ 'name' => 'video_url', 'label' => 'або YouTube / Vimeo URL', 'type' => 'url', 'wrapper' => [ 'width' => 50 ] ],
				self::text( 'video_title', 'Підпис на постері', $d['why']['video_title'], [ 'wrapper' => [ 'width' => 40 ] ] ),
				self::text( 'video_caption', 'Другий рядок', $d['why']['video_caption'], [ 'wrapper' => [ 'width' => 60 ] ] ),
			], self::head_typo( [ 'item_title' => [ 'Назва переваги', 'Oswald 24 / 18 px' ], 'item_text' => [ 'Текст переваги', 'Montserrat 16 / 14 px' ] ] ) ) ],

			'reviews'   => [ 'label' => '09 · Відгуки', 'sub_fields' => array_merge( [ self::show() ], self::head( $d['reviews'] ), [
				self::text( 'rating', 'Рейтинг', $d['reviews']['rating'], [ 'wrapper' => [ 'width' => 20 ] ] ),
				self::text( 'rating_text', 'Підпис рейтингу (веде на Google-профіль)', $d['reviews']['rating_text'], [ 'wrapper' => [ 'width' => 80 ] ] ),
				self::repeater( 'items', 'Відгуки', [
					self::area( 'text', 'Текст відгуку', '', 3, [ 'instructions' => '' ] ),
					self::text( 'name', 'Ім\'я Прізвище', '', [ 'wrapper' => [ 'width' => 30 ] ] ),
					self::text( 'position', 'Посада, компанія', '', [ 'wrapper' => [ 'width' => 30 ] ] ),
					self::text( 'tag', 'Сфера (мітка)', '', [ 'wrapper' => [ 'width' => 20 ] ] ),
					self::image( 'photo', 'Фото', [ 'wrapper' => [ 'width' => 20 ], 'preview_size' => 'thumbnail' ] ),
				] ),
				self::text( 'btn_more', 'Кнопка «Більше відгуків»', $d['reviews']['btn_more'], [ 'wrapper' => [ 'width' => 40 ] ] ),
				[ 'name' => 'more_url', 'label' => 'Посилання «Більше відгуків»', 'type' => 'url', 'wrapper' => [ 'width' => 60 ], 'instructions' => 'Порожньо — показує решту відгуків на сторінці (якщо їх більше 3), інакше веде на Google-профіль.' ],
			], self::head_typo( [ 'review' => [ 'Текст відгуку', 'Montserrat 16 / 14 px' ] ] ) ) ],

			'sample'    => [ 'label' => '10 · Семпл-бокс', 'sub_fields' => array_merge( [ self::show() ], self::head( $d['sample'] ), [
				self::repeater( 'items', 'Пункти', [ self::icon(), self::area( 'text', 'Текст', '', 1, [ 'instructions' => '' ] ) ], [ 'layout' => 'table' ] ),
				self::text( 'btn', 'Кнопка (відкриває форму)', $d['sample']['btn'] ),
				self::image( 'image', 'Фото' ),
			], self::head_typo( [ 'item' => [ 'Пункти', 'Montserrat 16 / 14 px' ] ] ) ) ],

			'terms'     => [ 'label' => '11 · Умови співпраці', 'sub_fields' => array_merge( [ self::show() ], self::head( $d['terms'] ), [
				self::repeater( 'columns', 'Колонки', [
					self::icon(),
					self::text( 'title', 'Заголовок' ),
					self::repeater( 'items', 'Пункти', [
						self::text( 'text', 'Текст', '', [ 'wrapper' => [ 'width' => 60 ] ] ),
						self::text( 'url', 'Посилання (необов\'язково)', '', [ 'wrapper' => [ 'width' => 40 ], 'instructions' => '{maps} — адреса з Налаштувань' ] ),
					], [ 'layout' => 'table' ] ),
					self::text( 'badge', 'Плашка під списком', '', [ 'instructions' => 'Напр.: Передоплата <b>50%</b>' ] ),
				] ),
			], self::head_typo( [ 'col_title' => [ 'Заголовок колонки', 'Oswald 24 / 18 px' ], 'col_text' => [ 'Пункти', 'Montserrat 16 / 14 px' ] ] ) ) ],

			'faq'       => [ 'label' => '12 · FAQ', 'sub_fields' => array_merge( [ self::show() ], self::head( $d['faq'] ), [
				self::area( 'text', 'Текст під заголовком', $d['faq']['text'], 2 ),
				self::text( 'btn', 'Кнопка (до форми менеджера)', $d['faq']['btn'] ),
				self::repeater( 'items', 'Питання (перетягуйте для зміни порядку; schema.org FAQPage оновлюється автоматично)', [
					self::text( 'q', 'Питання', '', [ 'wrapper' => [ 'width' => 80 ] ] ),
					self::visible(),
					self::area( 'a', 'Відповідь', '', 3 ),
				], [ 'button_label' => 'Додати питання' ] ),
			], self::head_typo( [ 'question' => [ 'Питання', 'Oswald 20 / 16 px' ], 'answer' => [ 'Відповідь', 'Montserrat 16 / 14 px' ] ] ) ) ],

			'manager'   => [ 'label' => '13 · Персональний менеджер', 'sub_fields' => array_merge( [ self::show() ], self::head( $d['manager'] ), [
				self::image( 'photo', 'Фото менеджера', [ 'wrapper' => [ 'width' => 30 ] ] ),
				self::text( 'name', 'Ім\'я Прізвище', $d['manager']['name'], [ 'wrapper' => [ 'width' => 35 ] ] ),
				self::text( 'position', 'Посада', $d['manager']['position'], [ 'wrapper' => [ 'width' => 35 ] ] ),
				self::area( 'quote', 'Цитата', $d['manager']['quote'], 2 ),
				self::text( 'form_title', 'Заголовок форми', $d['manager']['form_title'], [ 'wrapper' => [ 'width' => 40 ] ] ),
				self::text( 'form_text', 'Текст під заголовком', $d['manager']['form_text'], [ 'wrapper' => [ 'width' => 60 ] ] ),
				self::text( 'name_label', 'Поле «Ім\'я»', $d['manager']['name_label'], [ 'wrapper' => [ 'width' => 20 ] ] ),
				self::text( 'phone_label', 'Поле «Телефон»', $d['manager']['phone_label'], [ 'wrapper' => [ 'width' => 20 ] ] ),
				self::text( 'qty_label', 'Поле «Кількість»', $d['manager']['qty_label'], [ 'wrapper' => [ 'width' => 20 ] ] ),
				self::text( 'budget_label', 'Поле «Бюджет»', $d['manager']['budget_label'], [ 'wrapper' => [ 'width' => 20 ] ] ),
				self::text( 'comment_label', 'Поле «Коментар»', $d['manager']['comment_label'], [ 'wrapper' => [ 'width' => 20 ] ] ),
				self::text( 'btn', 'Кнопка', $d['manager']['btn'], [ 'wrapper' => [ 'width' => 40 ] ] ),
				self::text( 'privacy', 'Текст згоди', $d['manager']['privacy'], [ 'wrapper' => [ 'width' => 60 ], 'instructions' => '{privacy} — посилання з Налаштувань' ] ),
			], self::head_typo( [ 'name' => [ 'Ім\'я менеджера', 'Oswald 30 / 22 px' ], 'quote' => [ 'Цитата', 'Montserrat 18 / 16 px' ] ] ) ) ],
		];

		acf_add_local_field_group( [
			'key'                   => 'group_cbl_landing',
			'title'                 => 'Корпоративний лендинг',
			'fields'                => self::keyed( [
				[
					'name'          => 'menu_on',
					'label'         => 'Шапка лендингу з меню-якорями',
					'type'          => 'true_false',
					'ui'            => 1,
					'ui_on_text'    => 'Так',
					'ui_off_text'   => 'Ні',
					'default_value' => 1,
					'instructions'  => 'Вимкнено — на лендингу звичайна шапка сайту, як на всіх сторінках (меню нижче не використовується).',
				],
				self::repeater( 'menu', 'Меню-якорі в шапці', [
					self::text( 'label', 'Пункт', '', [ 'wrapper' => [ 'width' => 50 ] ] ),
					[ 'name' => 'target', 'label' => 'Блок', 'type' => 'select', 'choices' => self::section_choices(), 'wrapper' => [ 'width' => 50 ] ],
				], [ 'layout' => 'table', 'instructions' => 'Пункт ховається, якщо блок вимкнено або видалено.' ] ),
				[
					'name'         => 'sections',
					'label'        => 'Блоки лендингу',
					'type'         => 'flexible_content',
					'button_label' => 'Додати блок',
					'instructions' => 'Перетягуйте блоки, щоб змінити порядок. Кожен блок можна вимкнути перемикачем «Показувати на сайті».',
					'layouts'      => $layouts,
				],
			], 'cbl' ),
			'location'              => [ [ [ 'param' => 'page_template', 'operator' => '==', 'value' => self::TEMPLATE ] ] ],
			'position'              => 'acf_after_title',
			'style'                 => 'seamless',
			'hide_on_screen'        => [ 'the_content', 'excerpt', 'discussion', 'comments', 'author', 'format', 'categories', 'tags', 'send-trackbacks' ],
			'menu_order'            => 0,
		] );
	}

	public static function section_choices(): array {
		return [
			'hero'      => 'Hero-екран',
			'about'     => 'Про подарунки',
			'trust'     => 'Нам довіряють',
			'occasions' => 'Подарунки під кожну задачу',
			'cases'     => 'Кейси',
			'quiz'      => 'Квіз',
			'how'       => 'Як ми працюємо',
			'why'       => 'Чому Candy Buffet',
			'reviews'   => 'Відгуки',
			'sample'    => 'Семпл-бокс',
			'terms'     => 'Умови співпраці',
			'faq'       => 'FAQ',
			'manager'   => 'Менеджер / контакти',
		];
	}

	/** Design settings of the landing (its page «Лендинги → Корпоративні подарунки»), keyed. */
	public static function settings(): array {
		$s  = Defaults::settings();
		$t  = static fn( $n, $l, $o = [] ) => self::text( $n, $l, (string) ( $s[ $n ] ?? '' ), $o );
		$a  = static fn( $n, $l, $rows = 2, $o = [] ) => self::area( $n, $l, (string) ( $s[ $n ] ?? '' ), $rows, $o );
		$on = static fn( $n, $l, $o = [] ) => $o + [ 'name' => $n, 'label' => $l, 'type' => 'true_false', 'ui' => 1, 'default_value' => (int) ( $s[ $n ] ?? 0 ) ];
		$w  = static fn( int $width ) => [ 'wrapper' => [ 'width' => $width ] ];

		$fields = [
			self::tab( 'Контакти' ),
			$t( 'phone', 'Телефон (як показувати)', $w( 33 ) ),
			$t( 'phone_e164', 'Телефон для tel: (+380…)', $w( 33 ) ),
			$t( 'hours', 'Графік', $w( 34 ) ),
			$t( 'email', 'Email', $w( 50 ) ),
			$t( 'email_subject', 'Тема листа (mailto)', $w( 50 ) ),
			$t( 'telegram', 'Telegram: username менеджера (без @) або посилання', $w( 33 ) ),
			$t( 'viber', 'Viber: номер +380…', $w( 33 ) ),
			$t( 'whatsapp', 'WhatsApp: номер +380…', $w( 34 ) ),
			$t( 'instagram', 'Instagram: профіль', $w( 50 ) ),
			$t( 'instagram_dm', 'Instagram: Direct (ig.me/m/…)', $w( 50 ) ),
			$t( 'address', 'Адреса', $w( 50 ) ),
			$t( 'maps_url', 'Посилання на Google Maps', $w( 50 ) ),
			$t( 'google_url', 'Google-профіль (відгуки, рейтинг)', $w( 50 ) ),
			$t( 'privacy_url', 'Політика конфіденційності (URL)', $w( 50 ) ),

			self::tab( 'Шрифти' ),
			self::repeater( 'fonts', 'Додаткові шрифти', [
				self::text( 'name', 'Назва (font-family)', '', [ 'wrapper' => [ 'width' => 30 ], 'instructions' => 'Напр.: Playfair Display' ] ),
				self::text( 'css_url', 'Google Fonts CSS URL', '', [ 'wrapper' => [ 'width' => 40 ], 'instructions' => 'https://fonts.googleapis.com/css2?family=…&display=swap' ] ),
				[ 'name' => 'file', 'label' => 'або файл woff2', 'type' => 'file', 'return_format' => 'url', 'mime_types' => 'woff2,woff', 'wrapper' => [ 'width' => 30 ] ],
				[ 'name' => 'fallback', 'label' => 'Тип', 'type' => 'select', 'choices' => [ 'sans-serif' => 'Без засічок', 'serif' => 'З засічками', 'cursive' => 'Рукописний' ], 'default_value' => 'sans-serif' ],
			], [ 'layout' => 'table', 'instructions' => 'Oswald і Montserrat підключені завжди. Нові шрифти з’являються у списку «Шрифт» у «Типографіці» кожного блоку.' ] ),
			[ 'name' => 'buttons_typo', 'label' => 'Типографіка кнопок', 'type' => 'group', 'layout' => 'table', 'instructions' => 'За замовчуванням: Montserrat SemiBold 15 / 13 px, капс, розрядка 8%', 'sub_fields' => [
				[ 'name' => 'font', 'label' => 'Шрифт', 'type' => 'select', 'choices' => [], 'allow_null' => 1, 'placeholder' => 'Як у макеті' ],
				[ 'name' => 'd', 'label' => 'Desktop, px', 'type' => 'number' ],
				[ 'name' => 'm', 'label' => 'Mobile, px', 'type' => 'number' ],
			] ],

			self::tab( 'Pop-up каталогу' ),
			$on( 'popup_on', 'Показувати pop-up автоматично', [ 'instructions' => 'Desktop — exit-intent, mobile — через N секунд. Не частіше 1 разу на сесію і не після відправленої заявки. Кнопки «Каталог PDF» відкривають його завжди.' ] ),
			$t( 'popup_eyebrow', 'Надзаголовок', $w( 30 ) ),
			$a( 'popup_title', 'Заголовок', 3, $w( 70 ) ),
			$a( 'popup_text', 'Текст', 2 ),
			$t( 'popup_placeholder', 'Поле телефону', $w( 50 ) ),
			$t( 'popup_button', 'Кнопка', $w( 50 ) ),
			self::image( 'popup_image', 'Фото' ),
			$on( 'popup_exit_intent', 'Desktop: exit-intent', $w( 34 ) ),
			[ 'name' => 'popup_delay_min', 'label' => 'Mobile: від, с', 'type' => 'number', 'default_value' => $s['popup_delay_min'], 'wrapper' => [ 'width' => 33 ] ],
			[ 'name' => 'popup_delay_max', 'label' => 'Mobile: до, с', 'type' => 'number', 'default_value' => $s['popup_delay_max'], 'wrapper' => [ 'width' => 33 ] ],
			[ 'name' => 'catalog_pdf', 'label' => 'Каталог PDF', 'type' => 'file', 'return_format' => 'url', 'mime_types' => 'pdf', 'instructions' => 'Завантажується лише зі сторінки «Дякуємо».' ],
			[ 'name' => 'catalog_url', 'label' => 'Посилання на каталог', 'type' => 'url', 'instructions' => 'Якщо вказати посилання, кнопка на сторінці «Дякуємо» відкриє його замість PDF. Для Google Docs або Google Drive надайте доступ до перегляду всім, хто має посилання.' ],

			self::tab( 'Семпл-бокс (форма)' ),
			$t( 'sample_form_title', 'Заголовок форми' ),
			$a( 'sample_form_text', 'Текст', 2 ),
			$t( 'sample_form_button', 'Кнопка' ),

			self::tab( 'Плаваючі елементи' ),
			$on( 'float_on', 'Плаваюча кнопка месенджерів', $w( 50 ) ),
			$on( 'sticky_on', 'Mobile: sticky-панель після першого екрана', $w( 50 ) ),
			$t( 'sticky_text', 'Текст sticky-панелі' ),

			self::tab( 'Сторінка «Дякуємо»' ),
			$t( 'ty_eyebrow', 'Надзаголовок', $w( 30 ) ),
			$t( 'ty_title', 'Заголовок', $w( 70 ) ),
			$t( 'ty_badge', 'Плашка', $w( 50 ) ),
			$t( 'ty_steps_title', 'Заголовок етапів', $w( 50 ) ),
			$t( 'ty_note', 'Примітка' ),
			$t( 'ty_download', 'Кнопка завантаження каталогу', $w( 50 ) ),
			$t( 'ty_instagram', 'Кнопка Instagram', $w( 50 ) ),

		];

		return self::keyed( $fields, 'cbl_opt' );
	}

	/** Font list for every «Шрифт» select. */
	public static function font_choices( array $field ): array {
		if ( ( $field['name'] ?? '' ) !== 'font' || strpos( (string) ( $field['key'] ?? '' ), 'field_cbl_' ) !== 0 ) {
			return $field;
		}
		$field['choices'] = Fonts::choices();

		return $field;
	}
}
