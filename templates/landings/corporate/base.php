<?php
/**
 * Sage wrapper of the corporate landing (Registry → sage/wrap_base): own header (anchor menu) or — when
 * «Шапка лендингу з меню-якорями» is off — the site header, pop-ups and floating elements, the site footer.
 */
use Roots\Sage\Wrapper;
use CandyBuffet\Landings\Corporate\View;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<?php get_template_part( 'templates/head' ); ?>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?= do_shortcode( '[shfs_body]' ) ?>
<?php
do_action( 'get_header' );
get_template_part( View::own_header() ? 'templates/landings/corporate/header' : 'templates/header' );
?>
<main class="main cbl" id="cbl-top">
	<?php include Wrapper\template_path(); ?>
</main>
<?php
get_template_part( 'templates/landings/corporate/modals' );
get_template_part( 'templates/landings/corporate/floating' );
do_action( 'get_footer' );
get_template_part( 'templates/footer' );
wp_footer();
?>
</body>
</html>
