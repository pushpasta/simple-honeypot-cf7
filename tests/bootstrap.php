<?php
/**
 * PHPUnit bootstrap for the WordPress test suite.
 *
 * @package Simple_Honeypot_CF7
 */

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

$tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! $tests_dir ) {
	$tests_dir = getenv( 'WP_PHPUNIT__DIR' );
}

if ( ! $tests_dir || ! is_readable( $tests_dir . '/includes/functions.php' ) ) {
	echo "WordPress test library not found. Install the Composer dependencies first.\n";
	exit( 1 );
}

require_once $tests_dir . '/includes/functions.php';

/**
 * Load this plugin into the WordPress test installation.
 *
 * @return void
 */
function shp4cf7_manually_load_plugin() {
	$contact_form_7 = getenv( 'CF7_PLUGIN_FILE' );

	if ( ! $contact_form_7 || ! is_readable( $contact_form_7 ) ) {
		echo "Contact Form 7 test plugin was not found. Set CF7_PLUGIN_FILE.\n";
		exit( 1 );
	}

	require_once $contact_form_7;
	require dirname( __DIR__ ) . '/simple-honeypot-cf7.php';
}

tests_add_filter( 'muplugins_loaded', 'shp4cf7_manually_load_plugin' );

require $tests_dir . '/includes/bootstrap.php';
