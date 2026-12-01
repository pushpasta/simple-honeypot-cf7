<?php
/**
 * Tests for signed form tokens and proof-of-work validation.
 *
 * @package Simple_Honeypot_CF7
 */

use SimpleHoneypotCF7\Frontend\Token;

/**
 * Token validation test cases.
 */
class Test_Token extends WP_UnitTestCase {

	/**
	 * Test token generation encrypts the same payload with a fresh IV.
	 */
	public function test_generated_tokens_use_fresh_random_ciphertext() {
		$first  = Token::generate_form_token( 42, array( 'text-12345' ), 900 );
		$second = Token::generate_form_token( 42, array( 'text-12345' ), 900 );

		$this->assertNotSame( '', $first );
		$this->assertNotSame( $first, $second );
		$this->assertSame( '2', explode( '.', $first )[0] );
	}

	/**
	 * Test a generated token validates to its original form data.
	 */
	public function test_generated_token_validates_for_its_form() {
		$token = Token::generate_form_token( 42, array( 'text-12345', 'email-67890' ), 900 );
		$data  = Token::validate_form_token( $token, 42 );

		$this->assertSame( 42, $data['form_id'] );
		$this->assertSame( array( 'text-12345', 'email-67890' ), $data['dynamic_names'] );
		$this->assertSame( 900, $data['max_age'] );
		$this->assertSame( array(), Token::validate_form_token( $token, 43 ) );
	}

	/**
	 * Test changing the signed token payload invalidates it.
	 */
	public function test_tampered_token_is_rejected() {
		$token = Token::generate_form_token( 42, array( 'text-12345' ), 900 );
		$token = substr( $token, 0, -1 ) . ( 'a' === substr( $token, -1 ) ? 'b' : 'a' );

		$this->assertSame( array(), Token::validate_form_token( $token, 42 ) );
	}

	/**
	 * Test legacy encrypted tokens remain valid during their lifetime.
	 */
	public function test_valid_legacy_token_remains_supported() {
		$token = $this->create_legacy_token( time(), 900 );
		$data  = Token::validate_form_token( $token, 42 );

		$this->assertSame( 42, $data['form_id'] );
		$this->assertSame( array( 'text-12345' ), $data['dynamic_names'] );
	}

	/**
	 * Test expired tokens are rejected even when correctly signed.
	 */
	public function test_expired_legacy_token_is_rejected() {
		$token = $this->create_legacy_token( time() - 120, 60 );

		$this->assertSame( array(), Token::validate_form_token( $token, 42 ) );
	}

	/**
	 * Test a consumed token cannot be replayed.
	 */
	public function test_consumed_token_is_marked_and_replayable_only_once() {
		$token = Token::generate_form_token( 42, array( 'text-12345' ), 900 );

		$this->assertFalse( Token::is_consumed( $token ) );
		Token::consume( $token, 900 );
		$this->assertTrue( Token::is_consumed( $token ) );
	}

	/**
	 * Test consumed tokens from the legacy transient-key format remain blocked.
	 */
	public function test_legacy_consumed_token_key_prevents_replay() {
		$token = Token::generate_form_token( 42, array( 'text-12345' ), 900 );
		set_transient( Token::CONSUMED_TRANSIENT_PREFIX . wp_hash( $token ), 1, 900 );

		$this->assertTrue( Token::is_consumed( $token ) );

		delete_transient( Token::CONSUMED_TRANSIENT_PREFIX . wp_hash( $token ) );
	}

	/**
	 * Test rate limit slots enforce the exact limit and decrement after use.
	 */
	public function test_rate_limit_reserves_only_available_slots() {
		$ip  = '192.0.2.123';
		$key = Token::RATE_LIMIT_OPTION_PREFIX . sha1( $ip );
		delete_transient( $key );

		$this->assertTrue( Token::reserve_rate_limit( $ip, 2 ) );
		$this->assertTrue( Token::reserve_rate_limit( $ip, 2 ) );
		$this->assertFalse( Token::reserve_rate_limit( $ip, 2 ) );

		Token::decrement_rate_limit( $ip );
		$this->assertTrue( Token::reserve_rate_limit( $ip, 2 ) );

		delete_transient( $key );
	}

	/**
	 * Test a valid signed proof-of-work answer and tampered challenge.
	 */
	public function test_proof_of_work_answer_and_signature_are_verified() {
		$challenge = Token::pow_challenge( 42, array( 'pow_complexity' => 5 ) );
		$answer    = $this->find_pow_answer( $challenge, 5 );

		$this->assertTrue( Token::verify_pow( $challenge, $answer, 42 ) );
		$this->assertFalse( Token::verify_pow( $challenge, $answer, 43 ) );
		$this->assertFalse( Token::verify_pow( $challenge . 'x', $answer, 42 ) );
	}

	/**
	 * Find a valid low-complexity PoW answer for a deterministic test challenge.
	 *
	 * @param string $challenge Challenge string.
	 * @param int    $complexity Required leading zero bits.
	 * @return string
	 */
	private function find_pow_answer( $challenge, $complexity ) {
		for ( $answer = 0; $answer < 100000; $answer++ ) {
			$hash = hash( 'sha256', $challenge . '.' . $answer );

			if ( $this->leading_zero_bits( $hash ) >= $complexity ) {
				return (string) $answer;
			}
		}

		$this->fail( 'Could not find a proof-of-work answer within the search limit.' );
	}

	/**
	 * Create a token using the previous fixed-IV token format.
	 *
	 * @param int $created_at Token creation timestamp.
	 * @param int $max_age    Token lifetime in seconds.
	 * @return string
	 */
	private function create_legacy_token( $created_at, $max_age ) {
		$payload   = implode( '.', array( $created_at, 42, 'text-12345', $max_age ) );
		$key       = substr( wp_hash( wp_salt( 'auth' ), 'auth' ), 0, 16 );
		$iv        = substr( wp_hash( $key . '|iv' ), 0, 16 );
		$encrypted = openssl_encrypt( $payload, 'aes-128-ctr', $key, OPENSSL_RAW_DATA, $iv );
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Reproduces the legacy token wire format in this test.
		$encoded   = rtrim( base64_encode( $encrypted ), '=' );
		$signature = wp_hash( Token::SIGN_PREFIX . $payload );

		return $encoded . '.' . $signature;
	}

	/**
	 * Count leading zero bits in a hexadecimal SHA-256 value.
	 *
	 * @param string $hash Hexadecimal hash.
	 * @return int
	 */
	private function leading_zero_bits( $hash ) {
		$bits = 0;

		foreach ( str_split( $hash ) as $nibble ) {
			$value = hexdec( $nibble );

			if ( 0 === $value ) {
				$bits += 4;
				continue;
			}

			while ( 0 === ( $value & 8 ) ) {
				++$bits;
				$value <<= 1;
			}

			return $bits;
		}

		return $bits;
	}
}
