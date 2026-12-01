<?php
/**
 * Elementor widget classes (loaded by includes/elementor.php once Elementor is ready).
 * Every part can be styled from the widget's Style tab, on top of the chosen look.
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable Generic.Files.OneObjectStructurePerFile.MultipleFound, WordPress.Files.FileName -- small widgets and their shared controls in one file.

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Typography;

/**
 * Controls shared by the Break Pages widgets.
 */
trait LAVABP_Elementor_Controls {

	/**
	 * Selector inside this widget's Break Pages wrapper.
	 *
	 * @param string $sel Selector(s), comma separated.
	 * @return string
	 */
	protected function lbp_sel( $sel = '' ) {
		if ( '' === $sel ) {
			return '{{WRAPPER}} .lavabp';
		}
		$out = array();
		foreach ( explode( ',', $sel ) as $part ) {
			$out[] = '{{WRAPPER}} .lavabp ' . trim( $part );
		}
		return implode( ', ', $out );
	}

	/**
	 * Look, layout and image options (Content tab).
	 *
	 * @param string $look_default_label Label for "no override".
	 * @param bool   $layouts            Offer header layouts.
	 * @param string $layout_default     Label for the default layout.
	 */
	protected function lbp_look_controls( $look_default_label, $layouts = true, $layout_default = '' ) {
		$this->add_control(
			'lbp_look',
			array(
				'label'       => __( 'Look', 'lavacards-break-pages' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => array( '' => $look_default_label ) + lavabp_look_names(),
				'description' => __( 'Start from a look, then change anything on the Style tab. "My theme\'s look" is the plainest start.', 'lavacards-break-pages' ),
			)
		);
		if ( $layouts ) {
			$this->add_control(
				'lbp_layout',
				array(
					'label'   => __( 'Header layout', 'lavacards-break-pages' ),
					'type'    => Controls_Manager::SELECT,
					'default' => '',
					'options' => array( '' => $layout_default ? $layout_default : __( 'Default', 'lavacards-break-pages' ) ) + lavabp_layouts(),
				)
			);
		}
		$this->add_control(
			'lbp_no_image',
			array(
				'label'        => __( 'Hide the image', 'lavacards-break-pages' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);
	}

	/**
	 * Switches that hide parts with CSS.
	 *
	 * @param array $parts Key => array( label, selector ).
	 */
	protected function lbp_hide_controls( $parts ) {
		$this->add_control(
			'lbp_hide_heading',
			array(
				'label'     => __( 'Hide', 'lavacards-break-pages' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		foreach ( $parts as $key => $part ) {
			$this->add_control(
				'lbp_hide_' . $key,
				array(
					'label'        => $part[0],
					'type'         => Controls_Manager::SWITCHER,
					'return_value' => 'none',
					'default'      => '',
					'selectors'    => array( $this->lbp_sel( $part[1] ) => 'display: {{VALUE}} !important;' ),
				)
			);
		}
	}

	/**
	 * Wording overrides.
	 *
	 * @param array $keys Label keys.
	 */
	protected function lbp_label_controls( $keys ) {
		$defaults = lavabp_label_defaults();
		$this->start_controls_section( 'lbp_wording', array( 'label' => __( 'Wording', 'lavacards-break-pages' ) ) );
		foreach ( $keys as $key ) {
			if ( ! isset( $defaults[ $key ] ) ) {
				continue;
			}
			$this->add_control(
				'lbp_label_' . $key,
				array(
					'label'       => $defaults[ $key ][1],
					'type'        => Controls_Manager::TEXT,
					'default'     => '',
					'placeholder' => lavabp_label( $key ),
				)
			);
		}
		$this->end_controls_section();
	}

	/**
	 * The display overrides for this render.
	 *
	 * @param array $s Settings.
	 * @return array
	 */
	protected function lbp_view( $s ) {
		$labels = array();
		foreach ( $s as $key => $value ) {
			if ( 0 === strpos( $key, 'lbp_label_' ) && is_string( $value ) && '' !== trim( $value ) ) {
				$labels[ substr( $key, 10 ) ] = $value;
			}
		}
		return array(
			'look'      => isset( $s['lbp_look'] ) ? (string) $s['lbp_look'] : '',
			'layout'    => isset( $s['lbp_layout'] ) ? (string) $s['lbp_layout'] : '',
			'no_image'  => ! empty( $s['lbp_no_image'] ),
			'labels'    => $labels,
			'no_custom' => true,
		);
	}

	/**
	 * Background, padding, border, corners and shadow for a box.
	 *
	 * @param string $id   Control prefix.
	 * @param string $sel  Selector (inside the wrapper; '' = the wrapper).
	 * @param array  $opts { margin: bool, hover: bool }.
	 */
	protected function lbp_box( $id, $sel, $opts = array() ) {
		$selector = $this->lbp_sel( $sel );
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => $id . '_bg',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => $selector,
			)
		);
		$this->add_responsive_control(
			$id . '_padding',
			array(
				'label'      => __( 'Padding', 'lavacards-break-pages' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array( $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		if ( ! empty( $opts['margin'] ) ) {
			$this->add_responsive_control(
				$id . '_margin',
				array(
					'label'      => __( 'Margin', 'lavacards-break-pages' ),
					'type'       => Controls_Manager::DIMENSIONS,
					'size_units' => array( 'px', 'em', '%' ),
					'selectors'  => array( $selector => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
				)
			);
		}
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => $id . '_border',
				'selector' => $selector,
			)
		);
		$this->add_responsive_control(
			$id . '_radius',
			array(
				'label'      => __( 'Corner radius', 'lavacards-break-pages' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => $id . '_shadow',
				'selector' => $selector,
			)
		);
	}

	/**
	 * Font, colour and text shadow for text.
	 *
	 * @param string $id    Control prefix.
	 * @param string $sel   Selector(s) inside the wrapper.
	 * @param string $label Heading shown above (optional).
	 */
	protected function lbp_text( $id, $sel, $label = '' ) {
		if ( $label ) {
			$this->add_control(
				$id . '_heading',
				array(
					'label'     => $label,
					'type'      => Controls_Manager::HEADING,
					'separator' => 'before',
				)
			);
		}
		$selector = $this->lbp_sel( $sel );
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => $id . '_typo',
				'selector' => $selector,
			)
		);
		$this->add_control(
			$id . '_color',
			array(
				'label'     => __( 'Colour', 'lavacards-break-pages' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $selector => 'color: {{VALUE}}; -webkit-text-fill-color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			array(
				'name'     => $id . '_tshadow',
				'selector' => $selector,
			)
		);
	}

	/**
	 * A style section.
	 *
	 * @param string   $id    Section ID.
	 * @param string   $label Label.
	 * @param callable $callback    Adds the controls.
	 * @param array    $cond  Condition (optional).
	 */
	protected function lbp_section( $id, $label, $callback, $cond = array() ) {
		$args = array(
			'label' => $label,
			'tab'   => Controls_Manager::TAB_STYLE,
		);
		if ( $cond ) {
			$args['condition'] = $cond;
		}
		$this->start_controls_section( $id, $args );
		call_user_func( $callback );
		$this->end_controls_section();
	}

	/**
	 * Style for a button (normal and hover).
	 *
	 * @param string $id  Control prefix.
	 * @param string $sel Selector inside the wrapper.
	 */
	protected function lbp_button( $id, $sel ) {
		$selector = $this->lbp_sel( $sel );
		$hover    = $this->lbp_sel( str_replace( ',', ':hover,', $sel ) . ':hover' );
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => $id . '_typo',
				'selector' => $selector,
			)
		);
		$this->start_controls_tabs( $id . '_tabs' );
		foreach ( array(
			'normal' => array( __( 'Normal', 'lavacards-break-pages' ), $selector ),
			'hover'  => array( __( 'Hover', 'lavacards-break-pages' ), $hover ),
		) as $state => $info ) {
			$this->start_controls_tab( $id . '_tab_' . $state, array( 'label' => $info[0] ) );
			$this->add_control(
				$id . '_color_' . $state,
				array(
					'label'     => __( 'Text colour', 'lavacards-break-pages' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $info[1] => 'color: {{VALUE}} !important; -webkit-text-fill-color: {{VALUE}};' ),
				)
			);
			$this->add_group_control(
				Group_Control_Background::get_type(),
				array(
					'name'     => $id . '_bg_' . $state,
					'types'    => array( 'classic', 'gradient' ),
					'selector' => $info[1],
				)
			);
			$this->add_control(
				$id . '_bordercolor_' . $state,
				array(
					'label'     => __( 'Border colour', 'lavacards-break-pages' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $info[1] => 'border-color: {{VALUE}};' ),
				)
			);
			$this->add_group_control(
				Group_Control_Box_Shadow::get_type(),
				array(
					'name'     => $id . '_shadow_' . $state,
					'selector' => $info[1],
				)
			);
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => $id . '_border',
				'selector'  => $selector,
				'separator' => 'before',
			)
		);
		$this->add_responsive_control(
			$id . '_radius',
			array(
				'label'      => __( 'Corner radius', 'lavacards-break-pages' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			$id . '_padding',
			array(
				'label'      => __( 'Padding', 'lavacards-break-pages' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			$id . '_full',
			array(
				'label'        => __( 'Full width', 'lavacards-break-pages' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'block',
				'selectors'    => array( $selector => 'display: {{VALUE}}; width: 100%; text-align: center; transform: none;' ),
			)
		);
	}

	/**
	 * Text alignment control.
	 *
	 * @param string $id        Control ID.
	 * @param string $sel       Selector inside the wrapper.
	 * @param bool   $flex      Also align flex children.
	 */
	protected function lbp_align( $id, $sel, $flex = false ) {
		$this->add_responsive_control(
			$id,
			array(
				'label'                => __( 'Alignment', 'lavacards-break-pages' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'left'   => array(
						'title' => __( 'Left', 'lavacards-break-pages' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Centre', 'lavacards-break-pages' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'lavacards-break-pages' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors_dictionary' => array(
					'left'   => 'text-align: left;' . ( $flex ? ' align-items: flex-start;' : '' ),
					'center' => 'text-align: center;' . ( $flex ? ' align-items: center;' : '' ),
					'right'  => 'text-align: right;' . ( $flex ? ' align-items: flex-end;' : '' ),
				),
				'selectors'            => array( $this->lbp_sel( $sel ) => '{{VALUE}}' ),
			)
		);
	}

	/**
	 * A size slider writing one CSS property (or variable).
	 *
	 * @param string $id    Control ID.
	 * @param string $label Label.
	 * @param string $sel   Selector inside the wrapper ('' = the wrapper).
	 * @param string $prop  CSS property.
	 * @param array  $units Units => array( min, max ).
	 * @param array  $extra Extra control args (condition…).
	 */
	protected function lbp_slider( $id, $label, $sel, $prop, $units, $extra = array() ) {
		$range = array();
		foreach ( $units as $unit => $mm ) {
			$range[ $unit ] = array(
				'min' => $mm[0],
				'max' => $mm[1],
			);
		}
		$this->add_responsive_control(
			$id,
			array_merge(
				array(
					'label'      => $label,
					'type'       => Controls_Manager::SLIDER,
					'size_units' => array_keys( $units ),
					'range'      => $range,
					'selectors'  => array( $this->lbp_sel( $sel ) => $prop . ': {{SIZE}}{{UNIT}};' ),
				),
				$extra
			)
		);
	}

	/**
	 * A colour picker writing one CSS property.
	 *
	 * @param string $id    Control ID.
	 * @param string $label Label.
	 * @param string $sel   Selector inside the wrapper.
	 * @param string $prop  CSS property (or "prop1; prop2" pattern with {{VALUE}}).
	 */
	protected function lbp_color( $id, $label, $sel, $prop ) {
		$this->add_control(
			$id,
			array(
				'label'     => $label,
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->lbp_sel( $sel ) => false !== strpos( $prop, '{{VALUE}}' ) ? $prop : $prop . ': {{VALUE}};' ),
			)
		);
	}

	/**
	 * Status, countdown, date, stats and button sections (show header or card).
	 *
	 * @param bool $actions Include Add to calendar / Share.
	 */
	protected function lbp_detail_sections( $actions = true ) {
		$this->lbp_section(
			'lbp_s_title',
			__( 'Title', 'lavacards-break-pages' ),
			function () {
				$this->lbp_text( 'lbp_title', '.lavabp-title, .lavabp-title a' );
				$this->lbp_color( 'lbp_title_hover', __( 'Link hover colour', 'lavacards-break-pages' ), '.lavabp-title a:hover', 'color: {{VALUE}}; -webkit-text-fill-color: {{VALUE}};' );
				$this->lbp_slider(
					'lbp_title_gap',
					__( 'Space below', 'lavacards-break-pages' ),
					'.lavabp-title',
					'margin-bottom',
					array(
						'px' => array( 0, 60 ),
						'em' => array( 0, 4 ),
					)
				);
			}
		);
		$this->lbp_section(
			'lbp_s_badge',
			__( 'Status badge', 'lavacards-break-pages' ),
			function () {
				$this->lbp_text( 'lbp_badge', '.lavabp-badge' );
				$this->lbp_color( 'lbp_badge_bg', __( 'Background', 'lavacards-break-pages' ), '.lavabp-badge', 'background' );
				$this->lbp_color( 'lbp_badge_live_color', __( 'Live: text colour', 'lavacards-break-pages' ), '.lavabp-badge--live', 'color: {{VALUE}}; -webkit-text-fill-color: {{VALUE}};' );
				$this->lbp_color( 'lbp_badge_live_bg', __( 'Live: background', 'lavacards-break-pages' ), '.lavabp-badge--live', 'background' );
				$this->add_responsive_control(
					'lbp_badge_padding',
					array(
						'label'      => __( 'Padding', 'lavacards-break-pages' ),
						'type'       => Controls_Manager::DIMENSIONS,
						'size_units' => array( 'px', 'em' ),
						'selectors'  => array( $this->lbp_sel( '.lavabp-badge' ) => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; display: inline-block;' ),
					)
				);
				$this->lbp_slider( 'lbp_badge_radius', __( 'Corner radius', 'lavacards-break-pages' ), '.lavabp-badge', 'border-radius', array( 'px' => array( 0, 50 ) ) );
			}
		);
		$this->lbp_section(
			'lbp_s_countdown',
			__( 'Countdown', 'lavacards-break-pages' ),
			function () {
				$this->lbp_text( 'lbp_cd_label', '.lavabp-cd-label', __( '"Starts in"', 'lavacards-break-pages' ) );
				$this->lbp_text( 'lbp_cd_time', '.lavabp-cd-time, .lavabp-cd-time b', __( 'Time', 'lavacards-break-pages' ) );
			}
		);
		$this->lbp_section(
			'lbp_s_time',
			__( 'Date and time', 'lavacards-break-pages' ),
			function () {
				$this->lbp_text( 'lbp_time', '.lavabp-time' );
			}
		);
		$this->lbp_section(
			'lbp_s_stats',
			__( 'Spots left and price', 'lavacards-break-pages' ),
			function () {
				$this->lbp_text( 'lbp_stats', '.lavabp-stats' );
				$this->lbp_color( 'lbp_stats_strong', __( 'Spots left colour', 'lavacards-break-pages' ), '.lavabp-stats strong', 'color: {{VALUE}}; -webkit-text-fill-color: {{VALUE}}; background: none;' );
				$this->add_control(
					'lbp_prog_heading',
					array(
						'label'     => __( 'Sold bar', 'lavacards-break-pages' ),
						'type'      => Controls_Manager::HEADING,
						'separator' => 'before',
					)
				);
				$this->lbp_color( 'lbp_prog_track', __( 'Track colour', 'lavacards-break-pages' ), '.lavabp-progress', 'background' );
				$this->lbp_color( 'lbp_prog_bar', __( 'Bar colour', 'lavacards-break-pages' ), '.lavabp-progress__bar', 'background' );
				$this->lbp_slider( 'lbp_prog_h', __( 'Height', 'lavacards-break-pages' ), '.lavabp-progress', 'height', array( 'px' => array( 2, 24 ) ) );
				$this->lbp_slider(
					'lbp_prog_w',
					__( 'Width', 'lavacards-break-pages' ),
					'.lavabp-progress',
					'max-width',
					array(
						'px' => array( 60, 900 ),
						'%'  => array( 10, 100 ),
					)
				);
				$this->add_control(
					'lbp_low_heading',
					array(
						'label'     => __( '"Only 3 spots left!" badge', 'lavacards-break-pages' ),
						'type'      => Controls_Manager::HEADING,
						'separator' => 'before',
					)
				);
				$this->add_group_control(
					Group_Control_Typography::get_type(),
					array(
						'name'     => 'lbp_low_typo',
						'selector' => $this->lbp_sel( '.lavabp-low__badge' ),
					)
				);
				$this->lbp_color( 'lbp_low_color', __( 'Text colour', 'lavacards-break-pages' ), '.lavabp-low__badge', 'color' );
				$this->lbp_color( 'lbp_low_bg', __( 'Background', 'lavacards-break-pages' ), '.lavabp-low__badge', 'background' );
			}
		);
		$this->lbp_section(
			'lbp_s_button',
			__( 'Join button', 'lavacards-break-pages' ),
			function () {
				$this->lbp_button( 'lbp_btn', '.lavabp-btn' );
			}
		);
		if ( $actions ) {
			$this->lbp_section(
				'lbp_s_actions',
				__( 'Add to calendar and Share', 'lavacards-break-pages' ),
				function () {
					$this->lbp_text( 'lbp_act', '.lavabp-actions, .lavabp-actions summary, .lavabp-actions a, .lavabp-share' );
				}
			);
		}
	}

	/**
	 * Spot grid sections.
	 */
	protected function lbp_spot_sections() {
		$this->lbp_section(
			'lbp_s_spots_h',
			__( 'Spots heading', 'lavacards-break-pages' ),
			function () {
				$this->lbp_text( 'lbp_sh', '.lavabp-h' );
				$this->lbp_color( 'lbp_sh_bg', __( 'Background', 'lavacards-break-pages' ), '.lavabp-h', 'background' );
				$this->lbp_slider( 'lbp_sh_gap', __( 'Space below', 'lavacards-break-pages' ), '.lavabp-h', 'margin-bottom', array( 'px' => array( 0, 60 ) ) );
				$this->lbp_align( 'lbp_sh_align', '.lavabp-spots' );
			}
		);
		$this->lbp_section(
			'lbp_s_grid',
			__( 'Spot grid', 'lavacards-break-pages' ),
			function () {
				$this->add_responsive_control(
					'lbp_grid_cols',
					array(
						'label'     => __( 'Columns', 'lavacards-break-pages' ),
						'type'      => Controls_Manager::NUMBER,
						'min'       => 1,
						'max'       => 8,
						'selectors' => array( $this->lbp_sel( '.lavabp-grid' ) => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr)) !important;' ),
					)
				);
				$this->lbp_slider( 'lbp_grid_gap', __( 'Gap', 'lavacards-break-pages' ), '.lavabp-grid', 'gap', array( 'px' => array( 0, 40 ) ) );
				$this->lbp_box( 'lbp_spotsbox', '.lavabp-spots', array( 'margin' => true ) );
			}
		);
		$this->lbp_section(
			'lbp_s_tile',
			__( 'Spot tiles', 'lavacards-break-pages' ),
			function () {
				$this->lbp_box( 'lbp_tile', '.lavabp-spot' );
				$this->lbp_slider( 'lbp_tile_h', __( 'Minimum height', 'lavacards-break-pages' ), '.lavabp-spot', 'min-height', array( 'px' => array( 0, 300 ) ) );
				$this->add_control(
					'lbp_tile_rotate',
					array(
						'label'        => __( 'Straighten tiles', 'lavacards-break-pages' ),
						'type'         => Controls_Manager::SWITCHER,
						'return_value' => 'none',
						'description'  => __( 'Some looks tilt their tiles a little.', 'lavacards-break-pages' ),
						'selectors'    => array( $this->lbp_sel( '.lavabp-spot' ) => 'rotate: {{VALUE}};' ),
					)
				);
				$this->lbp_align( 'lbp_tile_align', '.lavabp-spot', true );
				$this->lbp_text( 'lbp_tname', '.lavabp-spot__name', __( 'Spot name', 'lavacards-break-pages' ) );
				$this->lbp_text( 'lbp_tmore', '.lavabp-spot__more', __( 'Rest of the name', 'lavacards-break-pages' ) );
				$this->lbp_text( 'lbp_tprice', '.lavabp-spot__price', __( 'Price', 'lavacards-break-pages' ) );
				$this->lbp_text( 'lbp_tstate', '.lavabp-spot__state', __( '"Available" / "Sold"', 'lavacards-break-pages' ) );
			}
		);
		$this->lbp_section(
			'lbp_s_sold',
			__( 'Sold spots', 'lavacards-break-pages' ),
			function () {
				$sold = '.lavabp-spot.is-sold:not(.is-tally)';
				$this->add_group_control(
					Group_Control_Background::get_type(),
					array(
						'name'     => 'lbp_sold_bg',
						'types'    => array( 'classic', 'gradient' ),
						'selector' => $this->lbp_sel( $sold ),
					)
				);
				$this->lbp_color( 'lbp_sold_border', __( 'Border colour', 'lavacards-break-pages' ), $sold, 'border-color' );
				$this->add_control(
					'lbp_sold_opacity',
					array(
						'label'     => __( 'Opacity', 'lavacards-break-pages' ),
						'type'      => Controls_Manager::NUMBER,
						'min'       => 0.1,
						'max'       => 1,
						'step'      => 0.05,
						'selectors' => array( $this->lbp_sel( $sold ) => 'opacity: {{VALUE}} !important;' ),
					)
				);
				$this->lbp_color( 'lbp_sold_name', __( 'Name colour', 'lavacards-break-pages' ), $sold . ' .lavabp-spot__name, ' . $sold . ' .lavabp-spot__more', 'color: {{VALUE}}; -webkit-text-fill-color: {{VALUE}};' );
				$this->lbp_color( 'lbp_sold_line', __( 'Cross-off line colour', 'lavacards-break-pages' ), $sold . ' .lavabp-spot__name', 'text-decoration-color' );
				$this->add_control(
					'lbp_sold_noline',
					array(
						'label'        => __( 'No cross-off line', 'lavacards-break-pages' ),
						'type'         => Controls_Manager::SWITCHER,
						'return_value' => 'none',
						'selectors'    => array( $this->lbp_sel( $sold . ' .lavabp-spot__name' ) => 'text-decoration: {{VALUE}} !important;' ),
					)
				);
				$this->lbp_color( 'lbp_sold_state', __( '"Sold" colour', 'lavacards-break-pages' ), $sold . ' .lavabp-spot__state', 'color: {{VALUE}} !important; -webkit-text-fill-color: {{VALUE}};' );
			}
		);
		$this->lbp_section(
			'lbp_s_note',
			__( 'Notes ("Also sold")', 'lavacards-break-pages' ),
			function () {
				$this->lbp_text( 'lbp_note', '.lavabp-note' );
			}
		);
	}

	/**
	 * Outer box section (the whole widget).
	 */
	protected function lbp_wrapper_section() {
		$this->lbp_section(
			'lbp_s_wrap',
			__( 'Outer box', 'lavacards-break-pages' ),
			function () {
				$this->lbp_box( 'lbp_wrap', '' );
				$this->add_group_control(
					Group_Control_Typography::get_type(),
					array(
						'name'     => 'lbp_wrap_typo',
						'label'    => __( 'Base font', 'lavacards-break-pages' ),
						'selector' => '{{WRAPPER}} .lavabp',
					)
				);
				$this->lbp_color( 'lbp_wrap_color', __( 'Base text colour', 'lavacards-break-pages' ), '', 'color' );
			}
		);
	}

	/**
	 * Render with this widget's overrides.
	 *
	 * @param callable $callback Returns HTML.
	 * @return string
	 */
	protected function lbp_render( $callback ) {
		lavabp_view( $this->lbp_view( $this->get_settings_for_display() ) );
		$html = (string) call_user_func( $callback );
		lavabp_view( null );
		return $html;
	}

	/**
	 * Is the Elementor editor open?
	 *
	 * @return bool
	 */
	protected function lbp_editing() {
		return class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->editor ) && \Elementor\Plugin::$instance->editor->is_edit_mode();
	}
}

/**
 * Break Shows (list).
 */
class LAVABP_Elementor_Shows extends \Elementor\Widget_Base {
	use LAVABP_Elementor_Controls;

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'lavabp-shows';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Break Shows', 'lavacards-break-pages' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	/**
	 * Panel group.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'lavacards-break-pages', 'general' );
	}

	/**
	 * Search words.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'break', 'whatnot', 'shows', 'schedule' );
	}

	/**
	 * Settings.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Shows', 'lavacards-break-pages' ) ) );
		$this->add_control(
			'when',
			array(
				'label'   => __( 'Which shows', 'lavacards-break-pages' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'upcoming',
				'options' => array(
					'upcoming' => __( 'Upcoming and live', 'lavacards-break-pages' ),
					'past'     => __( 'Past', 'lavacards-break-pages' ),
					'all'      => __( 'All', 'lavacards-break-pages' ),
				),
			)
		);
		$this->add_control(
			'limit',
			array(
				'label'   => __( 'How many', 'lavacards-break-pages' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 50,
				'default' => 12,
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'lavacards-break-pages' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 6,
				'default'        => 3,
				'tablet_default' => 2,
				'mobile_default' => 1,
				'selectors'      => array( '{{WRAPPER}} .lavabp .lavabp-cards' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ),
			)
		);
		$this->lbp_look_controls( __( 'Site default look', 'lavacards-break-pages' ), true, __( 'Image on top', 'lavacards-break-pages' ) );
		$this->lbp_hide_controls(
			array(
				'badge' => array( __( 'Status badge', 'lavacards-break-pages' ), '.lavabp-badge' ),
				'cd'    => array( __( 'Countdown', 'lavacards-break-pages' ), '.lavabp-countdown' ),
				'time'  => array( __( 'Date and time', 'lavacards-break-pages' ), '.lavabp-time' ),
				'stats' => array( __( 'Spots left and price', 'lavacards-break-pages' ), '.lavabp-stats' ),
				'bar'   => array( __( 'Sold bar and badge', 'lavacards-break-pages' ), '.lavabp-progress, .lavabp-low' ),
				'link'  => array( __( '"See spots" link', 'lavacards-break-pages' ), '.lavabp-link' ),
				'btn'   => array( __( 'Join button', 'lavacards-break-pages' ), '.lavabp-btn' ),
			)
		);
		$this->end_controls_section();
		$this->lbp_label_controls( array( 'join', 'watch', 'live', 'upcoming', 'starts', 'see_spots' ) );

		$this->lbp_wrapper_section();
		$this->lbp_section(
			'lbp_s_cards',
			__( 'Cards', 'lavacards-break-pages' ),
			function () {
				$this->lbp_slider( 'lbp_cards_gap', __( 'Gap between cards', 'lavacards-break-pages' ), '.lavabp-cards', 'gap', array( 'px' => array( 0, 80 ) ) );
				$this->lbp_box( 'lbp_card', '.lavabp-card' );
				$this->lbp_slider( 'lbp_card_h', __( 'Card height (image as background)', 'lavacards-break-pages' ), '', '--lavabp-hero-h', array( 'px' => array( 160, 800 ) ), array( 'condition' => array( 'lbp_layout' => 'overlay' ) ) );
				$this->lbp_color( 'lbp_card_overlay', __( 'Shade over the image', 'lavacards-break-pages' ), '', '--lavabp-overlay' );
				$this->add_control(
					'lbp_card_body_heading',
					array(
						'label'     => __( 'Text area', 'lavacards-break-pages' ),
						'type'      => Controls_Manager::HEADING,
						'separator' => 'before',
					)
				);
				$this->lbp_box( 'lbp_cbody', '.lavabp-card__body' );
				$this->lbp_align( 'lbp_cbody_align', '.lavabp-card__body', true );
				$this->add_control(
					'lbp_actions_heading',
					array(
						'label'     => __( 'Buttons', 'lavacards-break-pages' ),
						'type'      => Controls_Manager::HEADING,
						'separator' => 'before',
					)
				);
				$this->add_control(
					'lbp_actions_pos',
					array(
						'label'     => __( 'Position', 'lavacards-break-pages' ),
						'type'      => Controls_Manager::SELECT,
						'default'   => '',
						'options'   => array(
							''  => __( 'Lined up at the bottom of each card', 'lavacards-break-pages' ),
							'0' => __( 'Straight under the text', 'lavacards-break-pages' ),
						),
						'selectors' => array( $this->lbp_sel( '.lavabp-card__actions' ) => 'margin-top: {{VALUE}};' ),
					)
				);
				$this->add_responsive_control(
					'lbp_actions_x',
					array(
						'label'                => __( 'Alignment', 'lavacards-break-pages' ),
						'type'                 => Controls_Manager::CHOOSE,
						'options'              => array(
							'left'    => array(
								'title' => __( 'Left', 'lavacards-break-pages' ),
								'icon'  => 'eicon-h-align-left',
							),
							'center'  => array(
								'title' => __( 'Centre', 'lavacards-break-pages' ),
								'icon'  => 'eicon-h-align-center',
							),
							'right'   => array(
								'title' => __( 'Right', 'lavacards-break-pages' ),
								'icon'  => 'eicon-h-align-right',
							),
							'between' => array(
								'title' => __( 'Side by side', 'lavacards-break-pages' ),
								'icon'  => 'eicon-h-align-stretch',
							),
							'stack'   => array(
								'title' => __( 'Stacked, full width', 'lavacards-break-pages' ),
								'icon'  => 'eicon-v-align-stretch',
							),
						),
						'selectors_dictionary' => array(
							'left'    => 'flex-direction: column; align-items: flex-start;',
							'center'  => 'flex-direction: column; align-items: center;',
							'right'   => 'flex-direction: column; align-items: flex-end;',
							'between' => 'flex-direction: row; flex-wrap: wrap; align-items: center; justify-content: space-between;',
							'stack'   => 'flex-direction: column; align-items: stretch; text-align: center;',
						),
						'selectors'            => array( $this->lbp_sel( '.lavabp-card__actions' ) => '{{VALUE}}' ),
					)
				);
				$this->lbp_slider( 'lbp_actions_gap', __( 'Gap between link and button', 'lavacards-break-pages' ), '.lavabp-card__actions', 'gap', array( 'px' => array( 0, 40 ) ) );
			}
		);
		$this->lbp_section(
			'lbp_s_cimg',
			__( 'Card image', 'lavacards-break-pages' ),
			function () {
				$this->lbp_slider( 'lbp_cimg_w', __( 'Image width (image beside)', 'lavacards-break-pages' ), '', '--lavabp-media-w', array( '%' => array( 15, 70 ) ) );
				$this->add_responsive_control(
					'lbp_cimg_ratio',
					array(
						'label'     => __( 'Shape', 'lavacards-break-pages' ),
						'type'      => Controls_Manager::SELECT,
						'default'   => '',
						'options'   => array(
							''     => __( 'Square', 'lavacards-break-pages' ),
							'4/5'  => __( 'Portrait 4:5', 'lavacards-break-pages' ),
							'9/16' => __( 'Story 9:16', 'lavacards-break-pages' ),
							'16/9' => __( 'Wide 16:9', 'lavacards-break-pages' ),
							'auto' => __( 'As uploaded', 'lavacards-break-pages' ),
						),
						'selectors' => array( $this->lbp_sel( '.lavabp-card .lavabp-img' ) => 'aspect-ratio: {{VALUE}};' ),
					)
				);
				$this->lbp_box( 'lbp_cimg', '.lavabp-card__media' );
			}
		);
		$this->lbp_detail_sections( false );
		$this->lbp_section(
			'lbp_s_link',
			__( '"See spots" link', 'lavacards-break-pages' ),
			function () {
				$this->lbp_text( 'lbp_link', '.lavabp-link' );
			}
		);
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$html = $this->lbp_render(
			function () use ( $s ) {
				return lavabp_render_list(
					array(
						'when'    => isset( $s['when'] ) ? $s['when'] : 'upcoming',
						'limit'   => isset( $s['limit'] ) ? (int) $s['limit'] : 12,
						'columns' => isset( $s['columns'] ) ? (int) $s['columns'] : 3,
					)
				);
			}
		);
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
	}
}

/**
 * Break Show (one show with its spots).
 */
class LAVABP_Elementor_Show extends \Elementor\Widget_Base {
	use LAVABP_Elementor_Controls;

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'lavabp-show';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Break Show', 'lavacards-break-pages' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-countdown';
	}

	/**
	 * Panel group.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'lavacards-break-pages', 'general' );
	}

	/**
	 * Search words.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'break', 'whatnot', 'show', 'spots', 'countdown' );
	}

	/**
	 * Settings.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Show', 'lavacards-break-pages' ) ) );
		$this->add_control(
			'show_id',
			array(
				'label'   => __( 'Show', 'lavacards-break-pages' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 0,
				'options' => lavabp_elementor_show_options(),
			)
		);
		$this->lbp_look_controls( __( 'The show\'s own look', 'lavacards-break-pages' ), true, __( 'Image left, details right', 'lavacards-break-pages' ) );
		$this->add_control(
			'show_title',
			array(
				'label'        => __( 'Show the title', 'lavacards-break-pages' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Turn off on a show page template where the page title is already shown.', 'lavacards-break-pages' ),
			)
		);
		$this->add_control(
			'spots',
			array(
				'label'        => __( 'Show the spots', 'lavacards-break-pages' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->add_control(
			'actions',
			array(
				'label'        => __( 'Add to calendar and Share', 'lavacards-break-pages' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->lbp_hide_controls(
			array(
				'badge' => array( __( 'Status badge', 'lavacards-break-pages' ), '.lavabp-badge' ),
				'cd'    => array( __( 'Countdown', 'lavacards-break-pages' ), '.lavabp-countdown' ),
				'time'  => array( __( 'Date and time', 'lavacards-break-pages' ), '.lavabp-time' ),
				'stats' => array( __( 'Spots left and price', 'lavacards-break-pages' ), '.lavabp-stats' ),
				'bar'   => array( __( 'Sold bar and badge', 'lavacards-break-pages' ), '.lavabp-progress, .lavabp-low' ),
				'btn'   => array( __( 'Join button', 'lavacards-break-pages' ), '.lavabp-info .lavabp-btn' ),
				'sh'    => array( __( 'Spots heading', 'lavacards-break-pages' ), '.lavabp-h' ),
				'price' => array( __( 'Prices on the tiles', 'lavacards-break-pages' ), '.lavabp-spot__price' ),
			)
		);
		$this->end_controls_section();
		$this->lbp_label_controls( array( 'join', 'watch', 'live', 'upcoming', 'starts', 'spots', 'available', 'sold' ) );

		$this->lbp_wrapper_section();
		$this->lbp_section(
			'lbp_s_header',
			__( 'Header', 'lavacards-break-pages' ),
			function () {
				$this->lbp_box( 'lbp_header', '.lavabp-show', array( 'margin' => true ) );
				$this->lbp_slider( 'lbp_header_gap', __( 'Gap between image and details', 'lavacards-break-pages' ), '.lavabp-show', 'gap', array( 'px' => array( 0, 120 ) ) );
				$this->add_control(
					'lbp_header_valign',
					array(
						'label'     => __( 'Line up', 'lavacards-break-pages' ),
						'type'      => Controls_Manager::SELECT,
						'default'   => '',
						'options'   => array(
							''        => __( 'Look\'s default', 'lavacards-break-pages' ),
							'start'   => __( 'Top', 'lavacards-break-pages' ),
							'center'  => __( 'Middle', 'lavacards-break-pages' ),
							'end'     => __( 'Bottom', 'lavacards-break-pages' ),
							'stretch' => __( 'Same height', 'lavacards-break-pages' ),
						),
						'selectors' => array( $this->lbp_sel( '.lavabp-show' ) => 'align-items: {{VALUE}};' ),
						'condition' => array( 'lbp_layout!' => array( 'stack', 'overlay' ) ),
					)
				);
				$this->lbp_slider(
					'lbp_hero_h',
					__( 'Height', 'lavacards-break-pages' ),
					'',
					'--lavabp-hero-h',
					array(
						'px' => array( 200, 1000 ),
						'vh' => array( 20, 100 ),
					),
					array( 'condition' => array( 'lbp_layout' => 'overlay' ) )
				);
				$this->lbp_color( 'lbp_hero_overlay', __( 'Shade over the image', 'lavacards-break-pages' ), '', '--lavabp-overlay' );
				$this->lbp_slider(
					'lbp_hero_info_w',
					__( 'Details width', 'lavacards-break-pages' ),
					'',
					'--lavabp-hero-info-w',
					array(
						'px' => array( 200, 1200 ),
						'%'  => array( 20, 100 ),
					),
					array( 'condition' => array( 'lbp_layout' => 'overlay' ) )
				);
				$this->add_control(
					'lbp_hero_info_x',
					array(
						'label'     => __( 'Details position', 'lavacards-break-pages' ),
						'type'      => Controls_Manager::SELECT,
						'default'   => '',
						'options'   => array(
							''       => __( 'Left', 'lavacards-break-pages' ),
							'center' => __( 'Centre', 'lavacards-break-pages' ),
							'end'    => __( 'Right', 'lavacards-break-pages' ),
						),
						'selectors' => array( '{{WRAPPER}} .lavabp' => '--lavabp-hero-info-x: {{VALUE}};' ),
						'condition' => array( 'lbp_layout' => 'overlay' ),
					)
				);
				$this->add_control(
					'lbp_hero_info_y',
					array(
						'label'     => __( 'Details height position', 'lavacards-break-pages' ),
						'type'      => Controls_Manager::SELECT,
						'default'   => '',
						'options'   => array(
							''       => __( 'Bottom', 'lavacards-break-pages' ),
							'center' => __( 'Middle', 'lavacards-break-pages' ),
							'start'  => __( 'Top', 'lavacards-break-pages' ),
						),
						'selectors' => array( $this->lbp_sel( '.lavabp-show' ) => 'align-content: {{VALUE}}; align-items: {{VALUE}};' ),
						'condition' => array( 'lbp_layout' => 'overlay' ),
					)
				);
			}
		);
		$this->lbp_section(
			'lbp_s_image',
			__( 'Image', 'lavacards-break-pages' ),
			function () {
				$this->lbp_slider( 'lbp_img_col', __( 'Image column width', 'lavacards-break-pages' ), '', '--lavabp-media-w', array( '%' => array( 15, 70 ) ), array( 'condition' => array( 'lbp_layout' => array( '', 'side', 'side-rev' ) ) ) );
				$this->lbp_slider( 'lbp_img_maxw', __( 'Image max width', 'lavacards-break-pages' ), '', '--lavabp-img-max-w', array( 'px' => array( 100, 1200 ) ), array( 'condition' => array( 'lbp_layout' => array( '', 'side', 'side-rev' ) ) ) );
				$this->lbp_slider( 'lbp_img_maxh', __( 'Image max height', 'lavacards-break-pages' ), '', '--lavabp-img-max-h', array( 'px' => array( 100, 1200 ) ), array( 'condition' => array( 'lbp_layout' => array( '', 'side', 'side-rev' ) ) ) );
				$this->lbp_slider(
					'lbp_banner_h',
					__( 'Banner height', 'lavacards-break-pages' ),
					'',
					'--lavabp-banner-h',
					array(
						'px' => array( 100, 900 ),
						'vh' => array( 10, 100 ),
					),
					array( 'condition' => array( 'lbp_layout' => 'stack' ) )
				);
				$this->add_control(
					'lbp_img_pos',
					array(
						'label'     => __( 'Focus point', 'lavacards-break-pages' ),
						'type'      => Controls_Manager::SELECT,
						'default'   => '',
						'options'   => array(
							''       => __( 'Centre', 'lavacards-break-pages' ),
							'top'    => __( 'Top', 'lavacards-break-pages' ),
							'bottom' => __( 'Bottom', 'lavacards-break-pages' ),
							'left'   => __( 'Left', 'lavacards-break-pages' ),
							'right'  => __( 'Right', 'lavacards-break-pages' ),
						),
						'selectors' => array( '{{WRAPPER}} .lavabp' => '--lavabp-img-pos: {{VALUE}};' ),
						'condition' => array( 'lbp_layout' => array( 'stack', 'overlay' ) ),
					)
				);
				$this->add_group_control(
					Group_Control_Border::get_type(),
					array(
						'name'     => 'lbp_img_border',
						'selector' => $this->lbp_sel( '.lavabp-media' ),
					)
				);
				$this->add_responsive_control(
					'lbp_img_radius',
					array(
						'label'      => __( 'Corner radius', 'lavacards-break-pages' ),
						'type'       => Controls_Manager::DIMENSIONS,
						'size_units' => array( 'px', '%' ),
						'selectors'  => array( $this->lbp_sel( '.lavabp-media' ) => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; overflow: hidden;' ),
					)
				);
				$this->add_group_control(
					Group_Control_Box_Shadow::get_type(),
					array(
						'name'     => 'lbp_img_shadow',
						'selector' => $this->lbp_sel( '.lavabp-media' ),
					)
				);
				$this->add_control(
					'lbp_img_straight',
					array(
						'label'        => __( 'Straighten the image', 'lavacards-break-pages' ),
						'type'         => Controls_Manager::SWITCHER,
						'return_value' => 'none',
						'selectors'    => array( $this->lbp_sel( '.lavabp-media' ) => 'rotate: {{VALUE}};' ),
					)
				);
			}
		);
		$this->lbp_section(
			'lbp_s_details',
			__( 'Details panel', 'lavacards-break-pages' ),
			function () {
				$this->lbp_box( 'lbp_info', '.lavabp-info' );
				$this->lbp_align( 'lbp_info_align', '.lavabp-info', true );
				$this->add_control(
					'lbp_info_valign',
					array(
						'label'     => __( 'Content position', 'lavacards-break-pages' ),
						'type'      => Controls_Manager::SELECT,
						'default'   => '',
						'options'   => array(
							''              => __( 'Look\'s default', 'lavacards-break-pages' ),
							'flex-start'    => __( 'Top', 'lavacards-break-pages' ),
							'center'        => __( 'Middle', 'lavacards-break-pages' ),
							'flex-end'      => __( 'Bottom', 'lavacards-break-pages' ),
							'space-between' => __( 'Spread out', 'lavacards-break-pages' ),
						),
						'selectors' => array( $this->lbp_sel( '.lavabp-info' ) => 'display: flex; flex-direction: column; justify-content: {{VALUE}};' ),
					)
				);
			}
		);
		$this->lbp_detail_sections( true );
		$this->lbp_spot_sections();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s  = $this->get_settings_for_display();
		$id = isset( $s['show_id'] ) && 'current' === $s['show_id'] ? lavabp_context_show_id() : ( isset( $s['show_id'] ) ? (int) $s['show_id'] : 0 );
		if ( ! $id ) {
			$id = lavabp_next_show_id();
		}
		$html = '';
		if ( $id && 'publish' === get_post_status( $id ) ) {
			$html = $this->lbp_render(
				function () use ( $id, $s ) {
					return lavabp_render_show(
						$id,
						array(
							'show_title' => ! empty( $s['show_title'] ),
							'show_spots' => ! empty( $s['spots'] ),
							'actions'    => ! empty( $s['actions'] ),
						)
					);
				}
			);
		}
		if ( '' === $html && $this->lbp_editing() ) {
			$html = '<p>' . esc_html__( 'No upcoming show to display yet. Add one under Shows → Add New, or make a sample show from Shows → Get started.', 'lavacards-break-pages' ) . '</p>';
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
	}
}

/**
 * Find a Spot (search).
 */
class LAVABP_Elementor_Find extends \Elementor\Widget_Base {
	use LAVABP_Elementor_Controls;

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'lavabp-find';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Find a Spot', 'lavacards-break-pages' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-search';
	}

	/**
	 * Panel group.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'lavacards-break-pages', 'general' );
	}

	/**
	 * Search words.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'break', 'spot', 'team', 'search' );
	}

	/**
	 * Settings.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Find a Spot', 'lavacards-break-pages' ) ) );
		$this->add_control(
			'title',
			array(
				'label'       => __( 'Heading', 'lavacards-break-pages' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Find your spot', 'lavacards-break-pages' ),
				'default'     => '',
			)
		);
		$this->lbp_look_controls( __( 'Site default look', 'lavacards-break-pages' ), false );
		$this->end_controls_section();
		$this->lbp_label_controls( array( 'join', 'watch', 'see_spots' ) );

		$this->lbp_wrapper_section();
		$this->lbp_section(
			'lbp_s_form',
			__( 'Search box', 'lavacards-break-pages' ),
			function () {
				$this->lbp_text( 'lbp_fh', '.lavabp-find label.lavabp-h', __( 'Heading', 'lavacards-break-pages' ) );
				$this->add_control(
					'lbp_input_heading',
					array(
						'label'     => __( 'Box', 'lavacards-break-pages' ),
						'type'      => Controls_Manager::HEADING,
						'separator' => 'before',
					)
				);
				$this->add_group_control(
					Group_Control_Typography::get_type(),
					array(
						'name'     => 'lbp_input_typo',
						'selector' => $this->lbp_sel( '.lavabp-find input[type="search"]' ),
					)
				);
				$this->lbp_color( 'lbp_input_color', __( 'Text colour', 'lavacards-break-pages' ), '.lavabp-find input[type="search"]', 'color' );
				$this->lbp_color( 'lbp_input_bg', __( 'Background', 'lavacards-break-pages' ), '.lavabp-find input[type="search"]', 'background' );
				$this->add_group_control(
					Group_Control_Border::get_type(),
					array(
						'name'     => 'lbp_input_border',
						'selector' => $this->lbp_sel( '.lavabp-find input[type="search"]' ),
					)
				);
				$this->lbp_slider( 'lbp_input_radius', __( 'Corner radius', 'lavacards-break-pages' ), '.lavabp-find input[type="search"]', 'border-radius', array( 'px' => array( 0, 40 ) ) );
				$this->add_responsive_control(
					'lbp_input_padding',
					array(
						'label'      => __( 'Padding', 'lavacards-break-pages' ),
						'type'       => Controls_Manager::DIMENSIONS,
						'size_units' => array( 'px', 'em' ),
						'selectors'  => array( $this->lbp_sel( '.lavabp-find input[type="search"]' ) => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
					)
				);
			}
		);
		$this->lbp_section(
			'lbp_s_fbtn',
			__( 'Search button', 'lavacards-break-pages' ),
			function () {
				$this->lbp_button( 'lbp_fbtn', '.lavabp-find button' );
			}
		);
		$this->lbp_section(
			'lbp_s_results',
			__( 'Results', 'lavacards-break-pages' ),
			function () {
				$this->lbp_box( 'lbp_res', '.lavabp-find__show' );
				$this->lbp_text( 'lbp_res_title', '.lavabp-find__show .lavabp-title, .lavabp-find__show .lavabp-title a', __( 'Show title', 'lavacards-break-pages' ) );
				$this->lbp_text( 'lbp_res_note', '.lavabp-note', __( 'Messages', 'lavacards-break-pages' ) );
			}
		);
		$this->lbp_section(
			'lbp_s_rbtn',
			__( 'Join button', 'lavacards-break-pages' ),
			function () {
				$this->lbp_button( 'lbp_btn', '.lavabp-find__show .lavabp-btn' );
			}
		);
		$this->lbp_section(
			'lbp_s_tile',
			__( 'Spot tiles', 'lavacards-break-pages' ),
			function () {
				$this->lbp_box( 'lbp_tile', '.lavabp-spot' );
				$this->lbp_text( 'lbp_tname', '.lavabp-spot__name', __( 'Spot name', 'lavacards-break-pages' ) );
				$this->lbp_text( 'lbp_tprice', '.lavabp-spot__price', __( 'Price', 'lavacards-break-pages' ) );
			}
		);
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$html = $this->lbp_render(
			function () use ( $s ) {
				return lavabp_find_shortcode( array( 'title' => isset( $s['title'] ) ? (string) $s['title'] : '' ) );
			}
		);
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
	}
}

/**
 * Break Spots (just the spot grid; handy on product and show templates).
 */
class LAVABP_Elementor_Spots extends \Elementor\Widget_Base {
	use LAVABP_Elementor_Controls;

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'lavabp-spots';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Break Spots', 'lavacards-break-pages' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	/**
	 * Panel group.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'lavacards-break-pages', 'general', 'woocommerce-elements-single' );
	}

	/**
	 * Search words.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'break', 'spots', 'whatnot', 'product' );
	}

	/**
	 * Settings.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Spots', 'lavacards-break-pages' ) ) );
		$this->add_control(
			'show_id',
			array(
				'label'   => __( 'Show', 'lavacards-break-pages' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'current',
				'options' => lavabp_elementor_show_options(),
			)
		);
		$this->add_control(
			'lbp_look',
			array(
				'label'   => __( 'Look', 'lavacards-break-pages' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => array( '' => __( 'The show\'s own look', 'lavacards-break-pages' ) ) + lavabp_look_names(),
			)
		);
		$this->lbp_hide_controls(
			array(
				'stats' => array( __( 'Spots left panel', 'lavacards-break-pages' ), '.lavabp-info--slim' ),
				'sh'    => array( __( 'Spots heading', 'lavacards-break-pages' ), '.lavabp-h' ),
				'price' => array( __( 'Prices on the tiles', 'lavacards-break-pages' ), '.lavabp-spot__price' ),
			)
		);
		$this->end_controls_section();
		$this->lbp_label_controls( array( 'spots', 'available', 'sold' ) );

		$this->lbp_wrapper_section();
		$this->lbp_section(
			'lbp_s_slim',
			__( 'Spots left panel', 'lavacards-break-pages' ),
			function () {
				$this->lbp_box( 'lbp_slim', '.lavabp-info--slim', array( 'margin' => true ) );
				$this->lbp_text( 'lbp_stats', '.lavabp-stats' );
				$this->lbp_color( 'lbp_stats_strong', __( 'Spots left colour', 'lavacards-break-pages' ), '.lavabp-stats strong', 'color: {{VALUE}}; -webkit-text-fill-color: {{VALUE}}; background: none;' );
				$this->lbp_color( 'lbp_prog_track', __( 'Sold bar track', 'lavacards-break-pages' ), '.lavabp-progress', 'background' );
				$this->lbp_color( 'lbp_prog_bar', __( 'Sold bar', 'lavacards-break-pages' ), '.lavabp-progress__bar', 'background' );
			}
		);
		$this->lbp_spot_sections();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$id   = isset( $s['show_id'] ) && 'current' !== $s['show_id'] ? (int) $s['show_id'] : 0;
		$html = $this->lbp_render(
			function () use ( $id ) {
				return lavabp_shortcode_spots( array( 'id' => $id ) );
			}
		);
		if ( '' === $html && $this->lbp_editing() ) {
			$html = '<p>' . esc_html__( 'The spot grid shows here on a show page, or on a shop product made from a show.', 'lavacards-break-pages' ) . '</p>';
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
	}
}
