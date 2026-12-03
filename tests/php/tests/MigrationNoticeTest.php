<?php
/**
 * Legacy-migration notice tests.
 *
 * Covers `check_for_upgrade()` and `admin_notice_import()`: when legacy
 * district URLs exist, the migration info notice is shown; when they do
 * not, the version option is bumped silently.
 *
 * @package interactive-polish-map
 */

use PHPUnit\Framework\TestCase;

class MigrationNoticeTest extends TestCase {

	/**
	 * Plugin instance.
	 *
	 * @var iworks_interactive_polish_map
	 */
	private $plugin;

	/**
	 * Legacy province keys, exactly as defined in the plugin.
	 *
	 * @var array
	 */
	private $legacy = array(
		'lower-silesia'     => 'dolnoslaskie',
		'kuyavia-pomerania' => 'kujawsko_pomorskie',
		'lublin'            => 'lubelskie',
		'lubusz'            => 'lubuskie',
		'lodzkie'           => 'lodzkie',
		'lesser-poland'     => 'malopolskie',
		'masovia'           => 'mazowieckie',
		'opole'             => 'opolskie',
		'subcarpathia'      => 'podkarpackie',
		'podlaskie'         => 'podlaskie',
		'pomerania'         => 'pomorskie',
		'swietokrzyskie'    => 'slaskie',
		'silesia'           => 'swietokrzyskie',
		'warmia-masuria'    => 'warminsko_mazurskie',
		'greater-poland'    => 'wielkopolskie',
		'west-pomerania'    => 'zachodniopomorskie',
	);

	protected function setUp(): void {
		$GLOBALS['test_options'] = array();
		$GLOBALS['test_actions'] = array();
		$this->plugin            = new iworks_interactive_polish_map();
	}

	/**
	 * Fill the same legacy data programmatically: one URL option per
	 * province, like the pre-2.0 settings did.
	 */
	private function fill_legacy_data() {
		foreach ( $this->legacy as $key => $name ) {
			update_option( 'ipm_districts_' . $name, sprintf( 'https://example.com/%s', $name ) );
		}
	}

	public function test_migration_notice_is_shown_when_legacy_data_exists() {
		$this->fill_legacy_data();
		$this->plugin->check_for_upgrade();
		$this->assertArrayHasKey(
			'admin_notices',
			$GLOBALS['test_actions'],
			'Legacy data present but no admin_notices hook was registered.'
		);
		$this->assertContains(
			array( $this->plugin, 'admin_notice_import' ),
			$GLOBALS['test_actions']['admin_notices'],
			'The registered notice callback is not admin_notice_import().'
		);
	}

	public function test_migration_notice_html_contains_info_and_import_link() {
		$this->fill_legacy_data();
		ob_start();
		$this->plugin->admin_notice_import();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'notice notice-info', $html );
		$this->assertStringContainsString(
			'There is legacy configuration, which can be imported in new format.',
			$html
		);
		$this->assertStringContainsString( 'import=legacy', $html );
		$this->assertStringContainsString( '_wpnonce=testnonce', $html );
		$this->assertStringContainsString( 'themes.php', $html );
	}

	public function test_no_notice_and_version_bump_when_no_legacy_data() {
		$this->plugin->check_for_upgrade();
		$this->assertArrayNotHasKey(
			'admin_notices',
			$GLOBALS['test_actions'],
			'Notice registered although no legacy data exists.'
		);
		$this->assertSame(
			'20210819',
			(string) $GLOBALS['test_options']['ipm_version'],
			'Schema version option was not bumped.'
		);
	}

	public function test_notice_not_shown_when_version_already_current() {
		$this->fill_legacy_data();
		update_option( 'ipm_version', 20210819 );
		$this->plugin->check_for_upgrade();
		$this->assertArrayNotHasKey(
			'admin_notices',
			$GLOBALS['test_actions'],
			'Notice registered although schema version is current.'
		);
	}

	public function test_notice_shown_when_at_least_one_legacy_url_exists() {
		// only one province configured — still migrates
		update_option( 'ipm_districts_dolnoslaskie', 'https://example.com/dolnoslaskie' );
		$this->plugin->check_for_upgrade();
		$this->assertArrayHasKey( 'admin_notices', $GLOBALS['test_actions'] );
	}
}
