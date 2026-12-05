<?php

defined( 'ABSPATH' ) || exit;

/** Used until the field is saved in the admin (the container the site had before). */
const CB_GTM_DEFAULT = 'GTM-5S6B9CC3';

function cb_gtm_id(): string {
	static $id = null;
	if ( $id === null ) {
		$raw = get_option( 'options_gtm_id', false );
		$raw = $raw === false ? CB_GTM_DEFAULT : (string) $raw;
		$raw = strtoupper( trim( $raw ) );
		$id  = preg_match( '~^GTM-[A-Z0-9]{4,12}$~', $raw ) ? $raw : '';
	}

	return $id;
}

add_action( 'wp_head', function () {
	$id = cb_gtm_id();
	if ( $id === '' ) {
		return;
	}
	?>
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','<?= esc_js( $id ) ?>');</script>
<!-- End Google Tag Manager -->
	<?php
}, 1 );

add_action( 'wp_body_open', function () {
	$id = cb_gtm_id();
	if ( $id === '' ) {
		return;
	}
	?>
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?= esc_attr( $id ) ?>"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
	<?php
}, 1 );
