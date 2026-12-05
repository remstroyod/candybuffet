<?php
/**
 * Corporate landing header: the site header (burger, logo, phone, cart) with the landing anchor menu.
 * Sticky on scroll; menu items of disabled blocks are hidden (View::menu()).
 */
use Roots\Sage\Assets;
use CandyBuffet\Landings\Corporate\Contacts;
use CandyBuffet\Landings\Corporate\Icons;
use CandyBuffet\Landings\Corporate\View;
use CandyBuffet\Landings\Corporate\Settings;
?>

<header class="header cbl-header" data-cbl-header>
	<?php do_action( 'cbbf_header_bar' ); ?>
	<div class="container">
		<div class="header__inner">
			<div class="header__content">
				<?= str_replace( [ 'custom-logo-link', 'custom-logo' ], [ 'header__logo', 'header__logo-image' ], get_custom_logo() ) ?>
				<ul class="header__submenu cbl-header__menu">
					<?php foreach ( View::menu() as $item ) : ?>
						<li class="menu-item"><a href="<?= esc_attr( $item['href'] ) ?>" data-cbl-anchor><?= esc_html( $item['label'] ) ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
			<div class="header__aside">
				<div class="header__contacts">
					<div class="header__contacts-row">
						<a class="header__contacts-link"<?= Contacts::attrs( 'phone' ) ?>><?= esc_html( Settings::text( 'phone' ) ) ?></a>
					</div>
					<div class="header__contacts-row">
						<div class="header__contacts-text"><?= esc_html( Settings::text( 'hours' ) ) ?></div>
					</div>
				</div>
				<a class="cbl-header__call" aria-label="Зателефонувати"<?= Contacts::attrs( 'phone' ) ?>><?= Icons::svg( 'phone', '', 22 ) ?></a>
				<div class="header__cart">
					<a href="/cart/" class="header__cart-link">
						<img src="<?= Assets\asset_path( 'images/cart-icon.svg' ) ?>" alt="" width="21" class="header__cart-icon">
						<span class="header__cart-count simplebasket__cart-count"></span>
					</a>
				</div>
			</div>
		</div>
		<div class="header__overlay"></div>
		<div class="header__toggle">
			<div class="header__toggle-icon"></div>
		</div>
		<nav class="header__menu">
			<h3 class="sr-only">Головне меню</h3>
			<?php wp_nav_menu( [ 'theme_location' => 'primary_navigation', 'container' => false, 'menu_class' => 'header__menu-list' ] ); ?>
		</nav>
	</div>
</header>
