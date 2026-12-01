<?php
/**
 * WordPress test database configuration.
 *
 * @package Simple_Honeypot_CF7
 */

$db_name     = getenv( 'WP_TEST_DB_NAME' );
$db_user     = getenv( 'WP_TEST_DB_USER' );
$db_password = getenv( 'WP_TEST_DB_PASSWORD' );
$db_host     = getenv( 'WP_TEST_DB_HOST' );

define( 'DB_NAME', false !== $db_name ? $db_name : 'wordpress_test' );
define( 'DB_USER', false !== $db_user ? $db_user : 'root' );
define( 'DB_PASSWORD', false !== $db_password ? $db_password : 'root' );
define( 'DB_HOST', false !== $db_host ? $db_host : '127.0.0.1' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

// WordPress test bootstrap reads this variable from the config scope.
// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
$table_prefix = 'wptests_';

define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'Simple Honeypot CF7 Tests' );
define( 'WP_PHP_BINARY', PHP_BINARY );
define( 'WP_PHPUNIT__TESTS_CONFIG', __FILE__ );
define( 'WP_DEBUG', true );

$wordpress_dir = getenv( 'WP_TEST_WORDPRESS_DIR' );

if ( ! $wordpress_dir ) {
	echo "Set WP_TEST_WORDPRESS_DIR to the downloaded WordPress directory.\n";
	exit( 1 );
}

define( 'ABSPATH', rtrim( $wordpress_dir, '/\\' ) . DIRECTORY_SEPARATOR );
