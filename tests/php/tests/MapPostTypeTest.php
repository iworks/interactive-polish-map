<?php
/**
 * Tests for the map post type meta handling.
 *
 * Covers `filter_meta_value()` (district URL and settings validation),
 * `add_columns()`/`custom_columns()` (shortcode column) and the
 * districts/settings field definitions.
 *
 * @package interactive-polish-map
 */

use PHPUnit\Framework\TestCase;

class MapPostTypeTest extends TestCase {

	/**
	 * Post type object.
	 *
	 * @var iworks_posttype_map
	 */
	private $pt;

	protected function setUp(): void {
		$GLOBALS['test_options']   = array();
		$GLOBALS['test_actions']   = array();
		$GLOBALS['test_filters']   = array();
		$GLOBALS['test_post_meta'] = array();
		$GLOBALS['test_posts']     = array();
		$this->pt                  = new iworks_posttype_map( iworks_interactive_polish_map_get_options_object() );
		$this->pt->action_init_setup();
	}

	public function test_districts_fields_defined_for_all_provinces() {
		$r = new ReflectionProperty( $this->pt, 'fields' );
		$fields = $r->getValue( $this->pt );
		$this->assertArrayHasKey( 'districts', $fields );
		$this->assertCount( 16, $fields['districts'], 'There should be exactly 16 province URL fields.' );
		$this->assertArrayHasKey( 'settings', $fields );
		$this->assertArrayHasKey( 'size', $fields['settings'] );
		$this->assertArrayHasKey( 'menu', $fields['settings'] );
		$this->assertArrayHasKey( 'style', $fields['settings'] );
		$this->assertArrayHasKey( 'color', $fields['settings'] );
		$this->assertArrayHasKey( 'border', $fields['settings'] );
	}

	#[\PHPUnit\Framework\Attributes\DataProvider( 'districtUrlProvider' )]
	public function test_district_url_validation( $input, $expected ) {
		$this->assertSame( $expected, $this->pt->filter_meta_value( $input, 1, 'ipm_districts_lower-silesia' ) );
	}

	public static function districtUrlProvider() {
		return array(
			'valid https'        => array( 'https://example.com/dolny', 'https://example.com/dolny' ),
			'valid http'         => array( 'http://example.com/', 'http://example.com/' ),
			'javascript rejected' => array( 'javascript:alert(1)', '' ),
			'ftp rejected'       => array( 'ftp://example.com/x', '' ),
			'garbage rejected'   => array( 'not a url <<<', '' ),
			'anchor accepted'    => array( '#lower-silesia', '#lower-silesia' ),
			'relative accepted'  => array( '/powiaty/dolny', '/powiaty/dolny' ),
			'empty rejected'     => array( '', '' ),
		);
	}

	#[\PHPUnit\Framework\Attributes\DataProvider( 'settingsValueProvider' )]
	public function test_settings_value_validation( $option_name, $input, $expected ) {
		$this->assertSame( $expected, $this->pt->filter_meta_value( $input, 1, $option_name ) );
	}

	public static function settingsValueProvider() {
		return array(
			'menu valid'       => array( 'ipm_settings_menu', 'left', 'left' ),
			'menu invalid'     => array( 'ipm_settings_menu', 'hack', 'after' ),
			'style valid'      => array( 'ipm_settings_style', 'own', 'own' ),
			'style invalid'    => array( 'ipm_settings_style', 'xss', 'default' ),
			'size in range'    => array( 'ipm_settings_size', '300', 300 ),
			'size too big'     => array( 'ipm_settings_size', '999999', 500 ),
			'size too small'   => array( 'ipm_settings_size', '10', 500 ),
			'color valid'      => array( 'ipm_settings_color', '#ff0000', '#ff0000' ),
			'color invalid'    => array( 'ipm_settings_color', 'javascript:', '' ),
			'border valid'     => array( 'ipm_settings_border', '#666666', '#666666' ),
			'border invalid'   => array( 'ipm_settings_border', 'red', '' ),
			'unknown untouched' => array( 'ipm_event_data_date_start', 'value', 'value' ),
		);
	}

	public function test_shortcode_column_added() {
		$columns = $this->pt->add_columns( array( 'title' => 'Title' ) );
		$this->assertArrayHasKey( 'ipm_shortcode', $columns );
	}

	public function test_shortcode_column_renders_copyable_shortcode() {
		ob_start();
		$this->pt->custom_columns( 'ipm_shortcode', 42 );
		$html = ob_get_clean();
		$this->assertStringContainsString( '[interactive-polish-map id=&quot;42&quot;]', $html );
		ob_start();
		$this->pt->custom_columns( 'other_column', 42 );
		$this->assertSame( '', ob_get_clean(), 'Non-shortcode columns should render nothing.' );
	}

	public function test_shortcode_column_hooked_to_both_column_actions() {
		$this->assertContains(
			array( $this->pt, 'custom_columns' ),
			$GLOBALS['test_actions']['manage_posts_custom_column']
		);
		$this->assertContains(
			array( $this->pt, 'custom_columns' ),
			$GLOBALS['test_actions']['manage_iworks_map_posts_custom_column']
		);
	}

	public function test_meta_value_filter_hooked() {
		$this->assertContains(
			array( $this->pt, 'filter_meta_value' ),
			$GLOBALS['test_filters']['iworks_build_a_house_meta_value']
		);
	}
}
