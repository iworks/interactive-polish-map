<?php
/*
Copyright 2013-PLUGIN_TILL_YEAR Marcin Pietrzak (marcin@iworks.pl)

this program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License, version 2, as
published by the Free Software Foundation.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program; if not, write to the Free Software
Foundation, Inc., 51 Franklin St, Fifth Floor, Boston, MA  02110-1301  USA

 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

if ( class_exists( 'iworks_interactive_polish_map' ) ) {
	return;
}

require_once dirname( dirname( __FILE__ ) ) . '/iworks.php';

class iworks_interactive_polish_map extends iworks {

	/**
	 * Provinces cache.
	 *
	 * @var array $provinces Province options group, loaded on demand.
	 */
	private $provinces;

	/**
	 * Options object.
	 *
	 * @var iworks_options $options
	 */
	protected $options;

	/**
	 * Blocks registry.
	 *
	 * @var array $blocks
	 */
	private $blocks;

	/**
	 * Capability required to manage the plugin settings.
	 *
	 * @var string $capability
	 */
	private $capability;

	/**
	 * Settings page hook suffix.
	 *
	 * @var string $settings_page
	 */
	private $settings_page;


	/**
	 * Database schema version used for the legacy-options migration check.
	 *
	 * @var string $db_version
	 */
	private $db_version = '20210819';


	/**
	 * names
	 *
	 * @since 2.0.0
	 */
	/**
	 * Provinces names (English keys -> translated labels).
	 *
	 * @var array $provinces_names
	 */
	private $provinces_names;
	/**
	 * legacy settings, from version less than 2.0.0
	 *
	 * @since 2.0.0
	 */
	/**
	 * Legacy settings, from version less than 2.0.0.
	 *
	 * Maps English province keys to Polish legacy option names.
	 *
	 * @var array $legacy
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

	/**
	 * Constructor — registers settings, hooks, shortcodes and filters.
	 */
	public function __construct() {
		parent::__construct();
		/**
		 * Settings
		 */
		$this->options    = iworks_interactive_polish_map_get_options_object();
		$this->base       = dirname( dirname( __FILE__ ) );
		$this->dir        = basename( dirname( $this->base ) );
		$this->version    = 'PLUGIN_VERSION';
		$this->capability = apply_filters( 'iworks_interactive_polish_map_capability', 'manage_options' );
		/**
		 * WordPress Hooks
		 */
		add_action( 'admin_init', array( $this, 'admin_init' ) );
		add_action( 'admin_init', array( $this, 'check_for_upgrade' ) );
		add_action( 'init', array( $this, 'action_init_setup' ), 0 );
		add_action( 'init', array( $this, 'register_post_type' ), 0 );
		add_action( 'init', array( $this, 'register_assets' ), 0 );
		add_action( 'init', array( $this, 'register_blocks' ) );
		add_action( 'init', array( $this, 'action_init_register_iworks_rate' ), PHP_INT_MAX );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'widgets_init', array( $this, 'register_widgets' ) );
		/**
		 * WordPress Shortcodes
		 */
		add_shortcode( 'mapa-polski', array( $this, 'shortcode' ) );
		add_shortcode( 'interactive-polish-map', array( $this, 'shortcode' ) );
		/**
		 * iWorks Rate Class
		 */
		add_filter( 'iworks_rate_notice_logo_style', array( $this, 'filter_plugin_logo' ), 10, 2 );
		add_filter( 'iworks_rate_settings_page_url_' . 'interactive-polish-map', array( $this, 'filter_get_setting_page_url' ) );
		/**
		 * iWorks Interactive Polish Map
		 */
		add_filter( 'iworks_interactive_polish_map_menu_legacy', array( $this, 'convert_legacy_menu_value' ) );
		/**
		 * load github updater class
		 *
		 * The file is present only in the github flavor build; the wporg
		 * build excludes it, so the check keeps wporg installs clean.
		 */
		$filename = __DIR__ . '/interactive-polish-map/class-interactive-polish-map-github.php';
		if ( is_file( $filename ) ) {
			include_once $filename;
			new iworks_interactive_polish_map_github();
		}
	}

	/**
	 * Init setup — build the translated provinces names.
	 *
	 * Runs on init so the strings are translated after the textdomain
	 * can be loaded.
	 */
	public function action_init_setup() {
		/**
		 * provinces names
		 */
		$this->provinces_names = array(
			'lower-silesia'     => __( 'Lower Silesian', 'interactive-polish-map' ),
			'kuyavia-pomerania' => __( 'Kuyavian-Pomeranian', 'interactive-polish-map' ),
			'lublin'            => __( 'Lublin', 'interactive-polish-map' ),
			'lubusz'            => __( 'Lubusz', 'interactive-polish-map' ),
			'lodzkie'           => __( 'Lodzkie', 'interactive-polish-map' ),
			'lesser-poland'     => __( 'Lesser-Poland', 'interactive-polish-map' ),
			'masovia'           => __( 'Masovian', 'interactive-polish-map' ),
			'opole'             => __( 'Opole', 'interactive-polish-map' ),
			'subcarpathia'      => __( 'Subcarpathian', 'interactive-polish-map' ),
			'podlaskie'         => __( 'Podlaskie', 'interactive-polish-map' ),
			'pomerania'         => __( 'Pomeranian', 'interactive-polish-map' ),
			'swietokrzyskie'    => __( 'Swietokrzyskie', 'interactive-polish-map' ),
			'silesia'           => __( 'Silesia', 'interactive-polish-map' ),
			'warmia-masuria'    => __( 'Warmia-Masuria', 'interactive-polish-map' ),
			'greater-poland'    => __( 'Greater-Poland', 'interactive-polish-map' ),
			'west-pomerania'    => __( 'West-Pomeranian', 'interactive-polish-map' ),
		);
	}

	/**
	 * Register the map post type.
	 */
	public function register_post_type() {
		new iworks_posttype_map( $this->options );
	}

	/**
	 * Register the map widget.
	 */
	public function register_widgets() {
		require_once dirname( __FILE__ ) . '/interactive-polish-map/class-interactive-polish-map-widget.php';
		register_widget( 'InteractivePolishMapWidget' );
	}

	/**
	 * Register plugin to iWorks Rate Helper.
	 *
	 * Includes the rate library only when it is not already loaded by
	 * another iWorks plugin, then fires the registration action.
	 */
	public function action_init_register_iworks_rate() {
		if ( ! class_exists( 'iworks_rate' ) ) {
			include_once dirname( __FILE__ ) . '/rate/rate.php';
		}
		do_action(
			'iworks-register-plugin',
			plugin_basename( dirname( dirname( __FILE__ ) ) . '/interactive-polish-map.php' ),
			__( 'Interactive Polish Map', 'interactive-polish-map' ),
			'interactive-polish-map'
		);
	}

	/**
	 * Render the map for the [mapa-polski] / [interactive-polish-map] shortcodes.
	 *
	 * Builds the SVG map, applies color options, attaches district links
	 * and (optionally) the province list.
	 *
	 * @param array|string $atts Shortcode attributes: id, menu, style.
	 * @return string|null Rendered map markup or null when the SVG is missing.
	 */
	public function shortcode( $atts ) {
		$args         = shortcode_atts(
			array(
				'id'         => 0,
				'menu'       => null,
				'size'       => null,
				'hide-empty' => null,
			),
			$atts
		);
		/**
		 * legacy attribute name: style was the map width before 2.1
		 */
		if ( empty( $args['size'] ) && isset( $atts['style'] ) ) {
			$args['size'] = $atts['style'];
		}
		$args['menu'] = $this->convert_legacy_menu_value( $args['menu'] );
		/**
		 * resolve the map post: explicit id, else the default map,
		 * else 0 which makes get_map_setting() use the legacy options
		 */
		$map_post_id = 0;
		$requested_id = absint( $args['id'] );
		if ( $requested_id ) {
			$map_post = get_post( $requested_id );
			if (
				$map_post instanceof WP_Post
				&& 'iworks_map' === $map_post->post_type
				&& 'publish' === $map_post->post_status
			) {
				$map_post_id = $requested_id;
			}
		}
		if ( ! $map_post_id ) {
			$map_post_id = $this->get_default_map_id();
		}
		/**
		 * settings
		 */
		$class_base = 'interactive-polish-map';
		$classes    = array(
			$class_base,
		);
		/**
		 * provinces list UL
		 */
		if ( empty( $args['menu'] ) ) {
			$args['menu'] = $this->convert_legacy_menu_value( $this->get_map_setting( $map_post_id, 'menu' ) );
		}
		$classes[] = sprintf( '%s-%s', $class_base, $args['menu'] );
		if ( preg_match( '/^after\-/', $args['menu'] ) ) {
			$classes[] = sprintf( '%s-%s', $class_base, 'after' );
		}
		/**
		 * get map
		 */
		$file = dirname( $this->base ) . '/assets/images/map-of-poland.svg';
		ob_start();
		include $file;
		$map = ob_get_clean();
		if ( empty( $map ) ) {
			return;
		}
		/**
		 * border color
		 */
		$border_color = $this->get_map_setting( $map_post_id, 'border' );
		$map          = preg_replace( '/"#ddd"/', $border_color, $map );
		/**
		 * provinces colors
		 */
		$style = $this->get_map_setting( $map_post_id, 'style' );
		$color = $this->get_map_setting( $map_post_id, 'color' );
		switch ( $style ) {
			case 'own':
				$map = preg_replace( '/"#75c5f0"/', $color, $map );
				$map = preg_replace( '/"#9ae095"/', $color, $map );
				$map = preg_replace( '/"#fed979"/', $color, $map );
				$map = preg_replace( '/"#fffa5e"/', $color, $map );
				$map = preg_replace( '/"#f9cdf4"/', $color, $map );
				break;
			case 'auto':
				$range    = 6;
				$color    = $this->hex2hsl( $color );
				$color[2] = max( ( 2 * $range ), min( ( 100 - 2 * $range ), $color[2] ) );
				$color1   = sprintf( '"hsl( %d, %d%%, %d%% )"', $color[0], $color[1], $color[2] );
				$map      = preg_replace( '/"#75c5f0"/', $color1, $map );
				$color1   = sprintf( '"hsl( %d, %d%%, %d%% )"', $color[0], $color[1], $color[2] + $range );
				$map      = preg_replace( '/"#9ae095"/', $color1, $map );
				$color1   = sprintf( '"hsl( %d, %d%%, %d%% )"', $color[0], $color[1], $color[2] + ( 2 * $range ) );
				$map      = preg_replace( '/"#fed979"/', $color1, $map );
				$color1   = sprintf( '"hsl( %d, %d%%, %d%% )"', $color[0], $color[1], $color[2] - $range );
				$map      = preg_replace( '/"#fffa5e"/', $color1, $map );
				$color1   = sprintf( '"hsl( %d, %d%%, %d%% )"', $color[0], $color[1], $color[2] - ( 2 * $range ) );
				$map      = preg_replace( '/"#f9cdf4"/', $color1, $map );
				break;
		}
		/**
		 * styles
		 */
		$styles = array();
		if ( empty( $args['size'] ) ) {
			$styles[] = sprintf( 'max-width:%dpx', $this->get_map_setting( $map_post_id, 'size' ) );
		} else {
			$styles[] = sprintf( 'max-width:%dpx', $args['size'] );
		}
		$map = sprintf(
			'<div class="%s-map" style="%s">%s</div>',
			esc_attr( $class_base ),
			esc_attr( implode( ';', $styles ) ),
			$map
		);
		/**
		 * provinces list + SVG links
		 *
		 * links are filled from the resolved map post regardless of the
		 * menu visibility; the list itself is only rendered when visible
		 */
		$list = '';
		if ( 'hide' !== $args['menu'] ) {
			$list .= sprintf( '<ul class="%s-menu">', $class_base );
		}
		$hide_empty = null !== $args['hide-empty']
			? (bool) $args['hide-empty']
			: (bool) $this->get_map_setting( $map_post_id, 'hide_empty' );
		foreach ( $this->legacy as $key => $legacy_name ) {
			$url = sprintf( '#%s', $key );
			if ( $map_post_id ) {
				$meta = get_post_meta( $map_post_id, 'ipm_districts_' . $key, true );
				if ( ! empty( $meta ) ) {
					$url = $meta;
				}
			} else {
				$url = get_option( 'ipm_districts_' . $legacy_name, $url );
			}
			$re = sprintf( '/href="#%s"/', $key );
			$empty_url = sprintf( '#%s', $key );
			if ( $url === $empty_url ) {
				/**
				 * no link for this district
				 */
				if ( $hide_empty ) {
					/**
					 * hide the shape: transparent fill only, the
					 * border (stroke) stays visible; match the
					 * exact id attribute so similar district keys
					 * (silesia vs lower-silesia) never collide
					 */
					$map = preg_replace(
						sprintf(
							'/(<a[^>]*\sid="%s"\s*>\s*<path[^>]*?)\sfill="[^"]*"/s',
							preg_quote( $key, '/' )
						),
						'$1 fill="none"',
						$map
					);
				} else {
					/**
					 * keep the shape (background) but remove the
					 * link: strip the href attributes from the
					 * anchor so it is not clickable, and keep the
					 * id for JS targeting; mark it for CSS
					 */
					$map = preg_replace(
						sprintf(
							'/(<a[^>]*?)\s(?:xlink:)?href="[^"]*"([^>]*\sid="%s"[^>]*>)/s',
							preg_quote( $key, '/' )
						),
						'$1 class="ipm-empty"$2',
						$map
					);
				}
				continue;
			}
			/**
			 * the list shows only districts that have a link
			 */
			if ( 'hide' !== $args['menu'] ) {
				$list .= sprintf(
					'<li><a href="%s" title="%s" data-target="%s">%s</a></li>',
					esc_attr( $url ),
					esc_attr( $this->provinces_names[ $key ] ),
					esc_html( $key ),
					esc_html( $this->provinces_names[ $key ] )
				);
			}
			$value = sprintf( 'href="%s"', esc_attr( $url ) );
			$map   = preg_replace( $re, $value, $map );
		}
		if ( 'hide' !== $args['menu'] ) {
			$list .= '</ul>';
		}
		/**
		 * glue it all
		 */
		$content = sprintf( '<div class="%s">', esc_attr( implode( ' ', $classes ) ) );
		if ( 'before' === $args['menu'] ) {
			$content .= $list;
		}
		$content .= $map;
		if ( 'before' !== $args['menu'] ) {
			$content .= $list;
		}
		$content .= '</div>';
		return $content;
	}

	/**
	 * Admin init — initialize the options framework and handle the
	 * legacy import request.
	 */
	public function admin_init() {
		iworks_interactive_polish_map_options_init();
		$this->handle_legacy_import();
	}

	/**
	 * Handle the legacy import request from the admin notice.
	 *
	 * Creates the Default Map post, copies the legacy options into
	 * its post meta (district URLs + appearance settings), marks it
	 * as the default map, deletes the migrated options and bumps the
	 * stored schema version.
	 *
	 * @since 2.1.0
	 */
	private function handle_legacy_import() {
		if ( ! isset( $_GET['import'] ) || 'legacy' !== $_GET['import'] ) {
			return;
		}
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'import' ) ) {
			return;
		}
		if ( ! current_user_can( $this->capability ) ) {
			return;
		}
		/**
		 * reuse the existing default map or create a new one
		 */
		$post_id = $this->get_default_map_id();
		if ( ! $post_id ) {
			$post_id = wp_insert_post(
				array(
					'post_type'    => 'iworks_map',
					'post_status'  => 'publish',
					'post_title'   => __( 'Default Map', 'interactive-polish-map' ),
				)
			);
		}
		if ( ! $post_id || is_wp_error( $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, 'ipm_default_map', 'yes' );
		/**
		 * copy legacy options into post meta
		 */
		$pt = new iworks_posttype_map( $this->options );
		$pt->action_init_setup();
		foreach ( $this->legacy as $key => $legacy_name ) {
			$url = get_option( 'ipm_districts_' . $legacy_name );
			if ( empty( $url ) || preg_match( '/^#/', (string) $url ) ) {
				continue;
			}
			$url = $pt->filter_meta_value( $url, $post_id, 'ipm_districts_' . $key );
			if ( ! empty( $url ) ) {
				update_post_meta( $post_id, 'ipm_districts_' . $key, $url );
			}
		}
		$size = absint( get_option( 'ipm_type' ) );
		if ( $size >= 120 && $size <= 1200 ) {
			update_post_meta( $post_id, 'ipm_settings_size', $size );
		}
		$menu = $this->convert_legacy_menu_value( get_option( 'ipm_menu' ) );
		if ( ! empty( $menu ) ) {
			update_post_meta( $post_id, 'ipm_settings_menu', sanitize_key( $menu ) );
		}
		/**
		 * remove migrated legacy data and bump version
		 */
		foreach ( $this->legacy as $legacy_name ) {
			delete_option( 'ipm_districts_' . $legacy_name );
		}
		delete_option( 'ipm_type' );
		delete_option( 'ipm_menu' );
		update_option( $this->options->get_option_name( 'version' ), $this->db_version, 'no' );
		/**
		 * do not add the core "post updated" notice on reload
		 */
		add_filter( 'redirect_post_location', '__return_empty_string', 99 );
		/**
		 * reload the screen the import was started from
		 */
		$referer = wp_get_referer();
		if ( ! $referer ) {
			$referer = admin_url();
		}
		wp_safe_redirect( remove_query_arg( array( 'import', '_wpnonce' ), $referer ) );
		/**
		 * stop here; IPM_TESTSUITE lets the unit tests return instead
		 */
		if ( ! defined( 'IPM_TESTSUITE' ) ) {
			exit;
		}
	}

	/**
	 * Get a shortcode setting: post meta override, then global option.
	 *
	 * @param string $key Setting key (size, menu, style, color, border).
	 * @return mixed Setting value.
	 */
	private function get_map_setting( $map_post_id, $key ) {
		if ( $map_post_id ) {
			$meta = get_post_meta( $map_post_id, 'ipm_settings_' . $key, true );
			if ( '' !== $meta && null !== $meta && false !== $meta ) {
				return $meta;
			}
		}
		return $this->options->get_option( $key );
	}

	/**
	 * Get the ID of the default map post (meta `ipm_default_map` = yes).
	 *
	 * @return int Post ID or 0 when none exists.
	 */
	private function get_default_map_id() {
		$query = new WP_Query(
			array(
				'post_type'      => 'iworks_map',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- single meta flag, indexed by post ID lookup; the map count is small.
				'meta_key'       => 'ipm_default_map',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- see meta_key note.
				'meta_value'     => 'yes',
			)
		);
		if ( ! empty( $query->posts ) ) {
			return (int) $query->posts[0];
		}
		return 0;
	}

	/**
	 * Register frontend and block-editor styles and scripts.
	 *
	 * @since 2.0.0
	 */
	public function register_assets() {
		wp_register_style(
			$this->options->get_option_name( 'frontend' ),
			sprintf( plugins_url( '/assets/styles/frontend%s.css', $this->base ), $this->dev ? '' : '.min' ),
			array(),
			$this->version
		);
		/**
		 * block: map: frontend style declared in block.json
		 */
		wp_register_style(
			'ipm-block-map',
			sprintf( plugins_url( '/assets/styles/frontend%s.css', $this->base ), $this->dev ? '' : '.min' ),
			array(),
			$this->version
		);
		/**
		 * BLock: map: editor.css
		 */
		$file = plugins_url( '/assets/blocks/map/editor.css', $this->base );
		wp_register_style(
			$this->options->get_option_name( 'map-editor' ),
			$file,
			array(),
			$this->version
		);
		/**
		 * block: map: editor.js
		 */
		$file    = plugins_url( '/assets/blocks/map/editor.js', $this->base );
		$handler = $this->options->get_option_name( 'map-editor' );
		wp_register_script(
			$handler,
			$file,
			array( 'wp-editor', 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-block-editor' ),
			$this->version,
			false
		);
		wp_set_script_translations(
			$handler,
			'interactive-polish-map',
			dirname( $this->base ) . '/languages/'
		);

	}

	/**
	 * Enqueue the frontend stylesheet on the public side.
	 */
	public function enqueue_assets() {
		wp_enqueue_style( $this->options->get_option_name( 'frontend' ) );
	}

	/**
	 * Cache provinces codes.
	 *
	 * @since 2.0.0
	 * @return array Province options group.
	 */
	private function get_provinces() {
		if ( empty( $this->provinces ) ) {
			$this->provinces = $this->options->get_group( 'provinces' );
		}
		return $this->provinces;
	}

	/**
	 * Plugin logo for rate messages
	 *
	 * @since 2.0.0
	 * @since 1.0.5
	 *
	 * @param string $logo Logo, can be empty.
	 * @param object $plugin Plugin basic data.
	 */
	public function filter_plugin_logo( $logo, $plugin ) {
		if ( is_object( $plugin ) ) {
			$plugin = (array) $plugin;
		}
		if ( 'interactive-polish-map' === $plugin['slug'] ) {
			return plugin_dir_url( dirname( dirname( __FILE__ ) ) ) . '/assets/images/logo.svg';
		}
		return $logo;
	}

	/**
	 * get settings page
	 *
	 * @since 2.0.0
	 */
	public function filter_get_setting_page_url( $url ) {
		return $this->get_setting_page_url();
	}

	/**
	 * get settings page url
	 *
	 * @since 2.0.0
	 */
	private function get_setting_page_url() {
		return add_query_arg( 'page', 'ipm_index', admin_url( 'themes.php' ) );
	}

	/**
	 * Convert a hex color to an RGB channel array.
	 *
	 * @param string $color Hex color (#rgb or #rrggbb).
	 * @return array Array of [r, g, b] decimal values; [0, 0, 0] on failure.
	 */
	private function rgb2array( $color ) {
		$default = array( 0, 0, 0 );
		$colors  = array();
		$color   = preg_replace( '/#/', '', strtolower( $color ) );
		if ( strlen( $color ) == 6 ) {
			$colors = array( $color[0] . $color[1], $color[2] . $color[3], $color[4] . $color[5] );
		}
		if ( strlen( $color ) == 3 ) {
			$colors = array( $color[0] . $color[0], $color[1] . $color[1], $color[2] . $color[2] );
		}
		if ( ! empty( $colors ) ) {
			return $colors;
		}
		return $default;
	}

	/**
	 * Convert a hex color to an rgb()/rgba() CSS string.
	 *
	 * @param string     $color   Hex color.
	 * @param float|bool $opacity Optional opacity 0..1; rgba() when set.
	 * @return string CSS color string.
	 */
	private function hex2rgba( $color, $opacity = false ) {
		$default = 'rgb(0,0,0)';
		//Return default if no color provided
		if ( empty( $color ) ) {
			return $default;
		}
		$rgb = array_map( 'hexdec', $this->rgb2array( $color ) );
		//Check if opacity is set(rgba or rgb)
		if ( $opacity ) {
			if ( abs( $opacity ) > 1 ) {
				$opacity = 1.0;
			}
			$output = 'rgba(' . implode( ',', $rgb ) . ',' . $opacity . ')';
		} else {
			$output = 'rgb(' . implode( ',', $rgb ) . ')';
		}
		//Return rgb(a) color string
		return $output;
	}

	/**
	 * Convert a hex color to an HSL array.
	 *
	 * @param string $color Hex color.
	 * @return array Array of [hue 0-360, saturation %, lightness %].
	 */
	public function hex2hsl( $color ) {
		$rgb         = array_map( 'hexdec', $this->rgb2array( $color ) );
		$color_red   = $rgb[0] / 255;
		$color_green = $rgb[1] / 255;
		$color_blue  = $rgb[2] / 255;
		$max         = max( $color_red, $color_green, $color_blue );
		$min         = min( $color_red, $color_green, $color_blue );
		$hue;
		$saturation;
		$lightness = ( $max + $min ) / 2;
		$d         = $max - $min;
		if ( $d == 0 ) {
			$hue = $saturation = 0; // achromatic
		} else {
			$saturation = $d / ( 1 - abs( 2 * $lightness - 1 ) );
			switch ( $max ) {
				case $color_red:
					$hue = 60 * fmod( ( ( $color_green - $color_blue ) / $d ), 6 );
					if ( $color_blue > $color_green ) {
						$hue += 360;
					}
					break;
				case $color_green:
					$hue = 60 * ( ( $color_blue - $color_red ) / $d + 2 );
					break;
				case $color_blue:
					$hue = 60 * ( ( $color_red - $color_green ) / $d + 4 );
					break;
			}
		}
		return array( round( $hue, 2 ), 100 * round( $saturation, 2 ), 100 * round( $lightness, 2 ) );
	}

	/**
	 * Convert a legacy (pre-2.0) menu position value to the current one.
	 *
	 * @param string $position Legacy or current position value.
	 * @return string Current position value.
	 */
	public function convert_legacy_menu_value( $position ) {
		$legacy = array(
			'ukryta'               => 'hide',
			'po_lewej'             => 'left',
			'po_prawej'            => 'right',
			'ponizej'              => 'after',
			'ponizej dwie_kolumny' => 'after-two-columns',
			'ponizej trzy_kolumny' => 'after-three-columns',
		);
		if ( isset( $legacy[ $position ] ) ) {
			return $legacy[ $position ];
		}
		return $position;
	}

	/**
	 * Registers the `ipm/map` block on server.
	 */
	public function register_blocks() {
		$file = dirname( $this->base ) . '/assets/blocks/map';
		register_block_type_from_metadata(
			$file,
			array(
				'render_callback' => array( $this, 'block_render_map' ),
			)
		);
		/**
		 * REST endpoint: published maps for the block selector
		 */
		add_action( 'rest_api_init', array( $this, 'rest_register_maps_endpoint' ) );
	}

	/**
	 * Register the REST route listing published maps.
	 *
	 * @since 2.1.0
	 */
	public function rest_register_maps_endpoint() {
		register_rest_route(
			'interactive-polish-map/v1',
			'/maps',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'rest_get_maps' ),
				'permission_callback' => array( $this, 'rest_can_edit_posts' ),
			)
		);
	}

	/**
	 * Permission check for the maps endpoint: editors and up.
	 *
	 * @return bool Whether the current user can edit posts.
	 */
	public function rest_can_edit_posts() {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * List published maps for the block selector.
	 *
	 * @return WP_REST_Response Response with id/title/default entries.
	 */
	public function rest_get_maps() {
		$query = new WP_Query(
			array(
				'post_type'      => 'iworks_map',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);
		$maps = array();
		foreach ( $query->posts as $post ) {
			$maps[] = array(
				'id'         => (int) $post->ID,
				'title'      => get_the_title( $post ),
				'default'    => 'yes' === get_post_meta( $post->ID, 'ipm_default_map', true ),
				'size'       => (int) get_post_meta( $post->ID, 'ipm_settings_size', true ),
				'menu'       => (string) get_post_meta( $post->ID, 'ipm_settings_menu', true ),
				'hide_empty' => (int) get_post_meta( $post->ID, 'ipm_settings_hide_empty', true ),
			);
		}
		return rest_ensure_response( $maps );
	}

	/**
	 * Renders the `ipm/map` block on server.
	 *
	 * @param array $attributes The block attributes.
	 *
	 * @return string Returns the map list/dropdown markup.
	 */
	public function block_render_map( $attributes ) {
		static $block_id = 0;
		$block_id++;
		$attributes         = wp_parse_args(
			$attributes,
			array(
				'size' => 400,
				'menu' => 'hide',
			)
		);
		/**
		 * block attribute hideEmpty maps to the hide-empty shortcode arg
		 */
		if ( isset( $attributes['hideEmpty'] ) ) {
			$attributes['hide-empty'] = $attributes['hideEmpty'] ? '1' : '0';
		}
		$wrapper_markup     = '<div %1$s>%2$s</div>';
		$items_markup       = $this->shortcode( $attributes );
		$wrapper_attributes = get_block_wrapper_attributes();
		return sprintf(
			$wrapper_markup,
			$wrapper_attributes,
			$items_markup
		);
	}

	/**
	 * Check for the legacy options and run the one-time upgrade routine.
	 *
	 * When legacy district URLs exist, an admin import notice is shown;
	 * otherwise the stored version option is bumped to the current
	 * schema version.
	 */
	public function check_for_upgrade() {
		$update_option = false;
		$version       = intval( $this->options->get_option( 'version' ) );
		if ( $version < $this->db_version ) {
			$maybe_migrate = false;
			foreach ( $this->legacy as $key => $legacy_name ) {
				if ( $maybe_migrate ) {
					continue;
				}
				$url = get_option( 'ipm_districts_' . $legacy_name );
				if ( ! empty( $url ) && ! preg_match( '/^#/', (string) $url ) ) {
					$maybe_migrate = true;
				}
			}
			if ( $maybe_migrate ) {
				add_action( 'admin_notices', array( $this, 'admin_notice_import' ) );
			} else {
				$update_option = true;
			}
		}
		if ( $update_option ) {
			$name = $this->options->get_option_name( 'version' );
			update_option( $name, $this->db_version, 'no' );
		}
	}

	/**
	 * Show the admin notice offering to import legacy configuration.
	 */
	public function admin_notice_import() {
		?>
	<div class="notice notice-info">
		<p><?php esc_html_e( 'There is legacy configuration, which can be imported in new format.', 'interactive-polish-map' ); ?></p>
		<?php
		printf(
			'<p><a href="%s" class="button">%s</a></p>',
			esc_url(
				add_query_arg(
					array(
						'page'     => 'ipm_index',
						'import'   => 'legacy',
						'_wpnonce' => wp_create_nonce( 'import' ),
					),
					'themes.php'
				)
			),
			esc_html__( 'Import', 'interactive-polish-map' )
		);
		?>
	</div>
		<?php

	}
}

