<?php

/*

Copyright 2016-2017 Marcin Pietrzak (marcin@iworks.pl)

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

if ( class_exists( 'iworks' ) ) {
	return;
}

/**
 * Base iWorks plugin class — shared helpers for paths, versions and
 * meta-box field rendering.
 */
class iworks {

	/**
	 * Asset suffix: '' in dev mode, '.min' in production.
	 *
	 * @var string $dev
	 */
	protected $dev;

	/**
	 * Meta key prefix.
	 *
	 * @var string $meta_prefix
	 */
	protected $meta_prefix = '_';

	/**
	 * Plugin base directory.
	 *
	 * @var string $base
	 */
	protected $base;

	/**
	 * Plugin directory name.
	 *
	 * @var string $dir
	 */
	protected $dir;

	/**
	 * Plugin version.
	 *
	 * @var string $version
	 */
	protected $version;

	/**
	 * Constructor — sets static settings.
	 */
	public function __construct() {
		/**
		 * static settings
		 */
		$this->dev  = ( defined( 'IWORKS_DEV_MODE' ) && IWORKS_DEV_MODE ) ? '' : '.min';
		$this->base = dirname( __FILE__ );
		$this->dir  = basename( dirname( $this->base ) );
	}

	/**
	 * Return the plugin version, or a cache-busting value in dev mode.
	 *
	 * @param string|null $file Optional file path for a content-hash version.
	 * @return string Version string.
	 */
	public function get_version( $file = null ) {
		if ( defined( 'IWORKS_DEV_MODE' ) && IWORKS_DEV_MODE ) {
			if ( null != $file ) {
				$file = dirname( $this->base ) . $file;
				if ( is_file( $file ) ) {
					return md5_file( $file );
				}
			}
			return wp_rand( 0, PHP_INT_MAX );
		}
		return $this->version;
	}

	/**
	 * Return a prefixed, sanitized meta key name.
	 *
	 * @param string $name Meta name.
	 * @return string Prefixed meta key.
	 */
	public function get_meta_name( $name ) {
		return sprintf( '%s_%s', $this->meta_prefix, sanitize_title( $name ) );
	}

	/**
	 * Return the registered post type slug.
	 *
	 * @return string Post type slug.
	 */
	public function get_post_type() {
		return $this->post_type;
	}

	/**
	 * Return the capability required by this plugin.
	 *
	 * @return string Capability name.
	 */
	public function get_this_capability() {
		return $this->capability;
	}

	/**
	 * Build a slugified, class-prefixed name.
	 *
	 * @param string $name Name to slugify.
	 * @return string Slug.
	 */
	private function slug_name( $name ) {
		return preg_replace( '/[_ ]+/', '-', strtolower( __CLASS__ . '_' . $name ) );
	}

	/**
	 * Fetch a post meta value with a prefixed key.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $meta_key Meta name (unprefixed).
	 * @return mixed Meta value.
	 */
	public function get_post_meta( $post_id, $meta_key ) {
		return get_post_meta( $post_id, $this->get_meta_name( $meta_key ), true );
	}

	/**
	 * Print an admin meta-box table with the given fields.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $fields  Fields definition.
	 */
	protected function print_table_body( $post_id, $fields ) {
		echo '<table class="widefat striped"><tbody>';
		foreach ( $fields as $name => $data ) {
			$key   = $this->get_meta_name( $name );
			$value = $this->get_post_meta( $post_id, $name );
			/**
			 * extra
			 */
			$extra = isset( $data['placeholder'] ) ? sprintf( ' placeholder="%s" ', esc_attr( $data['placeholder'] ) ) : '';
			foreach ( array( 'placeholder', 'style', 'class', 'id' ) as $extra_key ) {
				if ( isset( $data[ $extra_key ] ) ) {
					$extra .= sprintf( ' min="%d" ', esc_attr( $data[ $extra_key ] ) );
				}
			}
			/**
			 * start row
			 */
			echo '<tr>';
			printf( '<th scope="row" style="width: 130px">%s</th>', esc_html( $data['title'] ) );
			echo '<td>';
			switch ( $data['type'] ) {
				case 'number':
					foreach ( array( 'min', 'max', 'step' ) as $extra_key ) {
						if ( isset( $data[ $extra_key ] ) ) {
							$extra .= sprintf( ' min="%d" ', intval( $data[ $extra_key ] ) );
						}
					}
					printf(
						'<input type="number" name="%s" value="%d" %s />',
						esc_attr( $key ),
						intval( $value ),
						$extra // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributes escaped/intval'd at build time above.
					);
					break;
				case 'date':
					$date = intval( $this->get_post_meta( $post_id, $name ) );
					if ( empty( $date ) ) {
						$date = strtotime( 'now' );
					}
					printf(
						'<input type="text" class="datepicker" name="%s" value="%s" />',
						esc_attr( $this->get_meta_name( $name ) ),
						esc_attr( $date )
					);
					break;
			}
			echo '</td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Return the absolute path of a module file.
	 *
	 * @param string $filename Module file name.
	 * @param string $vendor   Vendor directory name.
	 * @return string Resolved file path.
	 */
	protected function get_module_file( $filename, $vendor = 'iworks' ) {
		return realpath(
			sprintf(
				'%s/%s/%s/%s.php',
				$this->base,
				$vendor,
				$this->dir,
				$filename
			)
		);
	}

	/**
	 * Print an escaped heading.
	 *
	 * @param string $text Heading text.
	 */
	protected function html_title( $text ) {
		printf( '<h1 class="wp-heading-inline">%s</h1>', esc_html( $text ) );
	}

	/**
	 * Load a template part, falling back to the plugin's template-parts
	 * directory.
	 *
	 * @param string     $slug Template slug.
	 * @param string|null $name Template name.
	 * @param array      $args Template arguments.
	 */
	protected function load_template( $slug, $name = null, $args = array() ) {
		$template = get_template_part( $slug, $name );
		if ( false === $template ) {
			$file = sprintf(
				'%s/assets/template-parts/%s%s%s.php',
				$this->base,
				preg_replace( '/build-a-house\//', '', $slug ),
				empty( $name ) ? '' : '-',
				empty( $name ) ? '' : $name
			);
			load_template( $file, false, $args );
		}
	}
}
