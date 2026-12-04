<?php
/*
 * Plugin Name:       Interactive Polish Map
 * Plugin URI:        http://iworks.pl/interactive-polish-map/
 * Description:       PLUGIN_DESCRIPTION
 * Requires at least: 5.6
 * Requires PHP:      PLUGIN_REQUIRES_PHP
 * Version:           PLUGIN_VERSION
 * Author:            Marcin Pietrzak
 * Author URI:        http://iworks.pl/
 * License:           GPLv3 or later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       interactive-polish-map
 * Domain Path:       /languages
 *

Copyright 2013-PLUGIN_TILL_YEAR Marcin Pietrzak (marcin@iworks.pl)

this program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License, version 3, as
published by the Free Software Foundation.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program; if not, write to the Free Software
Foundation, Inc., 51 Franklin St, Fifth Floor, Boston, MA  02110-1301  USA

 */

/**
 * Interactive Polish Map plugin bootstrap.
 *
 * Loads the iWorks base classes, the plugin core, the options
 * configuration and the rate module, and registers activation
 * / deactivation hooks.
 *
 * @package interactive-polish-map
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

define( 'INTERACTIVE_POLISH_MAP_BASE', dirname( __FILE__ ) );
define( 'INTERACTIVE_POLISH_MAP_INCLUDES', INTERACTIVE_POLISH_MAP_BASE . '/includes' );

/**
 * require: Iworksinteractive-polish-map Class
 */
if ( ! class_exists( 'iworks_interactive_polish_map' ) ) {
	require_once INTERACTIVE_POLISH_MAP_INCLUDES . '/iworks/class-interactive-polish-map.php';
}
/**
 * require: Iworksinteractive-polish-map Class
 */
if ( ! class_exists( 'iworks_posttype_map' ) ) {
	require_once INTERACTIVE_POLISH_MAP_INCLUDES . '/iworks/posttypes/class-iworks-posttype-map.php';
}


/**
 * configuration
 */
require_once INTERACTIVE_POLISH_MAP_BASE . '/etc/options.php';

/**
 * require: IworksOptions Class
 */
if ( ! class_exists( 'iworks_options' ) ) {
	require_once INTERACTIVE_POLISH_MAP_INCLUDES . '/iworks/options/options.php';
}
/**
 * load options
 */

global $iworks_interactive_polish_map_options;

/**
 * run plugin core
 */
global $iworks_interactive_polish_map;
$iworks_interactive_polish_map = new iworks_interactive_polish_map();

/**
 * Return the shared iWorks options object (singleton per request).
 *
 * @return iworks_options Options object.
 */
function iworks_interactive_polish_map_get_options_object() {
	global $iworks_interactive_polish_map_options;
	if ( is_object( $iworks_interactive_polish_map_options ) ) {
		return $iworks_interactive_polish_map_options;
	}
	$iworks_interactive_polish_map_options = new iworks_options();
	$iworks_interactive_polish_map_options->set_option_function_name( 'iworks_interactive_polish_map_options' );
	$iworks_interactive_polish_map_options->set_option_prefix( 'ipm_' );
	return $iworks_interactive_polish_map_options;
}

/**
 * Initialize the options framework (admin_init).
 */
function iworks_interactive_polish_map_options_init() {
	global $iworks_interactive_polish_map_options;
	$iworks_interactive_polish_map_options->options_init();
}

/**
 * Plugin activation — register default options.
 */
function iworks_interactive_polish_map_activate() {
	$iworks_interactive_polish_map_options = iworks_interactive_polish_map_get_options_object();
	$iworks_interactive_polish_map_options->set_option_function_name( 'iworks_interactive_polish_map_options' );
	$iworks_interactive_polish_map_options->set_option_prefix( 'ipm_' );
	$iworks_interactive_polish_map_options->activate();
}

/**
 * Plugin deactivation — clean up scheduled tasks.
 */
function iworks_interactive_polish_map_deactivate() {
	$iworks_interactive_polish_map_options = iworks_interactive_polish_map_get_options_object();
	$iworks_interactive_polish_map_options->deactivate();
}

/**
 * install & uninstall
 */
register_activation_hook( __FILE__, 'iworks_interactive_polish_map_activate' );
register_deactivation_hook( __FILE__, 'iworks_interactive_polish_map_deactivate' );

