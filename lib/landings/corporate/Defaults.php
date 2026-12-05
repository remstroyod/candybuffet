<?php
/**
 * Corporate landing: default content from the mockup (ТЗ v3).
 * Used by «Заповнити заглушками» and as fallbacks for empty settings.
 * Images are the keys of assets/corporate/placeholders/*.webp ('img:hero').
 */

namespace CandyBuffet\Landings\Corporate;

defined( 'ABSPATH' ) || exit;

final class Defaults {

	public const QTY    = [ '20–50', '50–100', '100–300', '300+' ];
	public const BUDGET = [ '300–500', '500–1000', '1000–2000', '2000+' ];

	public const REASONS = [ 'Новий рік', 'День народження компанії', 'Клієнтам', 'Команді', 'Welcome-box', 'Івент', 'Інше' ];

	public const MESSENGERS = [ 'Telegram', 'Viber', 'WhatsApp', 'Дзвінок' ];

	/** Global settings (options page). */
	public static function settings(): array {
		static $site = null;
		if ( $site === null ) {
			// Telegram / Instagram of the site (Основні налаштування) — the same links as in the site header
			$site = [
				'tg' => function_exists( 'get_field' ) ? trim( (string) get_field( 'tg', 'option', false ) ) : '',
				'ig' => function_exists( 'get_field' ) ? trim( (string) get_field( 'instagram', 'option', false ) ) : '',
			];
		}

		return [
			// contacts
			'phone'          => '068 208 08 28',
			'phone_e164'     => '+380682080828',
			'email'          => 'info@candybuffet.kiev.ua',
			'email_subject'  => 'Корпоративне замовлення',
			'telegram'       => $site['tg'],
			'viber'          => '+380682080828',
			'whatsapp'       => '+380682080828',
			'instagram'      => $site['ig'],
			'instagram_dm'   => preg_match( '~instagram\.com/([\w.]+)~', $site['ig'], $m ) ? 'https://ig.me/m/' . $m[1] : $site['ig'],
			'address'        => 'м. Київ, вул. Ованеса Туманяна, 15а, 02101',
			'maps_url'       => 'https://maps.google.com/?q=Київ,+вул.+Ованеса+Туманяна,+15а',
			'hours'          => 'Пн – Пт 10:00 – 18:00',
			'google_url'     => 'https://www.google.com/maps/search/Candy+Buffet+Київ',
			'privacy_url'    => '/publichna-oferta/',
			// catalog popup
			'popup_on'          => 1,
			'popup_eyebrow'     => 'CATALOG 2026',
			'popup_title'       => "Заберіть каталог\nкорпоративних\nподарунків",
			'popup_text'        => "Колекції, ціни й варіанти брендування —\nнадішлемо у зручний месенджер.",
			'popup_placeholder' => 'Ваш контактний номер телефону',
			'popup_button'      => 'Отримати каталог',
			'popup_image'       => 'img:popup',
			'popup_exit_intent' => 1,
			'popup_delay_min'   => 40,
			'popup_delay_max'   => 60,
			// sample-box form (modal)
			'sample_form_title' => 'Замовити семпл-бокс',
			'sample_form_text'  => 'Залиште контакти — менеджер погодить склад і доставку дегустаційного набору.',
			'sample_form_button'=> 'Замовити семпл-бокс',
			// floating
			'float_on'          => 1,
			'sticky_on'         => 1,
			'sticky_text'       => 'Отримати прорахунок',
			// thank-you
			'ty_eyebrow'        => 'THANK YOU',
			'ty_title'          => 'Дякуємо! Заявку отримано',
			'ty_badge'          => 'Відповімо до 24 годин у робочі дні',
			'ty_steps_title'    => 'Що буде далі',
			'ty_note'           => '*Терміни — реальні, з урахуванням сезонного завантаження.',
			'ty_download'       => 'Завантажити каталог PDF',
			'ty_instagram'      => 'Наш Instagram',
		];
	}

	/** Header anchor menu: label → section layout. */
	public static function menu(): array {
		return [
			[ 'label' => 'Сценарії', 'target' => 'occasions' ],
			[ 'label' => 'Кейси', 'target' => 'cases' ],
			[ 'label' => 'Як працюємо', 'target' => 'how' ],
			[ 'label' => 'Умови', 'target' => 'terms' ],
			[ 'label' => 'FAQ', 'target' => 'faq' ],
			[ 'label' => 'Контакти', 'target' => 'manager' ],
		];
	}

	public static function steps(): array {
		return [
			[ 'title' => 'Заявка', 'badge' => 'до 24 год', 'text' => 'Квіз або повідомлення в месенджер' ],
			[ 'title' => "Підбірка і\nвізуалізація", 'badge' => 'до 24 год', 'text' => '3 варіанти під бюджет + макет з лого' ],
			[ 'title' => "Погодження і\nдоговір", 'badge' => '1–2 дні', 'text' => 'Фіксуємо ціну, склад, дедлайн' ],
			[ 'title' => 'Виробництво', 'badge' => 'від 5 робочих днів', 'text' => 'Фото-звіт з виробництва' ],
			[ 'title' => 'Доставка', 'badge' => '1–3 дні', 'text' => 'Нова Пошта, кур\'єрська доставка, самовивіз' ],
		];
	}

	/** Landing sections in mockup order (Flexible Content rows). */
	public static function sections(): array {
		$case = static function ( string $id, string $client, string $industry, array $images ): array {
			return [
				'case_id'  => $id,
				'client'   => $client,
				'industry' => $industry,
				'images'   => $images,
				'task'     => '[Опис задачі клієнта]',
				'solution' => '[Склад набору] · [тип брендування] · [листівка]',
				'qty'      => '[N] шт',
				'days'     => '[N] днів',
				'price'    => '[від–до]',
			];
		};
		$review = static function ( string $tag ): array {
			return [
				'text'     => 'Текст відгуку клієнта — 2–4 речення про задачу, сервіс і реакцію отримувачів на подарунок.',
				'name'     => 'Ім\'я Прізвище',
				'position' => 'Посада, компанія',
				'tag'      => $tag,
				'photo'    => '',
			];
		};
		$faq = static function ( string $q, string $a = '' ): array {
			return [ 'q' => $q, 'a' => $a !== '' ? $a : 'Відповідь на запитання — заповніть в адмінці.' ];
		};

		return [
			[
				'acf_fc_layout' => 'hero',
				'show'          => 1,
				'crumb'         => 'Корпоративні замовлення',
				'eyebrow'       => 'CORPORATE GIFTS',
				'title'         => "Солодке «дякую»\nколегам~і партнерам",
				'text'          => "Підберемо 3 варіанти під ваш бюджет і покажемо візуалізацію з вашим брендом протягом 24~годин*",
				'facts'         => [
					[ 'icon' => 'wallet', 'text' => "Бюджет від 300 грн\nза подарунок" ],
					[ 'icon' => 'clock', 'text' => "Виготовлення\nвід 5 днів" ],
					[ 'icon' => 'stamp', 'text' => "Брендування\nвід 20 шт" ],
					[ 'icon' => 'pen', 'text' => "Повна\nперсоналізація" ],
				],
				'btn_main'      => 'Отримати підбірку',
				'btn_catalog'   => 'Каталог PDF',
				'note'          => '*окрім вихідних',
				'image'         => 'img:hero',
			],
			[
				'acf_fc_layout' => 'about',
				'show'          => 1,
				'eyebrow'       => 'WITH CARE',
				'title'         => "Подарунки для команди\nта партнерів\n— це завжди про увагу",
				'lead'          => "Про вдячність за спільну роботу, довіру і моменти, коли ви були поруч.",
				'text'          => "Candy Buffet створює шоколадні набори ручної роботи для корпоративних замовлень: преміальний шоколад, натуральні інгредієнти та елегантне пакування з настроєм турботи.\nДо кожного набору додаємо листівку, щоб ви могли сказати найважливіше своїми словами 🤍\n\nПідберемо набори під вашу подію, кількість і бюджет.",
				'btn_main'      => 'Залишити заявку',
				'btn_direct'    => 'Написати в Direct',
			],
			[
				'acf_fc_layout' => 'trust',
				'show'          => 1,
				'eyebrow'       => 'TRUSTED BY',
				'title'         => 'Нам довіряють',
				'counters'      => [
					[ 'value' => '2000', 'suffix' => '+', 'label' => 'компаній-клієнтів' ],
					[ 'value' => '100000', 'suffix' => '+', 'label' => 'наборів виготовлено' ],
					[ 'value' => '10', 'suffix' => '+', 'label' => 'років на ринку' ],
					[ 'value' => '4.8', 'suffix' => '★', 'label' => 'рейтинг у Google' ],
				],
				'logos'         => [
					[ 'image' => 'img:logos', 'name' => 'Логотипи клієнтів (ПРИКЛАД — замінити окремими SVG)' ],
				],
			],
			[
				'acf_fc_layout' => 'occasions',
				'show'          => 1,
				'eyebrow'       => 'FOR EVERY OCCASION',
				'title'         => 'Подарунки під кожну задачу',
				'cards'         => [
					[ 'num' => '01', 'title' => 'Команді', 'text' => 'Свята, дні народження, досягнення, набори з іменами', 'image' => 'img:occ-team', 'reason' => 'Команді', 'accent' => 0 ],
					[ 'num' => '02', 'title' => 'Welcome-box для нових співробітників', 'text' => 'Онбординг, мерч + шоколад', 'image' => 'img:occ-welcome', 'reason' => 'Welcome-box', 'accent' => 0 ],
					[ 'num' => '03', 'title' => 'Клієнтам і партнерам', 'text' => 'Подяка, новорічні вітання, утримання', 'image' => 'img:occ-clients', 'reason' => 'Клієнтам', 'accent' => 0 ],
					[ 'num' => '04', 'title' => 'VIP і закордонним партнерам', 'text' => 'Преміальні колекції, англомовна листівка', 'image' => 'img:occ-vip', 'reason' => 'Клієнтам', 'accent' => 0 ],
					[ 'num' => '05', 'title' => 'Івенти та конференції', 'text' => 'Компліменти гостям, брендовані плитки, великі тиражі', 'image' => 'img:occ-events', 'reason' => 'Івент', 'accent' => 0 ],
					[ 'num' => '06 · B2B', 'title' => 'Private label для HoReCa і магазинів', 'text' => 'Шоколад під вашим брендом, регулярні поставки', 'image' => 'img:occ-private', 'reason' => 'Інше', 'accent' => 1 ],
				],
			],
			[
				'acf_fc_layout' => 'cases',
				'show'          => 1,
				'eyebrow'       => 'CASES',
				'title'         => 'Як ми це робили для інших',
				'items'         => [
					$case( 'vidi', 'VIDI', 'Автодилер', [ 'img:case-vidi-1', 'img:case-vidi-2' ] ),
					$case( 'botanic-boutique', 'Botanic Boutique', 'Квіткова мережа', [ 'img:case-botanic' ] ),
					$case( 'radisson-blu', 'Radisson Blu', 'Готель', [ 'img:case-radisson' ] ),
					// placeholders: 5 cards so the slider is visible (desktop shows 3) — replace in the admin
					$case( 'client-4', '[Клієнт]', '[Галузь]', [ 'img:occ-team', 'img:occ-welcome' ] ),
					$case( 'client-5', '[Клієнт]', '[Галузь]', [ 'img:occ-vip' ] ),
				],
				'btn_case'      => 'Отримати прорахунок',
				'btn_more'      => 'Більше кейсів',
				'more_url'      => '',
			],
			[
				'acf_fc_layout' => 'quiz',
				'show'          => 1,
				'eyebrow'       => 'GET YOUR OFFER',
				'title'         => "Підберемо подарунок\nза 1 хвилину",
				'text'          => 'Відповідайте на 4 запитання — менеджер одразу надішле підбірку і прорахунок, без зайвих уточнень.',
				'step1_label'   => 'Привід',
				'step1_q'       => 'Для якого приводу подарунок?',
				'reasons'       => array_map( static fn( $r ) => [ 'label' => $r ], self::REASONS ),
				'step2_label'   => 'Кількість і бюджет',
				'step2_q'       => 'Скільки подарунків і який бюджет?',
				'qty_label'     => 'Кількість, шт',
				'qty'           => array_map( static fn( $r ) => [ 'label' => $r ], self::QTY ),
				'budget_label'  => 'Бюджет на подарунок, грн',
				'budget'        => array_map( static fn( $r ) => [ 'label' => $r ], self::BUDGET ),
				'step3_label'   => 'Деталі',
				'step3_q'       => 'Деталі замовлення',
				'date_label'    => 'Дата, до якої потрібно',
				'branding_label'=> 'Брендування',
				'branding'      => [ [ 'label' => 'Так' ], [ 'label' => 'Ні' ] ],
				'delivery_label'=> 'Доставка',
				'delivery'      => [ [ 'label' => 'В офіс' ], [ 'label' => 'Адресно за списком' ] ],
				'file_label'    => 'Завантажити лого (необов\'язково)',
				'step4_label'   => 'Контакти',
				'step4_q'       => 'Куди надіслати підбірку?',
				'name_label'    => 'Ім\'я',
				'company_label' => 'Компанія',
				'phone_label'   => 'Телефон',
				'messenger_label'=> 'Зручний месенджер',
				'btn_next'      => 'Далі',
				'btn_back'      => 'Назад',
				'btn_submit'    => 'Отримати підбірку і прорахунок',
			],
			[
				'acf_fc_layout' => 'how',
				'show'          => 1,
				'eyebrow'       => 'HOW WE WORK',
				'title'         => 'Як ми працюємо',
				'steps'         => self::steps(),
				'note'          => '*Терміни — реальні, з урахуванням сезонного завантаження.',
			],
			[
				'acf_fc_layout' => 'why',
				'show'          => 1,
				'eyebrow'       => 'WHY US',
				'title'         => 'Чому Candy Buffet',
				'items'         => [
					[ 'icon' => 'factory', 'title' => 'Власне виробництво в Києві', 'text' => 'Контроль якості і термінів.' ],
					[ 'icon' => 'candy', 'title' => 'Шоколад ручної роботи', 'text' => 'Преміальний шоколад, натуральні барвники та дизайн, що перетворює кожну цукерку на справжній артоб\'єкт.' ],
					[ 'icon' => 'star', 'title' => 'Гнучкість', 'text' => "Нестандартні форми, смаки, кастомні колекції під~бренд." ],
				],
				'poster'        => 'img:video-poster',
				'video_file'    => '',
				'video_url'     => '',
				'video_title'   => 'Відео з цеху',
				'video_caption' => '60 секунд · як народжується ваш подарунок',
			],
			[
				'acf_fc_layout' => 'reviews',
				'show'          => 1,
				'eyebrow'       => 'REVIEWS',
				'title'         => 'Що кажуть клієнти',
				'rating'        => '4.8',
				'rating_text'   => 'рейтинг у Google · читати відгуки',
				'items'         => [ $review( 'IT' ), $review( 'Банк' ), $review( 'Фарма' ) ],
				'btn_more'      => 'Більше відгуків',
				'more_url'      => '',
			],
			[
				'acf_fc_layout' => 'sample',
				'show'          => 1,
				'eyebrow'       => 'TASTE FIRST',
				'title'         => "Замовте дегустаційний\nнабір для погодження\nз командою",
				'items'         => [
					[ 'icon' => 'gift', 'text' => 'Безкоштовно — від тиражу 50~шт' ],
					[ 'icon' => 'truck', 'text' => 'Доставка семпла за 1–2~дні' ],
				],
				'btn'           => 'Замовити семпл-бокс',
				'image'         => 'img:sample',
			],
			[
				'acf_fc_layout' => 'terms',
				'show'          => 1,
				'eyebrow'       => 'TERMS',
				'title'         => 'Умови співпраці',
				'columns'       => [
					[ 'icon' => 'doc', 'title' => 'Оплата', 'items' => [
						[ 'text' => 'Безготівковий розрахунок', 'url' => '' ],
						[ 'text' => 'Рахунок-фактура', 'url' => '' ],
						[ 'text' => 'Договір', 'url' => '' ],
						[ 'text' => 'Акт / видаткова накладна', 'url' => '' ],
					], 'badge' => 'Передоплата <b>50%</b>' ],
					[ 'icon' => 'shield', 'title' => 'Гарантії', 'items' => [
						[ 'text' => 'Фіксована ціна після погодження', 'url' => '' ],
						[ 'text' => 'Дотримання дедлайну', 'url' => '' ],
						[ 'text' => 'Заміна пошкоджених замовлень при доставці', 'url' => '' ],
						[ 'text' => 'Фото-звіт перед відправкою', 'url' => '' ],
					], 'badge' => '' ],
					[ 'icon' => 'truck', 'title' => 'Доставка', 'items' => [
						[ 'text' => 'Кур\'єрське таксі', 'url' => '' ],
						[ 'text' => 'Нова Пошта по Україні', 'url' => '' ],
						[ 'text' => 'Самовивіз, м.~Київ', 'url' => '{maps}' ],
					], 'badge' => '' ],
				],
			],
			[
				'acf_fc_layout' => 'faq',
				'show'          => 1,
				'eyebrow'       => 'FAQ',
				'title'         => 'Часті запитання',
				'text'          => "Не знайшли відповідь? Напишіть нам~— [d]ми завжди раді допомогти.",
				'btn'           => 'Поставити запитання',
				'items'         => [
					$faq( 'Який мінімальний тираж?', 'Брендовані набори — від 20 шт. Для меншої кількості підберемо готові набори з колекції з листівкою.' ),
					$faq( 'Чи можна нанести логотип? Які вимоги до макета?' ),
					$faq( 'За скільки днів ви виготовите замовлення?' ),
					$faq( 'Чи можна скомбінувати різні набори в одному замовленні?' ),
					$faq( 'Як зберігається шоколад і який термін придатності? Чи не розтане при доставці?' ),
					$faq( 'Чи працюєте за договором і безготівкою?' ),
					$faq( 'Чи є варіанти без цукру / веганські / для алергіків?' ),
					$faq( 'Чи можна додати мерч, листівки, інші подарунки в набір?' ),
					$faq( 'Чи можна доставити подарунки адресно за списком?' ),
					$faq( 'Чи можна спершу спробувати шоколад перед замовленням?' ),
					$faq( 'Чи можете ви зробити шоколад індивідуальної форми?' ),
					$faq( 'Чи можна замовити шоколад під нашим брендом для продажу?' ),
				],
			],
			[
				'acf_fc_layout' => 'manager',
				'show'          => 1,
				'eyebrow'       => 'YOUR PERSONAL MANAGER',
				'title'         => "Сформуємо замовлення\nпід ваш запит",
				'photo'         => '',
				'name'          => '[Ім\'я Прізвище]',
				'position'      => 'Менеджер корпоративних замовлень',
				'quote'         => 'Я — [ім\'я], працюю з корпоративними клієнтами. Допоможу сформувати замовлення під Ваш запит.',
				'form_title'    => 'Залиште заявку',
				'form_text'     => 'Надішлемо каталог і зв\'яжемося в робочий час.',
				'name_label'    => 'Ім\'я',
				'phone_label'   => 'Телефон',
				'qty_label'     => 'Кількість подарунків',
				'budget_label'  => 'Бюджет на подарунок',
				'comment_label' => 'Коментар',
				'btn'           => 'Отримати каталог',
				'privacy'       => 'Натискаючи кнопку, ви погоджуєтесь з <a href="{privacy}">політикою конфіденційності</a>.',
			],
		];
	}
}
