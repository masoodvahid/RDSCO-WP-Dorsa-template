<?php
/**
 * [rds_slab_inspection] — looping inspection animation (canvas, no libraries). Rotates between
 * hot slabs with side laser sensors for width and thickness, steel plate and a conveyor belt.
 *
 * Attributes (all optional):
 *   eyebrow, title, text   Small heading block above the animation.
 *   note                   Caption under the animation.
 *   variant                "hero" drops the top rule and spacing, for use inside the showcase hero.
 *   scenes                 Comma list of slab, plate, belt (default: all three, in that order).
 *
 * The script loads only on pages that use the shortcode. Canvas labels are passed
 * through __() so a translation plugin can translate them.
 *
 * @package RDSCo
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	function () {
		$file = RDSCO_DIR . '/assets/js/slab-inspection.js';
		wp_register_script(
			'rdsco-slab-inspection',
			RDSCO_URI . '/assets/js/slab-inspection.js',
			array(),
			(string) filemtime( $file ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}
);

add_shortcode(
	'rds_slab_inspection',
	function ( $atts ) {
		$atts = shortcode_atts(
			array(
				'eyebrow' => '',
				'title'   => '',
				'text'    => '',
				'note'    => __( 'Illustrative simulation. IDs, defects and values are generated for demonstration.', 'rdsco' ),
				'variant' => '',
				'scenes'  => '',
			),
			$atts,
			'rds_slab_inspection'
		);

		wp_enqueue_script( 'rdsco-slab-inspection' );

		$i18n = array(
			'quality'    => __( 'SURFACE QUALITY', 'rdsco' ),
			'scanning'   => __( 'SCANNING', 'rdsco' ),
			'grade'      => __( 'GRADE', 'rdsco' ),
			'severity'   => __( 'Defect severity', 'rdsco' ),
			'reject'     => __( 'Reject limit', 'rdsco' ),
			'position'   => __( 'Position from head', 'rdsco' ),
			'scanned'    => __( 'SCANNED', 'rdsco' ),
			'defects'    => __( 'DEFECTS', 'rdsco' ),
			'qi'         => __( 'QUALITY INDEX', 'rdsco' ),
			'last'       => __( 'LAST SLABS', 'rdsco' ),
			'defect1'    => __( 'defect', 'rdsco' ),
			'defectN'    => __( 'defects', 'rdsco' ),
			'inspecting' => __( 'INSPECTING', 'rdsco' ),
			'pause'      => __( 'Pause animation', 'rdsco' ),
			'play'       => __( 'Play animation', 'rdsco' ),
			'lcrack'     => __( 'Longitudinal crack', 'rdsco' ),
			'tcrack'     => __( 'Transverse crack', 'rdsco' ),
			'corner'     => __( 'Corner crack', 'rdsco' ),
			'scale'      => __( 'Scale patch', 'rdsco' ),
			'slag'       => __( 'Slag inclusion', 'rdsco' ),
			'pin'        => __( 'Pinholes', 'rdsco' ),
			'qSlab'      => __( 'SLAB · SURFACE & SIZE', 'rdsco' ),
			'qPlate'     => __( 'STEEL PLATE · SURFACE', 'rdsco' ),
			'qBelt'      => __( 'CONVEYOR BELT · CONDITION', 'rdsco' ),
			'width'      => __( 'WIDTH', 'rdsco' ),
			'thickness'  => __( 'THICKNESS', 'rdsco' ),
			'qiShort'    => __( 'QI', 'rdsco' ),
			'length'     => __( 'LENGTH', 'rdsco' ),
			'scratch'    => __( 'Scratch', 'rdsco' ),
			'rollmark'   => __( 'Roll mark', 'rdsco' ),
			'pscale'     => __( 'Rolled-in scale', 'rdsco' ),
			'edgecrack'  => __( 'Edge crack', 'rdsco' ),
			'hole'       => __( 'Hole', 'rdsco' ),
			'lamin'      => __( 'Lamination', 'rdsco' ),
			'rip'        => __( 'Longitudinal rip', 'rdsco' ),
			'edgedmg'    => __( 'Edge damage', 'rdsco' ),
			'wear'       => __( 'Cover wear', 'rdsco' ),
			'splice'     => __( 'Splice fault', 'rdsco' ),
			'puncture'   => __( 'Puncture', 'rdsco' ),
			'object'     => __( 'Embedded object', 'rdsco' ),
		);

		// Scene switcher, in the script's scene order.
		$labels = array(
			'slab'  => __( 'Slab', 'rdsco' ),
			'plate' => __( 'Steel plate', 'rdsco' ),
			'belt'  => __( 'Conveyor belt', 'rdsco' ),
		);
		$wanted = array_filter( array_map( 'trim', explode( ',', strtolower( $atts['scenes'] ) ) ) );
		$scenes = $wanted ? array_intersect_key( $labels, array_flip( $wanted ) ) : $labels;
		$scenes = $scenes ? $scenes : $labels;

		$heading_id = wp_unique_id( 'rds-slab-' );
		ob_start();
		?>
		<div class="rds-slab<?php echo $atts['variant'] ? ' rds-slab--' . esc_attr( sanitize_html_class( $atts['variant'] ) ) : ''; ?>"<?php echo $atts['scenes'] ? ' data-scenes="' . esc_attr( preg_replace( '/[^a-z,]/', '', strtolower( $atts['scenes'] ) ) ) . '"' : ''; ?> data-rds-slab data-i18n="<?php echo esc_attr( wp_json_encode( $i18n ) ); ?>">
			<?php if ( $atts['eyebrow'] || $atts['title'] || $atts['text'] ) : ?>
				<div class="rds-slab__head">
					<?php if ( $atts['eyebrow'] ) : ?>
						<p class="rds-eyebrow rds-eyebrow--light"><?php echo esc_html( $atts['eyebrow'] ); ?></p>
					<?php endif; ?>
					<?php if ( $atts['title'] ) : ?>
						<h3 id="<?php echo esc_attr( $heading_id ); ?>"><?php echo esc_html( $atts['title'] ); ?></h3>
					<?php endif; ?>
					<?php if ( $atts['text'] ) : ?>
						<p class="rds-lead"><?php echo esc_html( $atts['text'] ); ?></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<div class="rds-slab__stage">
				<canvas role="img" aria-label="<?php esc_attr_e( 'Animation: hot steel slabs, steel plate and a conveyor belt move under a Dorsa Vision inspection gantry. Side laser sensors measure each slab\'s width and thickness; surface defects are outlined and a live quality chart is drawn, ending with a grade for each piece.', 'rdsco' ); ?>"></canvas>
			</div>
			<div class="rds-slab__controls">
				<?php if ( $atts['note'] ) : ?>
					<p class="rds-slab__note"><?php echo esc_html( $atts['note'] ); ?></p>
				<?php endif; ?>
				<?php if ( count( $scenes ) > 1 ) : ?>
					<div class="rds-slab__nav" role="group" aria-label="<?php esc_attr_e( 'Animation scenes', 'rdsco' ); ?>">
						<button class="rds-slab__step" type="button" data-step="-1" aria-label="<?php esc_attr_e( 'Previous scene', 'rdsco' ); ?>"><?php echo rdsco_icon( 'arrow', 'rds-slab__prev' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
						<?php foreach ( $scenes as $key => $label ) : ?>
							<button class="rds-slab__scene" type="button" data-scene="<?php echo esc_attr( $key ); ?>" aria-pressed="<?php echo array_key_first( $scenes ) === $key ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></button>
						<?php endforeach; ?>
						<button class="rds-slab__step" type="button" data-step="1" aria-label="<?php esc_attr_e( 'Next scene', 'rdsco' ); ?>"><?php echo rdsco_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
					</div>
				<?php endif; ?>
				<button class="rds-slab__btn" type="button" aria-pressed="false"><?php esc_html_e( 'Pause animation', 'rdsco' ); ?></button>
			</div>
		</div>
		<?php
		return trim( preg_replace( '/>\s+</', '><', (string) ob_get_clean() ) );
	}
);
