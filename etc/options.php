<?php
/**
 * Interactive Polish Map — options configuration.
 *
 * Defines the plugin settings page structure, fields, sanitizers
 * and the assistance metaboxes.
 *
 * @package interactive-polish-map
 */

if ( ! defined( 'ABSPATH' ) ) {
	die;
}

/**
 * Define the plugin options structure.
 *
 * @return array Options definition consumed by the iWorks Options class.
 */
function iworks_interactive_polish_map_options() {
	$options = array();
	/**
	 * main settings
	 */
	$options['index'] = array(
		'use_tabs'        => false,
		'version'         => '0.0',
		'page_title'      => __( 'Default maps appearance', 'interactive-polish-map' ),
		'menu_title'      => __( 'Maps', 'interactive-polish-map' ),
		'menu'            => 'theme',
		'enqueue_scripts' => array(
			'interactive_polish_map-admin-js',
		),
		'enqueue_styles'  => array(
			'interactive_polish_map-admin',
			'interactive-polish-map',
		),
		'options'         => array(
			array(
				'name'              => 'size',
				'type'              => 'number',
				'class'             => 'small-text slider',
				'th'                => __( 'Map Size', 'interactive-polish-map' ),
				'label'             => __( 'px', 'interactive-polish-map' ),
				'default'           => 500,
				'min'               => 120,
				'max'               => 1200,
				'sanitize_callback' => 'absint',
			),
			array(
				'name'              => 'menu',
				'type'              => 'radio',
				'th'                => __( 'Voivodeships List Position', 'interactive-polish-map' ),
				'default'           => 'after',
				'radio'             => array(
					'hide'                => array( 'label' => __( 'Hidden', 'interactive-polish-map' ) ),
					'left'                => array( 'label' => __( 'On left', 'interactive-polish-map' ) ),
					'right'               => array( 'label' => __( 'On right', 'interactive-polish-map' ) ),
					'before'              => array( 'label' => __( 'Before', 'interactive-polish-map' ) ),
					'after'               => array( 'label' => __( 'After', 'interactive-polish-map' ) ),
					'after-two-columns'   => array( 'label' => __( 'After two columns', 'interactive-polish-map' ) ),
					'after-three-columns' => array( 'label' => __( 'After three columns', 'interactive-polish-map' ) ),
				),
				'sanitize_callback' => 'iworks_interactive_polish_map_sanitize_menu',
			),
			array(
				'name'              => 'style',
				'type'              => 'radio',
				'th'                => __( 'Color Style', 'interactive-polish-map' ),
				'default'           => 'default',
				'radio'             => array(
					'default' => array( 'label' => __( 'Default', 'interactive-polish-map' ) ),
					'own'     => array( 'label' => __( 'My own', 'interactive-polish-map' ) ),
					'auto'    => array( 'label' => __( 'Auto Adjust', 'interactive-polish-map' ) ),
				),
				'sanitize_callback' => 'iworks_interactive_polish_map_sanitize_style',
			),
			array(
				'name'              => 'color',
				'type'              => 'wpColorPicker',
				'class'             => 'short-text',
				'th'                => __( 'Foreground color', 'interactive-polish-map' ),
				'sanitize_callback' => 'sanitize_hex_color',
				'default'           => '#4d80b3',
				'use_name_as_id'    => true,
			),
			array(
				'name'              => 'border',
				'type'              => 'wpColorPicker',
				'class'             => 'short-text',
				'th'                => __( 'Border Color', 'interactive-polish-map' ),
				'sanitize_callback' => 'sanitize_hex_color',
				'default'           => '#666',
				'use_name_as_id'    => true,
			),
		),
		'metaboxes'       => array(
			'assistance' => array(
				'title'    => __( 'We are waiting for your message', 'interactive-polish-map' ),
				'callback' => 'iworks_interactive_polish_map_options_need_assistance',
				'context'  => 'side',
				'priority' => 'core',
			),
			'love'       => array(
				'title'    => __( 'I love what I do!', 'interactive-polish-map' ),
				'callback' => 'iworks_interactive_polish_map_options_loved_this_plugin',
				'context'  => 'side',
				'priority' => 'core',
			),
		),
		'provinces'       => array(
			'dolnoslaskie'        => 'Województwo Dolnośląskie',
			'kujawsko_pomorskie'  => 'Województwo Kujawsko-Pomorskie',
			'lubelskie'           => 'Województwo Lubelskie',
			'lubuskie'            => 'Województwo Lubuskie',
			'lodzkie'             => 'Województwo Łódzkie',
			'malopolskie'         => 'Województwo Małopolskie',
			'mazowieckie'         => 'Województwo Mazowieckie',
			'opolskie'            => 'Województwo Opolskie',
			'podkarpackie'        => 'Województwo Podkarpackie',
			'podlaskie'           => 'Województwo Podlaskie',
			'pomorskie'           => 'Województwo Pomorskie',
			'slaskie'             => 'Województwo Śląskie',
			'swietokrzyskie'      => 'Województwo Świętokrzyskie',
			'warminsko_mazurskie' => 'Województwo Warmińsko-Mazurskie',
			'wielkopolskie'       => 'Województwo Wielkopolskie',
			'zachodniopomorskie'  => 'Województwo Zachodniopomorskie',
		),
	);
	return $options;
}

/**
 * Render the "We are waiting for your message" assistance metabox.
 *
 * @param object $iworks_interactive_polish_map Plugin instance.
 */
function iworks_interactive_polish_map_options_need_assistance( $iworks_interactive_polish_map ) {
	$content = apply_filters( 'iworks_rate_assistance', '', 'interactive-polish-map' );
	if ( ! empty( $content ) ) {
		echo wp_kses_post( $content );
		return;
	}

	?>
<p><?php esc_html_e( 'We are waiting for your message', 'interactive-polish-map' ); ?></p>
<ul>
	<li><a href="<?php echo esc_url( _x( 'https://wordpress.org/support/plugin/interactive-polish-map/', 'link to support forum on WordPress.org', 'interactive-polish-map' ) ); ?>"><?php esc_html_e( 'WordPress Help Forum', 'interactive-polish-map' ); ?></a></li>
</ul>
	<?php
}

/**
 * Render the "I love what I do!" metabox.
 *
 * @param object $iworks_interactive_polish_map Plugin instance.
 */
function iworks_interactive_polish_map_options_loved_this_plugin( $iworks_interactive_polish_map ) {
	$content = apply_filters( 'iworks_rate_love', '', 'interactive-polish-map' );
	if ( ! empty( $content ) ) {
		echo wp_kses_post( $content );
		return;
	}
	?>
<p><?php esc_html_e( 'Below are some links to help spread this plugin to other users', 'interactive-polish-map' ); ?></p>
<ul>
	<li><a href="https://wordpress.org/support/plugin/interactive-polish-map/reviews/#new-post"><?php esc_html_e( 'Give it a five stars on WordPress.org', 'interactive-polish-map' ); ?></a></li>
	<li><a href="<?php echo esc_url( _x( 'https://wordpress.org/plugins/interactive-polish-map/', 'plugin home page on WordPress.org', 'interactive-polish-map' ) ); ?>"><?php esc_html_e( 'Link to it so others can easily find it', 'interactive-polish-map' ); ?></a></li>
</ul>
	<?php
}

/**
 * Allowlist sanitizer for the "menu" radio option.
 *
 * @param string $value Raw value.
 * @return string Valid value or default.
 */
function iworks_interactive_polish_map_sanitize_menu( $value ) {
	$allowed = array( 'hide', 'left', 'right', 'before', 'after', 'after-two-columns', 'after-three-columns' );
	return in_array( $value, $allowed, true ) ? $value : 'after';
}

/**
 * Allowlist sanitizer for the "style" radio option.
 *
 * @param string $value Raw value.
 * @return string Valid value or default.
 */
function iworks_interactive_polish_map_sanitize_style( $value ) {
	$allowed = array( 'default', 'own', 'auto' );
	return in_array( $value, $allowed, true ) ? $value : 'default';
}
