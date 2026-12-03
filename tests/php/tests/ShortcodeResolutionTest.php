<?php
/**
 * Tests for the shortcode map resolution and legacy import.
 *
 * Covers `get_map_setting()` (post meta → global option fallback),
 * `convert_legacy_menu_value()`, `get_default_map_id()` and
 * `handle_legacy_import()` (creates Default Map, migrates options,
 * deletes them, bumps the version).
 *
 * @package interactive-polish-map
 */

use PHPUnit\Framework\TestCase;

class ShortcodeResolutionTest extends TestCase {

	/**
	 * Plugin instance.
	 *
	 * @var iworks_interactive_polish_map
	 */
	private $plugin;

	/**
	 * Legacy province mapping, as defined in the plugin.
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
		$GLOBALS['test_options']        = array();
		$GLOBALS['test_post_meta']      = array();
		$GLOBALS['test_posts']          = array();
		$GLOBALS['test_deleted_options'] = array();
		unset( $_GET['import'], $_GET['_wpnonce'] );
		$this->plugin = new iworks_interactive_polish_map();
	}

	private function create_map( $meta = array() ) {
		$id = wp_insert_post(
			array(
				'post_type'   => 'iworks_map',
				'post_status' => 'publish',
				'post_title'  => 'Test map',
			)
		);
		foreach ( $meta as $key => $value ) {
			update_post_meta( $id, $key, $value );
		}
		return $id;
	}

	public function test_setting_falls_back_to_global_option_when_meta_missing() {
		update_option( 'ipm_size', 777 );
		$r = new ReflectionMethod( $this->plugin, 'get_map_setting' );
		$this->assertSame( 777, $r->invoke( $this->plugin, 0, 'size' ) );
	}

	public function test_setting_uses_post_meta_when_set() {
		update_option( 'ipm_size', 777 );
		$post_id = $this->create_map( array( 'ipm_settings_size' => 800 ) );
		$r       = new ReflectionMethod( $this->plugin, 'get_map_setting' );
		$this->assertSame( 800, $r->invoke( $this->plugin, $post_id, 'size' ) );
	}

	public function test_default_map_id_found_and_absent() {
		$this->assertSame( 0, $this->invoke_default_map_id(), 'No default map should resolve to 0.' );
		$this->create_map( array( 'ipm_default_map' => 'yes' ) );
		$this->assertGreaterThan( 0, $this->invoke_default_map_id(), 'Default map post should be found.' );
	}

	private function invoke_default_map_id() {
		$r = new ReflectionMethod( $this->plugin, 'get_default_map_id' );
		return $r->invoke( $this->plugin );
	}

	#[\PHPUnit\Framework\Attributes\DataProvider( 'legacyMenuProvider' )]
	public function test_legacy_menu_conversion( $input, $expected ) {
		$this->assertSame( $expected, $this->plugin->convert_legacy_menu_value( $input ) );
	}

	public static function legacyMenuProvider() {
		return array(
			'ukryta'            => array( 'ukryta', 'hide' ),
			'po_lewej'          => array( 'po_lewej', 'left' ),
			'po_prawej'         => array( 'po_prawej', 'right' ),
			'ponizej'           => array( 'ponizej', 'after' ),
			'dwie kolumny'      => array( 'ponizej dwie_kolumny', 'after-two-columns' ),
			'trzy kolumny'      => array( 'ponizej trzy_kolumny', 'after-three-columns' ),
			'current untouched' => array( 'after', 'after' ),
			'unknown untouched' => array( 'whatever', 'whatever' ),
		);
	}

	public function test_legacy_import_creates_default_map_and_migrates_data() {
		// legacy options
		update_option( 'ipm_type', '500' );
		update_option( 'ipm_menu', 'ponizej' );
		update_option( 'ipm_districts_dolnoslaskie', 'https://example.com/dolny' );
		update_option( 'ipm_districts_mazowieckie', 'javascript:alert(1)' ); // must be rejected
		// simulate the admin request
		$_GET['import']   = 'legacy';
		$_GET['_wpnonce'] = 'testnonce';
		$r                = new ReflectionMethod( $this->plugin, 'handle_legacy_import' );
		$r->invoke( $this->plugin );
		/**
		 * default map created with meta
		 */
		$default_id = $this->invoke_default_map_id();
		$this->assertGreaterThan( 0, $default_id, 'Import should create a default map post.' );
		$this->assertSame(
			'https://example.com/dolny',
			get_post_meta( $default_id, 'ipm_districts_lower-silesia', true ),
			'Legacy district URL should be migrated to the anchor key meta.'
		);
		$this->assertSame( 'yes', get_post_meta( $default_id, 'ipm_default_map', true ) );
		$this->assertSame( 500, (int) get_post_meta( $default_id, 'ipm_settings_size', true ) );
		$this->assertSame( 'after', get_post_meta( $default_id, 'ipm_settings_menu', true ) );
		$this->assertSame(
			'',
			get_post_meta( $default_id, 'ipm_districts_masovia', true ),
			'Invalid legacy URL must not be migrated.'
		);
		/**
		 * old options deleted
		 */
		$this->assertArrayHasKey( 'ipm_districts_dolnoslaskie', $GLOBALS['test_deleted_options'] );
		$this->assertArrayHasKey( 'ipm_type', $GLOBALS['test_deleted_options'] );
		$this->assertArrayHasKey( 'ipm_menu', $GLOBALS['test_deleted_options'] );
		foreach ( $this->legacy as $legacy_name ) {
			$this->assertArrayHasKey(
				'ipm_districts_' . $legacy_name,
				$GLOBALS['test_deleted_options'],
				"Legacy option ipm_districts_{$legacy_name} should be deleted."
			);
		}
		/**
		 * version bumped
		 */
		$this->assertSame( '20210819', (string) $GLOBALS['test_options']['ipm_version'] );
	}

	public function test_import_skipped_without_nonce() {
		update_option( 'ipm_districts_dolnoslaskie', 'https://example.com/dolny' );
		$_GET['import'] = 'legacy';
		$r              = new ReflectionMethod( $this->plugin, 'handle_legacy_import' );
		$r->invoke( $this->plugin );
		$this->assertSame( 0, $this->invoke_default_map_id(), 'Import must not run without a valid nonce.' );
		$this->assertArrayNotHasKey( 'ipm_districts_dolnoslaskie', $GLOBALS['test_deleted_options'] );
	}

	public function test_import_skipped_for_other_import_values() {
		$_GET['import']   = 'something-else';
		$_GET['_wpnonce'] = 'testnonce';
		$r                = new ReflectionMethod( $this->plugin, 'handle_legacy_import' );
		$r->invoke( $this->plugin );
		$this->assertSame( 0, $this->invoke_default_map_id() );
	}
}
