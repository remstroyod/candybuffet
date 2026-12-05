<?php
/**
 * Corporate landing «Корпоративні подарунки» — files of the landing (registered in lib/landings.php).
 */

defined( 'ABSPATH' ) || exit;

foreach ( [ 'Defaults', 'Icons', 'Text', 'Settings', 'Fields', 'View', 'Placeholders', 'CorporateLanding' ] as $cbl_file ) {
	require_once __DIR__ . '/' . $cbl_file . '.php';
}
unset( $cbl_file );
