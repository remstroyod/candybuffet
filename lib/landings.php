<?php

use CandyBuffet\Landings\Registry;

defined( 'ABSPATH' ) || exit;

foreach ( [ 'Landing', 'Registry', 'Acf', 'Thanks', 'Forms', 'Leads', 'Integrations', 'Admin' ] as $lnd_file ) {
	require_once __DIR__ . '/landings/core/' . $lnd_file . '.php';
}
require_once __DIR__ . '/landings/corporate/bootstrap.php';
unset( $lnd_file );

Registry::add( new CandyBuffet\Landings\Corporate\CorporateLanding() );

Registry::boot();
