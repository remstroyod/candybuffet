<?php
/**
 * Sage wrapper for the «Дякуємо» page of the corporate landing: the header and footer of the site (as on the home page).
 */
use Roots\Sage\Wrapper;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<?php get_template_part( 'templates/head' ); ?>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?= do_shortcode( '[shfs_body]' ) ?>
<?php
do_action( 'get_header' );
get_template_part( 'templates/header' );
?>
<main class="main cbl" id="cbl-top">
	<?php include Wrapper\template_path(); ?>
</main>
<?php
do_action( 'get_footer' );
get_template_part( 'templates/footer' );
wp_footer();
?>
</body>
</html>
