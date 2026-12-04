<?php
/*

Copyright 2017-PLUGIN_TILL_YEAR Marcin Pietrzak (marcin@iworks.pl)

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

if ( class_exists( 'iworks_posttypes' ) ) {
	return;
}

/**
 * Abstract base class for iWorks post types.
 *
 * Registers the post type, provides meta-box field rendering and
 * the shared save handler.
 */
abstract class iworks_posttypes {
	/**
	 * Post type slug.
	 *
	 * @var string $post_type_name
	 */
	protected $post_type_name;

	/**
	 * Registered post types cache.
	 *
	 * @var array $types
	 */
	protected $types;

	/**
	 * Registry of instantiated post type objects, keyed by post type name.
	 *
	 * @var array $post_type_objects
	 */
	protected $post_type_objects = array();

	/**
	 * Options object.
	 *
	 * @var iworks_options $options
	 */
	protected $options;

	/**
	 * Meta fields definition: group => field => config.
	 *
	 * @var array $fields
	 */
	protected $fields;

	/**
	 * Plugin base directory.
	 *
	 * @var string $base
	 */
	protected $base;

	/**
	 * Plugin root URL.
	 *
	 * @var string $root_url
	 */
	protected $root_url;

	/**
	 * Plugin version.
	 *
	 * @var string $version
	 */
	protected $version = 'PLUGIN_VERSION.BUILDTIME';

	/**
	 * Debug flag (WP_DEBUG).
	 *
	 * @var bool $debug
	 */
	protected $debug = false;

	/**
	 * Constructor — registers init and save_post hooks.
	 *
	 * @param iworks_options $options Options object.
	 */
	protected function __construct( $options ) {
		$this->options  = $options;
		$this->base     = dirname( dirname( dirname( __FILE__ ) ) );
		$this->root_url = plugins_url( basename( $this->base ) );
		$this->debug    = defined( 'WP_DEBUG' ) && WP_DEBUG;
		/**
		 * register
		 */
		add_action( 'init', array( $this, 'register' ) );
		/**
		 * save post
		 */
		add_action( 'save_post', array( $this, 'save_post_meta' ), 10, 3 );
	}

	/**
	 * Register the post type. Implemented by subclasses.
	 */
	abstract public function register();

	/**
	 * Render the meta box content for a fields group.
	 *
	 * @param WP_Post $post   Current post object.
	 * @param array   $fields Fields definition.
	 * @param string  $group  Fields group key.
	 */
	protected function get_meta_box_content( $post, $fields, $group ) {
		$content  = '';
		$basename = $this->options->get_option_name( $group );
		foreach ( $fields[ $group ] as $key => $data ) {
			$args = isset( $data['args'] ) ? $data['args'] : array();
			/**
			 * ID
			 */
			$args['id'] = $this->options->get_option_name( $group . '_' . $key );
			/**
			 * name
			 */
			$name = sprintf( '%s[%s]', $basename, $key );
			/**
			 * sanitize type
			 */
			$type = isset( $data['type'] ) ? $data['type'] : 'text';
			/**
			 * get value
			 */
			$value = get_post_meta( $post->ID, $args['id'], true );
			/**
			 * Handle select2
			 */
			if ( ! empty( $value ) && 'select2' == $type ) {
				$value = array(
					'value' => $value,
					'label' => get_the_title( $value ),
				);
			}
			/**
			 * Handle date
			 */
			if ( ! empty( $value ) && 'date' == $type ) {
				$value = date_i18n( 'Y-m-d', $value );
			}
			/**
			 * build
			 */
			$content .= sprintf( '<div class="iworks-build_a_house-row iworks-build_a_house-row-%s">', esc_attr( $key ) );
			$field = $this->options->get_field_by_type( $type, $name, $value, $args );
			if ( isset( $data['label'] ) && ! empty( $data['label'] ) ) {
				$label = sprintf(
					'<label for="%s">%s</label>',
					esc_attr( $args['id'] ),
					esc_html( $data['label'] )
				);
				if ( 'checkbox' === $type ) {
					/**
					 * checkbox first, then the label
					 */
					$content .= $field . $label;
				} else {
					$content .= $label . $field;
				}
			} else {
				$content .= $field;
			}
			if ( isset( $data['description'] ) ) {
				$content .= sprintf( '<p class="description">%s</p>', wp_kses_post( $data['description'] ) );
			}
			$content .= '</div>';
		}
		echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above.
	}

	/**
	 * Save post metadata when a post is saved.
	 *
	 * @param int    $post_id The post ID.
	 * @param post   $post The post object.
	 * @param bool   $update Whether this is an existing post being updated or not.
	 */
	public function save_post_meta_fields( $post_id, $post, $update, $fields ) {
		/*
		 * In production code, $slug should be set only once in the plugin,
		 * preferably as a class property, rather than in each function that needs it.
		 */
		$post_type = get_post_type( $post_id );
		// If this isn't a Copyricorrect post, don't update it.
		if ( $this->post_type_name != $post_type ) {
			return false;
		}
		foreach ( $fields as $group => $group_data ) {
			$post_key = $this->options->get_option_name( $group );
			if ( isset( $_POST[ $post_key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in save_post_meta before this call.
				/**
				 * nonce is verified and request is authorized in the
				 * caller (save_post_meta), values are sanitized below
				 */
				// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- verified and sanitized above/below.
				$post_data = wp_unslash( $_POST[ $post_key ] );
				foreach ( $group_data as $key => $data ) {
					$value = isset( $post_data[ $key ] ) ? $post_data[ $key ] : null;
					if ( is_string( $value ) ) {
						$value = trim( $value );
					} elseif ( is_array( $value ) ) {
						if (
							isset( $value['integer'] ) && 0 == $value['integer']
							&& isset( $value['fractional'] ) && 0 == $value['fractional']
						) {
							$value = null;
						}
					}
					$option_name = $this->options->get_option_name( $group . '_' . $key );
					if ( empty( $value ) ) {
						delete_post_meta( $post->ID, $option_name );
					} else {
						if ( isset( $data['type'] ) && 'date' == $data['type'] ) {
							$value = absint( strtotime( $value ) );
						} elseif ( is_string( $value ) ) {
							$value = sanitize_text_field( $value );
						}
						/**
						 * filter
						 */
						$value  = apply_filters( 'iworks_build_a_house_meta_value', $value, $post->ID, $option_name );
						$result = add_post_meta( $post->ID, $option_name, $value, true );
						if ( ! $result ) {
							update_post_meta( $post->ID, $option_name, $value );
						}
						do_action( 'iworks_build_a_house_posttype_update_post_meta', $post->ID, $option_name, $value, $key, $data );
					}
				}
			}
		}
		return true;
	}

	/**
	 * Check post type
	 *
	 * @since 1.0.0
	 *
	 * @param integer $post_ID Post ID to check.
	 * @returns boolean is correct post type or not
	 */
	public function check_post_type_by_id( $post_ID ) {
		$post = get_post( $post_ID );
		if ( empty( $post ) ) {
			return false;
		}
		if ( $this->post_type_name == $post->post_type ) {
			return true;
		}
		return false;
	}

	/**
	 * Return counter of published posts by post type.
	 *
	 * @since 1.0.0
	 * @return int Number of published posts.
	 */
	public function count() {
		if ( empty( $this->post_type_name ) ) {
			return 0;
		}
		$counter = wp_count_posts( $this->post_type_name );
		if ( ! is_object( $counter ) ) {
			return 0;
		}
		if ( isset( $counter->publish ) ) {
			return $counter->publish;
		}
		return 0;
	}

	/**
	 * Return the post type slug.
	 *
	 * @return string Post type slug.
	 */
	public function get_name() {
		return $this->post_type_name;
	}
}

