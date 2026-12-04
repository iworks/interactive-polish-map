<?php
/**
 * Unit test bootstrap.
 *
 * Loads the plugin's main class with a minimal WordPress function
 * stub set, so the legacy-migration tests can run without a
 * WordPress install.
 *
 * @package interactive-polish-map
 *
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals
 * phpcs:disable PSR1.Files.SideEffects
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__, 2 ) . '/' );
}
define( 'WPINC', 'wp-includes' );
define( 'IPM_TESTSUITE', true );

// --- Minimal WordPress stubs -------------------------------------------------

$GLOBALS['test_actions']      = array();
$GLOBALS['test_filters']      = array();
$GLOBALS['test_shortcodes']   = array();
$GLOBALS['test_capture']      = null;
$GLOBALS['test_options']      = array();
$GLOBALS['test_post_meta']    = array();
$GLOBALS['test_posts']        = array();
$GLOBALS['test_deleted_options'] = array();

function add_action( $hook, $cb, $priority = 10, $args = 1 ) {
	$GLOBALS['test_actions'][ $hook ][] = $cb;
	return true;
}

function add_shortcode( $tag, $cb ) {
	$GLOBALS['test_shortcodes'][ $tag ] = $cb;
	return true;
}

function add_filter( $tag, $cb, $priority = 10, $args = 1 ) {
	$GLOBALS['test_filters'][ $tag ][] = $cb;
	return true;
}

function apply_filters( $tag, $value ) {
	$value = isset( $GLOBALS['test_filters'][ $tag ] ) ? $value : $value;
	return call_user_func_array(
		function ( $value ) use ( $tag ) {
			if ( isset( $GLOBALS['test_filters'][ $tag ] ) ) {
				foreach ( $GLOBALS['test_filters'][ $tag ] as $cb ) {
					$value = call_user_func( $cb, $value );
				}
			}
			return $value;
		},
		array( $value )
	);
}

function get_option( $name, $default = false ) {
	return isset( $GLOBALS['test_options'][ $name ] ) ? $GLOBALS['test_options'][ $name ] : $default;
}

function update_option( $name, $value, $autoload = null ) {
	$GLOBALS['test_options'][ $name ] = $value;
	return true;
}

function delete_option( $name ) {
	$GLOBALS['test_deleted_options'][ $name ] = true;
	unset( $GLOBALS['test_options'][ $name ] );
	return true;
}

// --- Post meta / posts stubs ---------------------------------------------------

function add_post_meta( $post_id, $key, $value, $unique = false ) {
	if ( $unique && isset( $GLOBALS['test_post_meta'][ $post_id ][ $key ] ) ) {
		return false;
	}
	$GLOBALS['test_post_meta'][ $post_id ][ $key ][] = $value;
	return true;
}

function update_post_meta( $post_id, $key, $value ) {
	$GLOBALS['test_post_meta'][ $post_id ][ $key ] = array( $value );
	return true;
}

function get_post_meta( $post_id, $key, $single = false ) {
	if ( ! isset( $GLOBALS['test_post_meta'][ $post_id ][ $key ] ) ) {
		return '';
	}
	$values = $GLOBALS['test_post_meta'][ $post_id ][ $key ];
	return $single ? $values[0] : $values;
}

function delete_post_meta( $post_id, $key ) {
	unset( $GLOBALS['test_post_meta'][ $post_id ][ $key ] );
	return true;
}

function wp_insert_post( $args ) {
	static $next_id = 100;
	$id             = ++$next_id;
	$args           = (array) $args;
	$post           = (object) array_merge(
		array(
			'ID'           => $id,
			'post_type'    => 'post',
			'post_status'  => 'draft',
			'post_title'   => '',
		),
		$args
	);
	$post->ID       = $id;
	$GLOBALS['test_posts'][ $id ] = $post;
	return $id;
}

function get_post( $post ) {
	$id = is_object( $post ) ? $post->ID : (int) $post;
	return isset( $GLOBALS['test_posts'][ $id ] ) ? $GLOBALS['test_posts'][ $id ] : null;
}

function get_post_type( $post ) {
	$post = get_post( $post );
	return $post ? $post->post_type : false;
}

function is_wp_error( $thing ) {
	return false;
}

function current_user_can( $cap, ...$args ) {
	return true;
}

function wp_verify_nonce( $nonce, $action = -1 ) {
	return 'testnonce' === $nonce;
}

function wp_unslash( $value ) {
	return $value;
}

function sanitize_text_field( $value ) {
	return trim( preg_replace( '/[\r\n\t ]+/', ' ', (string) $value ) );
}

function sanitize_key( $key ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
}

function sanitize_hex_color( $color ) {
	return preg_match( '/^#([A-Fa-f0-9]{3}){1,2}$/', (string) $color ) ? $color : '';
}

function esc_url_raw( $url, $protocols = null ) {
	return esc_url( $url );
}

function absint( $value ) {
	return abs( (int) $value );
}

function admin_url( $path = '' ) {
	return 'http://example.test/wp-admin/' . $path;
}

function remove_query_arg( $keys, $url ) {
	return $url;
}

function wp_get_referer() {
	return 'http://example.test/wp-admin/';
}

function wp_safe_redirect( $url, $status = 302 ) {
	return true;
}

/**
 * Minimal WP_Query stand-in: resolves the default-map lookup against
 * the in-memory posts store.
 */
class WP_Query {
	public $posts = array();

	public function __construct( $args = array() ) {
		if (
			isset( $args['meta_key'], $args['meta_value'] )
			&& 'ipm_default_map' === $args['meta_key']
			&& 'yes' === $args['meta_value']
		) {
			foreach ( $GLOBALS['test_posts'] as $id => $post ) {
				if ( 'iworks_map' !== $post->post_type || 'publish' !== $post->post_status ) {
					continue;
				}
				$meta = isset( $GLOBALS['test_post_meta'][ $id ]['ipm_default_map'] )
					? $GLOBALS['test_post_meta'][ $id ]['ipm_default_map']
					: array();
				if ( in_array( 'yes', $meta, true ) ) {
					$this->posts[] = $id;
				}
			}
		}
	}
}

function add_query_arg( ...$args ) {
	return 'http://example.test/wp-admin/themes.php?' . http_build_query( $args[0] );
}

function wp_create_nonce( $action = -1 ) {
	return 'testnonce';
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES );
}

function esc_html__( $text, $domain = 'default' ) {
	return esc_html( $text );
}

function esc_html_e( $text, $domain = 'default' ) {
	echo esc_html( $text );
}

function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES );
}

function esc_url( $url ) {
	return (string) $url;
}

function __( $text, $domain = 'default' ) {
	return $text;
}

function esc_attr__( $text, $domain = 'default' ) {
	return htmlspecialchars( $text, ENT_QUOTES );
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound
function _e( $text, $domain = 'default' ) {
	echo esc_html( $text );
}

function shortcode_atts( $defaults, $atts ) {
	return array_merge( $defaults, (array) $atts );
}

function plugin_dir_url( $file ) {
	return 'http://example.test/wp-content/plugins/interactive-polish-map/';
}

function register_widget( $widget ) {
	return true;
}

function register_block_type( $name, $args = array() ) {
	return true;
}

function wp_register_script( ...$args ) {
	return true;
}

function wp_register_style( ...$args ) {
	return true;
}

function wp_enqueue_script( ...$args ) {
	return true;
}

function wp_enqueue_style( ...$args ) {
	return true;
}

function plugins_url( $path = '', $plugin = '' ) {
	return 'http://example.test/wp-content/plugins/interactive-polish-map/' . $path;
}

function add_theme_page( ...$args ) {
	return true;
}

function add_options_page( ...$args ) {
	return true;
}

function add_menu_page( ...$args ) {
	return true;
}

function add_submenu_page( ...$args ) {
	return true;
}

// --- Options object stub -----------------------------------------------------

/**
 * Minimal stand-in for the iWorks options class: only what the main
 * class uses in the tested code paths.
 */
class TestOptions {

	public function get_option( $name, $group = 'index', $default = null, $force = false ) {
		$key = 'ipm_' . $name;
		return isset( $GLOBALS['test_options'][ $key ] ) ? $GLOBALS['test_options'][ $key ] : $default;
	}

	public function get_option_name( $name ) {
		return 'ipm_' . $name;
	}
}

function iworks_interactive_polish_map_get_options_object() {
	static $options = null;
	if ( null === $options ) {
		$options = new TestOptions();
	}
	return $options;
}

// --- Load the plugin classes -------------------------------------------------

require_once ABSPATH . 'includes/iworks.php';
require_once ABSPATH . 'includes/iworks/class-iworks-posttypes.php';
require_once ABSPATH . 'includes/iworks/posttypes/class-iworks-posttype-map.php';
require_once ABSPATH . 'includes/iworks/class-interactive-polish-map.php';
