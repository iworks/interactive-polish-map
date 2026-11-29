<?php
class InteractivePolishMapWidget extends WP_Widget {

	private $options;

	/** constructor */
	function __construct() {
		parent::__construct(
			__CLASS__,
			$name = __( 'Interactive Polish Map', 'interactive-polish-map' ),
			array(
				'description' => __( 'Widget is used to place interactive polish map.', 'interactive-polish-map' ),
				'classname'   => 'interactive_polish_map',
			)
		);
		/**
		 * Settings
		 */
		$this->options = iworks_interactive_polish_map_get_options_object();
	}

	/** @see WP_Widget::widget */
	function widget( $args, $instance ) {
		$title   = isset( $instance['title'] ) ? apply_filters( 'widget_title', $instance['title'] ) : '';
		$content = $args['before_widget'];
		$content .= $args['before_title'] . $title . $args['after_title'];
		$content .= do_shortcode(
			sprintf(
				'[interactive-polish-map style="%s" menu="%s"]',
				isset( $instance['type'] ) ? absint( $instance['type'] ) : 400,
				isset( $instance['menu'] ) ? sanitize_text_field( $instance['menu'] ) : 'after'
			)
		);
		$content .= $args['after_widget'];
		echo $content; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts above.
	}

	public function update( $new_instance, $old_instance ) {
		$instance = $old_instance;
		foreach ( array( 'title', 'type', 'menu' ) as $key ) {
			$instance[ $key ] = wp_strip_all_tags( $new_instance[ $key ] );
		}
		return $instance;
	}

	/** @see WP_Widget::form */
	public function form( $instance ) {
		/**
		 * title
		 */
		printf(
			'<p><label for="%s">%s <input class="widefat" id="%s" name="%s" type="text" value="%s" /></label></p>',
			$this->get_field_id( 'title' ),
			__( 'Title:' ),
			$this->get_field_id( 'title' ),
			$this->get_field_name( 'title' ),
			isset( $instance['title'] ) ? esc_attr( $instance['title'] ) : ''
		);
		/**
		 * type
		 */
		$current = '400';
		if ( isset( $instance['type'] ) && ! empty( $instance['type'] ) ) {
			$current = $instance['type'];
		}
		printf(
			'<p><label for="%s">%s <input type="number" id="%s" name="%s" value="%d" /></label></p>',
			$this->get_field_id( 'type' ),
			__( 'Map width', 'interactive-polish-map' ),
			$this->get_field_id( 'type' ),
			$this->get_field_name( 'type' ),
			$current
		);
		/**
		 * menu
		 */
		$current = 'standard';
		if ( isset( $instance['menu'] ) && ! empty( $instance['menu'] ) ) {
			$current = $instance['menu'];
		}
		$current = apply_filters( 'iworks_interactive_polish_map_menu_legacy', $current );

		$select = '';
		foreach ( $this->options->get_values( 'menu' )  as $value => $data ) {
			$select .= sprintf(
				'<option value="%s"%s>%s</option>',
				esc_attr( $value ),
				( $value == $current ) ? ' selected="selected"' : '',
				esc_html( $data['label'] )
			);
		}
		printf(
			'<p><label for="%s">%s <select id="%s" name="%s">%s</select></label></p>',
			$this->get_field_id( 'menu' ),
			__( 'Display list', 'interactive-polish-map' ),
			$this->get_field_id( 'menu' ),
			$this->get_field_name( 'menu' ),
			$select
		);
	}

}

