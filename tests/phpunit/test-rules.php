<?php
/**
 * Tests for custom IP and email rules.
 *
 * @package Simple_Honeypot_CF7
 */

use SimpleHoneypotCF7\Rules\Rules;

/**
 * Rule parsing and matching test cases.
 */
class Test_Rules extends WP_UnitTestCase {

	/**
	 * Test rule parsing normalizes comments, repeated wildcards, and bare email domains.
	 */
	public function test_parse_normalizes_rules_and_ignores_comments_and_invalid_lines() {
		$parsed = Rules::parse( "# note\n192.0.2.*\n@example.test\nnot a rule\n" );

		$this->assertSame(
			array(
				array(
					'type'    => 'ip',
					'pattern' => '192.0.2.*',
					'label'   => '192.0.2.*',
				),
				array(
					'type'    => 'email',
					'pattern' => '*@example.test',
					'label'   => '*@example.test',
				),
			),
			$parsed
		);
	}

	/**
	 * Test exact and wildcard IPv4 rules create a spam reason only when matched.
	 */
	public function test_ip_rules_match_exact_and_wildcard_addresses() {
		$settings = array(
			'custom_rules_enabled' => 1,
			'custom_rules'         => "192.0.2.10\n198.51.100.*",
		);

		$this->assertCount( 1, Rules::check( $settings, array(), '192.0.2.10' ) );
		$this->assertCount( 1, Rules::check( $settings, array(), '198.51.100.23' ) );
		$this->assertSame( array(), Rules::check( $settings, array(), '203.0.113.4' ) );
	}

	/**
	 * Test IPv4 and IPv6 CIDR matching.
	 */
	public function test_cidr_rules_match_only_addresses_in_the_network() {
		$settings = array(
			'custom_rules_enabled' => 1,
			'custom_rules'         => "192.0.2.0/24\n2001:db8::/32",
		);

		$this->assertCount( 1, Rules::check( $settings, array(), '192.0.2.99' ) );
		$this->assertCount( 1, Rules::check( $settings, array(), '2001:db8:1::5' ) );
		$this->assertSame( array(), Rules::check( $settings, array(), '192.0.3.1' ) );
		$this->assertSame( array(), Rules::check( $settings, array(), 'not-an-ip' ) );
	}

	/**
	 * Test email matching uses known CF7 email fields and case-insensitive wildcards.
	 */
	public function test_email_rules_match_email_values() {
		$settings = array(
			'custom_rules_enabled' => 1,
			'custom_rules'         => '*@blocked.example',
		);

		$matched = Rules::check( $settings, array( 'email' => 'User@Blocked.Example' ), '', array( 'email' ) );

		$this->assertCount( 1, $matched );
		$this->assertSame( 'custom_rule_email', $matched[0]['type'] );
		$this->assertSame( array(), Rules::check( $settings, array( 'email' => 'user@allowed.example' ), '', array( 'email' ) ) );
	}

	/**
	 * Test disabled rules never block a request.
	 */
	public function test_disabled_rules_return_no_reasons() {
		$this->assertSame(
			array(),
			Rules::check(
				array(
					'custom_rules_enabled' => 0,
					'custom_rules'         => '192.0.2.10',
				),
				array(),
				'192.0.2.10'
			)
		);
	}
}
