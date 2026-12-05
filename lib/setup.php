<?php

namespace Roots\Sage\Setup;

use Roots\Sage\Assets;

/**
 * Theme setup
 */
function setup()
{
    // Enable features from Soil when plugin is activated
    // https://roots.io/plugins/soil/
    add_theme_support('soil-clean-up');
    add_theme_support('soil-nav-walker');
    add_theme_support('soil-nice-search');
    add_theme_support('soil-jquery-cdn');
    add_theme_support('soil-relative-urls');

    // Make theme available for translation
    // Community translations can be found at https://github.com/roots/sage-translations
    load_theme_textdomain('candybuffet', get_template_directory() . '/lang');

    // Enable plugins to manage the document title
    // http://codex.wordpress.org/Function_Reference/add_theme_support#Title_Tag
    add_theme_support('title-tag');

    // Register wp_nav_menu() menus
    // http://codex.wordpress.org/Function_Reference/register_nav_menus
    register_nav_menus([
        'top_navigation' => 'Верхнее меню',
        'primary_navigation' => 'Основное меню',
        'footer_navigation' => 'Меню в футере'
    ]);

    // Enable post thumbnails
    // http://codex.wordpress.org/Post_Thumbnails
    // http://codex.wordpress.org/Function_Reference/set_post_thumbnail_size
    // http://codex.wordpress.org/Function_Reference/add_image_size
    add_theme_support('post-thumbnails');

    // Enable post formats
    // http://codex.wordpress.org/Post_Formats
    //add_theme_support( 'post-formats', [ 'aside', 'gallery', 'link', 'image', 'quote', 'video', 'audio' ] );

    // Enable HTML5 markup support
    // http://codex.wordpress.org/Function_Reference/add_theme_support#HTML5
    //add_theme_support( 'html5', [ 'caption', 'comment-form', 'comment-list', 'gallery', 'search-form' ] );

    add_image_size('big-square', 900, 900, true);
    add_image_size('news-archive', 470, 350, true);
    add_image_size('product-height', 500, 580, true);
}

add_action('after_setup_theme', __NAMESPACE__ . '\\setup');

/**
 * Register sidebars
 */
function widgets_init()
{
    register_sidebar([
        'name' => __('Footer', 'sage'),
        'id' => 'sidebar-footer',
        'before_widget' => '<section class="widget %1$s %2$s">',
        'after_widget' => '</section>',
        'before_title' => '<h3>',
        'after_title' => '</h3>'
    ]);

}

add_action('widgets_init', __NAMESPACE__ . '\\widgets_init');

/**
 * Determine which pages should NOT display the sidebar
 */
function display_sidebar()
{
    static $display;

    isset($display) || $display = !in_array(true, [
        // The sidebar will NOT be displayed if ANY of the following return true.
        // @link https://codex.wordpress.org/Conditional_Tags
        is_404(),
        is_front_page(),
        is_page_template('template-custom.php'),
    ]);

    return apply_filters('sage/display_sidebar', $display);
}

/**
 * Theme assets
 */
function assets() {
  wp_enqueue_style( 'cb/fonts', 'https://fonts.googleapis.com/css?family=Montserrat:400,500|Oswald:400,500&subset=cyrillic&display=swap', [], null );

  wp_enqueue_style( 'sage/main', Assets\asset_path( 'styles/main.css' ) );

  wp_enqueue_style(
    'sage/custom',
    get_template_directory_uri() . '/dist/styles/custom.css',
    ['sage/main'],
    filemtime(get_template_directory() . '/dist/styles/custom.css')
  );

  wp_enqueue_script( 'sage/main', Assets\asset_path( 'scripts/main.js' ), [ 'jquery' ], null, true );
  wp_enqueue_script( 'sage/static', Assets\asset_path( 'scripts/static.js' ), [ 'jquery' ], null, true );

  wp_localize_script( 'sage/main', 'settings', [
    'theme_uri' => get_template_directory_uri() . '/dist/images/',
    'ajaxurl'   => admin_url( 'admin-ajax.php' ),
  ] );
}

add_action('wp_enqueue_scripts', __NAMESPACE__ . '\\assets', 100);
