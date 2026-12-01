<?php
/**
 * Tests for settings schema normalization.
 *
 * @package Simple_Honeypot_CF7
 */

use SimpleHoneypotCF7\Settings_Schema;

/**
 * Settings schema test cases.
 */
class Test_Settings_Schema extends WP_UnitTestCase {

	/**
	 * Test schema defaults provide every declared setting.
	 */
	public function test_defaults_match_schema_keys() {
		$schema   = Settings_Schema::setting_schema();
		$defaults = Settings_Schema::default_settings();

		$this->assertSame( array_keys( $schema ), array_keys( $defaults ) );

		foreach ( $schema as $key => $descriptor ) {
			$this->assertSame( $descriptor['default'], $defaults[ $key ] );
		}
	}

	/**
	 * Test leading-zero whole numbers normalize to integers.
	 */
	public function test_normalizes_leading_zero_integer_values() {
		$settings                     = Settings_Schema::default_settings();
		$settings['max_age_minutes']  = '020';
		$settings['min_time_seconds'] = '004';

		$normalized = Settings_Schema::normalize_settings( $settings );

		$this->assertSame( 20, $normalized['max_age_minutes'] );
		$this->assertSame( 4, $normalized['min_time_seconds'] );
	}

	/**
	 * Test invalid, out-of-range, and off-step integers use schema defaults.
	 *
	 * @dataProvider invalid_integer_values
	 *
	 * @param mixed $value Invalid value.
	 */
	public function test_invalid_integer_values_fall_back_to_default( $value ) {
		$descriptor = Settings_Schema::setting_schema()['max_age_minutes'];

		$this->assertSame( 15, Settings_Schema::validate_typed_value( $value, $descriptor ) );
	}

	/**
	 * Data provider for invalid integer settings.
	 *
	 * @return array
	 */
	public function invalid_integer_values() {
		return array(
			'below minimum' => array( '5' ),
			'above maximum' => array( '65' ),
			'off step'      => array( '12' ),
			'float'         => array( '15.0' ),
			'scientific'    => array( '1.5e1' ),
			'array'         => array( array( 15 ) ),
		);
	}

	/**
	 * Test minimum submission time is clamped to the configured token age.
	 */
	public function test_minimum_time_is_clamped_to_token_lifetime() {
		$settings                     = Settings_Schema::default_settings();
		$settings['max_age_minutes']  = 10;
		$settings['min_time_seconds'] = 3600;

		$normalized = Settings_Schema::normalize_settings( $settings );

		$this->assertSame( 600, $normalized['min_time_seconds'] );
	}

	/**
	 * Test disabled IP lookup accepts an empty URL and enabled lookup restores its default.
	 */
	public function test_ip_lookup_url_obeys_enabled_setting() {
		$settings                      = Settings_Schema::default_settings();
		$settings['ip_lookup_url']     = '';
		$settings['ip_lookup_enabled'] = 0;

		$disabled = Settings_Schema::sanitize_global( $settings );
		$this->assertSame( '', $disabled['ip_lookup_url'] );

		$settings['ip_lookup_enabled'] = 1;
		$enabled                       = Settings_Schema::sanitize_global( $settings );

		$this->assertSame( 'https://www.abuseipdb.com/check/%ip%', $enabled['ip_lookup_url'] );
	}
}
