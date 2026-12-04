<?php
/*
Copyright 2021-PLUGIN_TILL_YEAR Marcin Pietrzak (marcin@iworks.pl)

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

if ( class_exists( 'iworks_posttype_map' ) ) {
	return;
}

require_once dirname( dirname( __FILE__ ) ) . '/class-iworks-posttypes.php';

class iworks_posttype_map extends iworks_posttypes {

	/**
	 * Post type slug.
	 *
	 * @var string $post_type_name
	 */
	protected $post_type_name = 'iworks_map';

	/**
	 * Registry of instantiated post type objects, keyed by post type name.
	 *
	 * Redeclared here so the property exists even when an older copy of
	 * the base class (without it) wins the global class race.
	 *
	 * @var array $post_type_objects
	 */
	protected $post_type_objects = array();

	/**
	 * Countries cache.
	 *
	 * @var array $countries
	 */
	protected $countries = array();

	/**
	 * Constructor — registers init setup and admin columns.
	 *
	 * @param iworks_options $options Options object.
	 */
	public function __construct( $options ) {
		parent::__construct( $options );
		$this->post_type_objects[ $this->get_name() ] = $this;
		/**
		 * fields setup on init (after textdomain is loadable);
		 * priority 1 so it runs even when the parent fires at 0
		 */
		add_action( 'init', array( $this, 'action_init_setup' ), 1 );
		/**
		 * validate settings meta values on save
		 */
		add_filter( 'iworks_build_a_house_meta_value', array( $this, 'filter_meta_value' ), 10, 3 );
		/**
		 * shortcode column on the maps list table
		 */
		add_filter( "manage_{$this->get_name()}_posts_columns", array( $this, 'add_columns' ) );
		add_action( 'manage_posts_custom_column', array( $this, 'custom_columns' ), 10, 2 );
		add_action( "manage_{$this->get_name()}_posts_custom_column", array( $this, 'custom_columns' ), 10, 2 );
		/**
		 * copy-shortcode button on the maps list table
		 */
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Enqueue admin script and style on the maps list screen.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( 'edit.php' !== $hook ) {
			return;
		}
		if ( ! isset( $_GET['post_type'] ) || $this->get_name() !== sanitize_key( wp_unslash( $_GET['post_type'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen check, no state change.
			return;
		}
		wp_enqueue_script(
			$this->options->get_option_name( 'admin' ),
			$this->root_url . sprintf( '/assets/scripts/admin%s.js', $this->debug ? '' : '.min' ),
			array( 'jquery' ),
			$this->version,
			true
		);
		wp_enqueue_style(
			$this->options->get_option_name( 'admin' ),
			$this->root_url . sprintf( '/assets/styles/admin%s.css', $this->debug ? '' : '.min' ),
			array(),
			$this->version
		);
	}

	/**
	 * Change default list table columns — add the shortcode column.
	 *
	 * @param array $columns List of columns.
	 * @return array List of columns.
	 */
	public function add_columns( $columns ) {
		$columns['ipm_shortcode'] = __( 'Shortcode', 'interactive-polish-map' );
		return $columns;
	}

	/**
	 * Render the shortcode column content.
	 *
	 * Shows the shortcode for this map with its post ID, selectable
	 * with one click.
	 *
	 * @param string  $column  Column name.
	 * @param integer $post_id Current post ID.
	 */
	public function custom_columns( $column, $post_id ) {
		if ( 'ipm_shortcode' !== $column ) {
			return;
		}
		$shortcode = sprintf( '[interactive-polish-map id="%d"]', $post_id );
		printf(
			'<span class="ipm-shortcode-row"><input type="text" class="ipm-shortcode-column" readonly value="%s" onclick="this.select()" /><button type="button" class="button button-small ipm-copy-shortcode" data-shortcode="%1$s" data-copied="%3$s" aria-label="%2$s" title="%2$s"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span></button></span>',
			esc_attr( $shortcode ),
			esc_attr__( 'Copy shortcode', 'interactive-polish-map' ),
			esc_attr__( 'Copied!', 'interactive-polish-map' )
		);
	}

	/**
	 * Init setup — define the meta fields.
	 *
	 * Runs on init so the field labels are translated after the
	 * textdomain can be loaded.
	 */
	public function action_init_setup() {
		$this->fields = array();
		/**
		 * district links — one URL per province, the same data the
		 * pre-2.0 settings page offered, now per map post
		 */
		foreach ( $this->get_district_names() as $key => $name ) {
			$this->fields['districts'][ $key ] = array(
				'type'  => 'url',
				'label' => $name,
			);
		}
		/**
		 * per-map appearance settings — the same options as the global
		 * settings page, but stored per post
		 */
		$this->fields['settings'] = array(
			'size'   => array(
				'type'  => 'number',
				'label' => __( 'Map Size', 'interactive-polish-map' ),
				'args'  => array(
					'class'   => array( 'small-text' ),
					'min'     => 120,
					'max'     => 1200,
					'default' => 500,
				),
			),
			'menu'   => array(
				'type'  => 'radio',
				'label' => __( 'Voivodeships List Position', 'interactive-polish-map' ),
				'args'  => array(
					'options' => array(
						'hide'                => __( 'Hidden', 'interactive-polish-map' ),
						'left'                => __( 'On left', 'interactive-polish-map' ),
						'right'               => __( 'On right', 'interactive-polish-map' ),
						'before'              => __( 'Before', 'interactive-polish-map' ),
						'after'               => __( 'After', 'interactive-polish-map' ),
						'after-two-columns'   => __( 'After two columns', 'interactive-polish-map' ),
						'after-three-columns' => __( 'After three columns', 'interactive-polish-map' ),
					),
					'default' => 'after',
				),
			),
			'style'  => array(
				'type'  => 'radio',
				'label' => __( 'Color Style', 'interactive-polish-map' ),
				'args'  => array(
					'options' => array(
						'default' => __( 'Default', 'interactive-polish-map' ),
						'own'     => __( 'My own', 'interactive-polish-map' ),
						'auto'    => __( 'Auto Adjust', 'interactive-polish-map' ),
					),
					'default' => 'default',
				),
			),
			'color'  => array(
				'type'  => 'color',
				'label' => __( 'Foreground color', 'interactive-polish-map' ),
				'args'  => array(
					'default' => '#4d80b3',
				),
			),
			'border' => array(
				'type'  => 'color',
				'label' => __( 'Border Color', 'interactive-polish-map' ),
				'args'  => array(
					'default' => '#666',
				),
			),
			'hide_empty' => array(
				'type'  => 'checkbox',
				'label' => __( 'Hide voivodeships without link on the map', 'interactive-polish-map' ),
				'args'  => array(
					'default' => 0,
				),
			),
		);
	}

	/**
	 * Province keys and names for the district links.
	 *
	 * The keys match the SVG map anchors (href="#key") and the legacy
	 * option names, so values can migrate 1:1.
	 *
	 * @return array province key => province name.
	 */
	private function get_district_names() {
		return array(
			'lower-silesia'       => __( 'Lower Silesian', 'interactive-polish-map' ),
			'kuyavia-pomerania'   => __( 'Kuyavian-Pomeranian', 'interactive-polish-map' ),
			'lublin'              => __( 'Lublin', 'interactive-polish-map' ),
			'lubusz'              => __( 'Lubusz', 'interactive-polish-map' ),
			'lodzkie'             => __( 'Lodzkie', 'interactive-polish-map' ),
			'lesser-poland'       => __( 'Lesser-Poland', 'interactive-polish-map' ),
			'masovia'             => __( 'Masovian', 'interactive-polish-map' ),
			'opole'               => __( 'Opole', 'interactive-polish-map' ),
			'subcarpathia'        => __( 'Subcarpathian', 'interactive-polish-map' ),
			'podlaskie'           => __( 'Podlaskie', 'interactive-polish-map' ),
			'pomerania'           => __( 'Pomeranian', 'interactive-polish-map' ),
			'swietokrzyskie'      => __( 'Swietokrzyskie', 'interactive-polish-map' ),
			'silesia'             => __( 'Silesia', 'interactive-polish-map' ),
			'warmia-masuria'      => __( 'Warmia-Masuria', 'interactive-polish-map' ),
			'greater-poland'      => __( 'Greater-Poland', 'interactive-polish-map' ),
			'west-pomerania'      => __( 'West-Pomeranian', 'interactive-polish-map' ),
		);
	}

	/**
	 * Register the map post type.
	 */
	public function register() {
		$labels                               = array(
			'name'                  => _x( 'Maps', 'Map General Name', 'interactive-polish-map' ),
			'singular_name'         => _x( 'Map', 'Map Singular Name', 'interactive-polish-map' ),
			'menu_name'             => __( 'Maps', 'interactive-polish-map' ),
			'name_admin_bar'        => __( 'Map', 'interactive-polish-map' ),
			'archives'              => __( 'Map Archives', 'interactive-polish-map' ),
			'attributes'            => __( 'Map Attributes', 'interactive-polish-map' ),
			'parent_item_colon'     => __( 'Parent Map:', 'interactive-polish-map' ),
			'all_items'             => __( 'Maps', 'interactive-polish-map' ),
			'add_new_item'          => __( 'Add New Map', 'interactive-polish-map' ),
			'add_new'               => __( 'Add New', 'interactive-polish-map' ),
			'new_item'              => __( 'New Map', 'interactive-polish-map' ),
			'edit_item'             => __( 'Edit Map', 'interactive-polish-map' ),
			'update_item'           => __( 'Update Map', 'interactive-polish-map' ),
			'view_item'             => __( 'View Map', 'interactive-polish-map' ),
			'view_items'            => __( 'View Maps', 'interactive-polish-map' ),
			'search_items'          => __( 'Search Map', 'interactive-polish-map' ),
			'not_found'             => __( 'Not found', 'interactive-polish-map' ),
			'not_found_in_trash'    => __( 'Not found in Trash', 'interactive-polish-map' ),
			'featured_image'        => __( 'Featured Image', 'interactive-polish-map' ),
			'set_featured_image'    => __( 'Set featured image', 'interactive-polish-map' ),
			'remove_featured_image' => __( 'Remove featured image', 'interactive-polish-map' ),
			'use_featured_image'    => __( 'Use as featured image', 'interactive-polish-map' ),
			'insert_into_item'      => __( 'Insert into contractor', 'interactive-polish-map' ),
			'uploaded_to_this_item' => __( 'Uploaded to this contractor', 'interactive-polish-map' ),
			'items_list'            => __( 'Maps list', 'interactive-polish-map' ),
			'items_list_navigation' => __( 'Maps list navigation', 'interactive-polish-map' ),
			'filter_items_list'     => __( 'Filter contractors list', 'interactive-polish-map' ),
		);
		$args                                 = array(
			'label'                => __( 'Map', 'interactive-polish-map' ),
			'description'          => __( 'Map Description', 'interactive-polish-map' ),
			'labels'               => $labels,
			'supports'             => array( 'title', 'thumbnail', 'editor' ),
			'taxonomies'           => array(),
			'hierarchical'         => true,
			'public'               => true,
			'show_ui'              => true,
			'show_in_menu'         => 'edit.php',
			'show_in_admin_bar'    => false,
			'show_in_nav_menus'    => false,
			'show_in_rest'         => true,
			'can_export'           => true,
			'has_archive'          => true,
			'exclude_from_search'  => true,
			'publicly_queryable'   => false,
			'capability_type'      => 'page',
			'register_meta_box_cb' => array( $this, 'register_meta_boxes' ),
		);
		$this->types[ $this->post_type_name ] = register_post_type( $this->post_type_name, $args );
		/**
		 * expose the default-map flag in REST so the block editor
		 * can label the default map in the selector
		 */
		register_post_meta(
			$this->post_type_name,
			'ipm_default_map',
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
				'sanitize_callback' => array( $this, 'sanitize_default_map_meta' ),
			)
		);
	}

	/**
	 * Sanitize the default-map flag: only 'yes' is allowed.
	 *
	 * @param string $value Raw meta value.
	 * @return string 'yes' or empty string.
	 */
	public function sanitize_default_map_meta( $value ) {
		return 'yes' === $value ? 'yes' : '';
	}

	/**
	 * Register the Map Data meta box.
	 *
	 * @param WP_Post $post Current post object.
	 */
	public function register_meta_boxes( $post ) {
		add_meta_box( 'districts', __( 'Voivodeships', 'interactive-polish-map' ), array( $this, 'districts' ), $this->post_type_name, 'normal' );
		add_meta_box( 'settings', __( 'Settings', 'interactive-polish-map' ), array( $this, 'settings' ), $this->post_type_name, 'side' );
	}

	/**
	 * Render the Districts meta box content.
	 *
	 * One URL field per province — the per-map version of the legacy
	 * `ipm_districts_*` options.
	 *
	 * @param WP_Post $post Current post object.
	 */
	public function districts( $post ) {
		wp_nonce_field( 'ipm_save_meta', 'ipm_meta_nonce' );
		$this->get_meta_box_content( $post, $this->fields, __FUNCTION__ );
	}

	/**
	 * Render the Settings meta box content.
	 *
	 * Per-map appearance settings (size, list position, colors),
	 * mirroring the global plugin options.
	 *
	 * @param WP_Post $post Current post object.
	 */
	public function settings( $post ) {
		wp_nonce_field( 'ipm_save_meta', 'ipm_meta_nonce' );
		$this->get_meta_box_content( $post, $this->fields, __FUNCTION__ );
	}


	/**
	 * Save the Map Data meta fields.
	 *
	 * Verifies nonce and capability before delegating to the base
	 * save routine.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @param bool    $update  Whether this is an existing post update.
	 */
	public function save_post_meta( $post_id, $post, $update ) {
		/**
		 * verify intent (nonce) and authorization (capability)
		 */
		if (
			! isset( $_POST['ipm_meta_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ipm_meta_nonce'] ) ), 'ipm_save_meta' )
		) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		/**
		 * do not save on autosave / revisions
		 */
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}
		$this->save_post_meta_fields( $post_id, $post, $update, $this->fields );
	}

	/**
	 * Validate the per-map settings meta values on save.
	 *
	 * Radio values are checked against allowlists, the size is cast to
	 * a positive integer, and colors are sanitized as hex colors.
	 *
	 * @param mixed  $value       Sanitized value about to be stored.
	 * @param int    $post_id     Post ID.
	 * @param string $option_name Meta key.
	 * @return mixed Validated value.
	 */
	public function filter_meta_value( $value, $post_id, $option_name ) {
		/**
		 * district URLs — accept plain http(s) URLs or #fragment
		 * values (in-page anchors), anything else is dropped
		 */
		if ( preg_match( '/^ipm_districts_/', $option_name ) ) {
			if ( ! is_string( $value ) ) {
				return '';
			}
			$value = trim( $value );
			if ( '' === $value ) {
				return '';
			}
			if ( 0 === strpos( $value, '#' ) ) {
				$fragment = sanitize_key( substr( $value, 1 ) );
				return $fragment ? '#' . $fragment : '';
			}
			if ( 0 === strpos( $value, '/' ) ) {
				/**
				 * site-relative path
				 */
				return esc_url_raw( $value, array( 'http', 'https' ) );
			}
			if ( ! preg_match( '/^https?:\/\/[^\s]+$/i', $value ) ) {
				return '';
			}
			return esc_url_raw( $value, array( 'http', 'https' ) );
		}
		/**
		 * per-map appearance settings
		 */
		switch ( $option_name ) {
			case 'ipm_settings_menu':
				$allowed = array( 'hide', 'left', 'right', 'before', 'after', 'after-two-columns', 'after-three-columns' );
				return in_array( $value, $allowed, true ) ? $value : 'after';
			case 'ipm_settings_style':
				$allowed = array( 'default', 'own', 'auto' );
				return in_array( $value, $allowed, true ) ? $value : 'default';
			case 'ipm_settings_size':
				$size = absint( $value );
				return ( $size >= 120 && $size <= 1200 ) ? $size : 500;
			case 'ipm_settings_color':
			case 'ipm_settings_border':
				$color = sanitize_hex_color( $value );
				return $color ? $color : '';
			case 'ipm_settings_hide_empty':
				return $value ? 1 : 0;
		}
		return $value;
	}


}

