<?php
/**
 * Tests for Contact Form 7 compatibility detection.
 *
 * @package Simple_Honeypot_CF7
 */

use SimpleHoneypotCF7\Support\Contact_Form_7;

/**
 * Contact Form 7 integration tests.
 */
class Test_Contact_Form_7 extends WP_UnitTestCase {

	/**
	 * Test the CI-installed Contact Form 7 version is loaded and supported.
	 */
	public function test_supported_contact_form_7_is_loaded() {
		$this->assertTrue( defined( 'WPCF7_VERSION' ) );
		$this->assertSame( WPCF7_VERSION, Contact_Form_7::get_version() );
		$this->assertTrue( Contact_Form_7::is_active() );
		$this->assertTrue( Contact_Form_7::has_minimum_version() );
		$this->assertTrue( Contact_Form_7::is_supported() );
	}
}
