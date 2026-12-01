<?php
/**
 * Tests for spam event storage and aggregation.
 *
 * @package Simple_Honeypot_CF7
 */

use SimpleHoneypotCF7\Reporting\Event_Logger;

/**
 * Event logger integration tests.
 */
class Test_Event_Logger extends WP_UnitTestCase {

	/**
	 * Ensure the custom table exists and each test starts with an empty log.
	 */
	public function set_up() {
		parent::set_up();
		Event_Logger::create_table();
		Event_Logger::delete_all();
	}

	/**
	 * Test inserted events are returned and aggregated with expected values.
	 */
	public function test_insert_recent_and_aggregate_event_data() {
		$reasons = array(
			array(
				'type'    => 'honeypot_filled',
				'message' => 'Hidden field was filled.',
				'field'   => 'contact_name',
				'value'   => 'bot value',
			),
		);

		$event_id = Event_Logger::insert( 42, 'Contact form', '192.0.2.12', 'Test agent', $reasons );

		$this->assertGreaterThan( 0, $event_id );
		$this->assertSame( 1, Event_Logger::count() );

		$events = Event_Logger::get_recent( 10 );
		$this->assertCount( 1, $events );
		$this->assertSame( 42, $events[0]['form_id'] );
		$this->assertSame( 'Contact form', $events[0]['form_title'] );
		$this->assertSame( '192.0.2.12', $events[0]['ip'] );
		$this->assertSame( 'honeypot_filled', $events[0]['reasons'][0]['type'] );

		$summary = Event_Logger::aggregate_summary();
		$this->assertSame( 1, $summary['total'] );
		$this->assertSame( 1, $summary['reasons']['honeypot_filled'] );
		$this->assertSame( 1, $summary['forms'][42]['total'] );
		$this->assertSame( 1, $summary['by_ip']['192.0.2.12'] );
		$this->assertSame( 1, $summary['by_period']['today'] );
	}

	/**
	 * Test age-based purge removes old rows and retains recent events.
	 */
	public function test_purge_aged_events_removes_only_rows_before_cutoff() {
		global $wpdb;

		$recent_id = Event_Logger::insert( 42, 'Recent', '192.0.2.1', '', array() );
		$wpdb->insert(
			$wpdb->prefix . Event_Logger::TABLE,
			array(
				'form_id'    => 43,
				'form_title' => 'Old',
				'ip'         => '192.0.2.2',
				'user_agent' => '',
				'reasons'    => '[]',
				'time'       => gmdate( 'Y-m-d H:i:s', time() - ( 3 * DAY_IN_SECONDS ) ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s' )
		);

		$this->assertGreaterThan( 0, $recent_id );
		$this->assertSame( 2, Event_Logger::count() );
		$this->assertSame( 1, Event_Logger::purge_aged_events( 1 ) );
		$this->assertSame( 1, Event_Logger::count() );
		$this->assertSame( 'Recent', Event_Logger::get_recent( 1 )[0]['form_title'] );
		$this->assertSame( 1, Event_Logger::get_aggregated_stats()['total'] );
	}
}
