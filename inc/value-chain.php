<?php
/**
 * [rds_value_chain] — animated steel value chain: every production stage as a small technical view,
 * with the inspection systems used there linked to their product pages.
 *
 * Desktop: three rows joined by one line that winds right, left and right again.
 * Below 1000px: one row that scrolls sideways.
 * Styles and script load only on pages that use the shortcode.
 *
 * @package RDSCo
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	function () {
		$css = '/assets/css/value-chain.css';
		$js  = '/assets/js/value-chain.js';
		wp_register_style( 'rdsco-value-chain', RDSCO_URI . $css, array(), (string) filemtime( RDSCO_DIR . $css ) );
		wp_register_script(
			'rdsco-value-chain',
			RDSCO_URI . $js,
			array(),
			(string) filemtime( RDSCO_DIR . $js ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		// In the head when the page content is known to use it, so the section never shows unstyled.
		$post = is_singular() ? get_post() : null;
		if ( $post && has_shortcode( $post->post_content, 'rds_value_chain' ) ) {
			wp_enqueue_style( 'rdsco-value-chain' );
		}
	}
);

/**
 * Stages in process order: key => [ row, name, systems ]. A system is [ label, code, product slug ];
 * without a slug (no product page yet) it is shown without a link.
 */
function rdsco_value_chain_stages(): array {
	return array(
		'raw'     => array( 1, __( 'Raw materials', 'rdsco' ), array() ),
		'belt'    => array( 1, __( 'Conveyor belt', 'rdsco' ), array( array( __( 'Belt inspection', 'rdsco' ), 'Pro Line', 'pro-line' ) ) ),
		'stacker' => array( 1, __( 'Stacking and reclaiming', 'rdsco' ), array( array( __( 'Inline grading', 'rdsco' ), 'DPSA', 'dpsa' ) ) ),
		'disc'    => array( 1, __( 'Pelletizing', 'rdsco' ), array( array( __( 'Online pellet grading', 'rdsco' ), 'DSGS', 'dsgs' ) ) ),
		'furnace' => array( 1, __( 'Pellet furnace', 'rdsco' ), array( array( __( 'Pallet car inspection', 'rdsco' ), 'SABA Pallet', 'saba-pallet' ) ) ),
		'steel'   => array( 2, __( 'Steelmaking', 'rdsco' ), array( array( __( 'Slag detection', 'rdsco' ), '', '' ) ) ),
		'cast'    => array( 2, __( 'Casting', 'rdsco' ), array( array( __( 'Slab inspection', 'rdsco' ), 'DSMS', 'dsms' ) ) ),
		'hot'     => array( 2, __( 'Hot rolling', 'rdsco' ), array( array( __( 'Shear inspection', 'rdsco' ), '', '' ), array( __( 'Surface inspection', 'rdsco' ), 'SENS', 'sens' ) ) ),
		'coil'    => array( 3, __( 'Hot strip', 'rdsco' ), array() ),
		'pickle'  => array( 3, __( 'Pickling', 'rdsco' ), array( array( __( 'Surface inspection', 'rdsco' ), 'SENS', 'sens' ) ) ),
		'tin'     => array( 3, __( 'Tin plating', 'rdsco' ), array( array( __( 'Surface inspection', 'rdsco' ), 'SENS', 'sens' ), array( __( 'Thickness gauge', 'rdsco' ), 'DTMS', 'dtms' ) ) ),
	);
}

/** Camera head at x,y, looking down $h units onto a scan line $w wide. */
function rdsco_vc_camera( int $x, int $y, int $h, int $w = 90, int $rot = 0 ): string {
	return sprintf(
		'<g transform="translate(%1$d %2$d) rotate(%3$d)"><g class="vc-beam"><path d="M-9 20L-%4$d %5$dH%4$dL9 20z" fill="url(#vc-beam)"/><path d="M-%4$d %5$dH%4$d" stroke="#d9f3ff" stroke-width="3"/></g><path d="M-10 14h20v8h-20z" fill="#a9c4e4"/><rect x="-24" y="-16" width="48" height="32" rx="4" fill="url(#vc-steel)" stroke="#7fd3f7" stroke-width="2"/><circle class="vc-led" cx="14" cy="-6" r="3.5" fill="#43d392"/></g>',
		$x,
		$y,
		$rot,
		(int) ( $w / 2 ),
		$h
	);
}

/** Roll with a mark that makes its rotation visible. */
function rdsco_vc_roll( int $x, int $y, int $r, bool $back = false ): string {
	return sprintf(
		'<g transform="translate(%1$d %2$d)"><g class="vc-spin%5$s"><circle r="%3$d" fill="#0b2545" stroke="#a9c4e4" stroke-width="4"/><path d="M0 -%4$dV%4$d" stroke="#5b7ba3" stroke-width="2.5"/></g></g>',
		$x,
		$y,
		$r,
		max( 2, $r - 5 ),
		$back ? ' vc-spin--back' : ''
	);
}

/** Row of table rollers from $x0, $n pieces. */
function rdsco_vc_rollers( int $x0, int $y, int $n, int $step, bool $back = false ): string {
	$out = '';
	for ( $i = 0; $i < $n; $i++ ) {
		$out .= rdsco_vc_roll( $x0 + $i * $step, $y, 9, $back );
	}
	return $out;
}

/** The drawings. Ground is y = 0; each entry is [ half width, svg ]. */
function rdsco_value_chain_view( string $key ): array {
	$frame = 'stroke="#2f6eb3" stroke-width="7"';
	switch ( $key ) {
		case 'raw':
			return array( 190, '<path d="M-185 0C-130 -60 -90 -172 -60 -172S10 -60 65 0z" fill="url(#vc-ore-dark)"/><g fill="#5d3527"><circle cx="-62" cy="-128" r="4"/><circle cx="-84" cy="-96" r="5"/><circle cx="-48" cy="-92" r="4"/><circle cx="-100" cy="-58" r="4"/><circle cx="-70" cy="-58" r="5"/><circle cx="-124" cy="-26" r="5"/><circle cx="-88" cy="-24" r="4"/></g><path d="M-48 0C0 -46 34 -128 62 -128S124 -46 172 0z" fill="url(#vc-ore)"/><g fill="#c98a63"><circle cx="62" cy="-94" r="4"/><circle cx="46" cy="-70" r="5"/><circle cx="76" cy="-66" r="4"/><circle cx="28" cy="-42" r="4"/><circle cx="60" cy="-40" r="5"/><circle cx="96" cy="-38" r="5"/><circle cx="8" cy="-16" r="4"/><circle cx="44" cy="-14" r="4"/><circle cx="80" cy="-14" r="5"/><circle cx="122" cy="-15" r="4"/></g><g fill="#e0a57d"><circle class="vc-tumble" cx="70" cy="-124" r="5"/><circle class="vc-tumble vc-late" cx="70" cy="-124" r="4"/></g>' );
		case 'belt':
			return array( 190, '<path d="M-110 -50V0M0 -50V0M110 -50V0M-62 -84V-190H0" ' . $frame . '/><path class="vc-flow" style="--p:-40px;--t:2s" d="M-132 -95H136" stroke="#8a523a" stroke-width="20" stroke-linecap="round" stroke-dasharray="0 20"/><path class="vc-flow" style="--p:-54px;--t:2.7s" d="M-128 -101H136" stroke="#c98a63" stroke-width="13" stroke-linecap="round" stroke-dasharray="0 27"/><rect x="-148" y="-84" width="296" height="34" rx="17" fill="#0b2545" stroke="#a9c4e4" stroke-width="5"/>' . rdsco_vc_rollers( -130, -67, 5, 65 ) . rdsco_vc_camera( 0, -190, 90, 110 ) );
		case 'stacker':
			return array( 190, '<path d="M96 0C120 -20 140 -62 158 -62S194 -20 214 0z" fill="url(#vc-ore)"/><path d="M-138 0L-128 -26H-34L-24 0z" fill="url(#vc-steel)"/><path d="M-114 -26V-198H-48V-26" fill="#0b2545" stroke="#a9c4e4" stroke-width="5"/><path d="M-114 -140L-48 -84M-48 -140L-114 -84M-114 -198L-48 -140M-48 -198L-114 -140M-114 -84L-48 -26M-48 -84L-114 -26M-81 -198L108 -152" stroke="#5b7ba3" stroke-width="3"/><g transform="translate(-48 -70) rotate(-24)"><path class="vc-flow" style="--p:-32px;--t:1.4s" d="M10 -14H198" stroke="#c98a63" stroke-width="13" stroke-linecap="round" stroke-dasharray="0 16"/><rect x="-8" y="-8" width="214" height="20" rx="10" fill="url(#vc-steel)" stroke="#7fb6ef" stroke-opacity=".7" stroke-width="2"/></g><path class="vc-flow" style="--p:-44px;--t:.8s" d="M146 -154Q158 -130 158 -62" stroke="#c98a63" stroke-width="11" stroke-linecap="round" stroke-dasharray="0 22"/>' . rdsco_vc_camera( 50, -216, 82, 70, -18 ) );
		case 'disc':
			return array( 190, '<path d="M-70 0h150l-14 -16h-122z" fill="url(#vc-steel)"/><path d="M-10 -14L6 -92H34L46 -14z" fill="#0b2545" stroke="#a9c4e4" stroke-width="4"/><g transform="translate(-2 -106) rotate(-32)"><path d="M-112 0v18c0 24 50 42 112 42s112-18 112-42V0z" fill="#174a86" stroke="#7fb6ef" stroke-opacity=".6" stroke-width="2"/><ellipse rx="112" ry="42" fill="#0b2545" stroke="#a9c4e4" stroke-width="5"/><g stroke="#c98a63" stroke-linecap="round" fill="none"><ellipse class="vc-flow" style="--p:-51px;--t:2.6s" rx="92" ry="31" stroke-width="12" stroke-dasharray="0 17"/><ellipse class="vc-flow" style="--p:-48px;--t:3.2s" rx="66" ry="21" stroke-width="11" stroke-dasharray="0 16"/><ellipse class="vc-flow" style="--p:-45px;--t:4s" rx="38" ry="10" stroke-width="10" stroke-dasharray="0 15"/></g></g>' . rdsco_vc_camera( -72, -218, 98, 92, -32 ) );
		case 'furnace':
			$cars = '';
			foreach ( array( -194, -120, -46, 28 ) as $x ) {
				$cars .= '<g transform="translate(' . $x . ' 0)"><path d="M-27 -45h54" stroke="#e06a33" stroke-width="12" stroke-linecap="round" stroke-dasharray="0 11"/><path d="M-34 -40h68v20h-68z" fill="url(#vc-steel)" stroke="#7fb6ef" stroke-opacity=".6"/><circle cx="-20" cy="-11" r="9" fill="#0b2545" stroke="#a9c4e4" stroke-width="3"/><circle cx="20" cy="-11" r="9" fill="#0b2545" stroke="#a9c4e4" stroke-width="3"/></g>';
			}
			return array( 190, '<g mask="url(#vc-fade)"><g class="vc-shift" style="--x:74px;--t:4s">' . $cars . '</g></g><path d="M-10 0V-96C-10 -140 24 -160 58 -160H110L150 -132V0z" fill="#0f2f58" stroke="#a9c4e4" stroke-width="4"/><path d="M-10 0V-96C-10 -136 18 -158 48 -158S106 -136 106 -96V0z" fill="#12356a" stroke="#a9c4e4" stroke-width="4"/><path d="M14 0V-88C14 -112 28 -128 48 -128S82 -112 82 -88V0z" fill="url(#vc-fire)"/><g transform="translate(46 0)"><path class="vc-flame" d="M-12 0c-12-28 6-38 8-62 14 10 10 20 18 26 4-8 2-14 0-20 18 18 20 36 8 56z" fill="#ffd27a" fill-opacity=".85"/></g><path d="M118 -160v-52h18v64" fill="#12356a" stroke="#a9c4e4" stroke-width="4"/><path class="vc-rise" d="M127 -222q-10-12 0-22" stroke="#7f9cc0" stroke-width="4" stroke-linecap="round"/>' . rdsco_vc_camera( -84, -172, 122, 120 ) );
		case 'steel':
			return array( 250, '<path d="M-170 0L-160 -78H-70L-60 0z" fill="url(#vc-steel)" stroke="#7fb6ef" stroke-opacity=".7" stroke-width="2"/><path class="vc-glow" d="M-160 -78h90l2 12h-94z" fill="#ffb25e"/><path d="M-100 -186C-116 -170 -118 -130 -116 -76" stroke="#ff9a45" stroke-width="13" stroke-linecap="round"/><path class="vc-flow" style="--p:-60px;--t:.7s" d="M-100 -186C-116 -170 -118 -130 -116 -76" stroke="#ffe7b8" stroke-width="5" stroke-linecap="round" stroke-dasharray="18 12"/><path class="vc-slag" d="M-100 -186C-116 -170 -118 -130 -116 -76" stroke="#3a4350" stroke-width="13" stroke-linecap="round" stroke-dasharray="9 400"/><path d="M0 0V-92M112 0V-92" stroke="#2f6eb3" stroke-width="12"/><path d="M-26 -2h164" stroke="#2f6eb3" stroke-width="8"/><g transform="translate(56 -140)"><g class="vc-tilt"><g transform="rotate(-66)"><path d="M-40 -142H40L74 -76V34C74 70 40 88 0 88S-74 70 -74 34V-76z" fill="#174a86" stroke="#a9c4e4" stroke-width="5"/><path d="M-40 -142H40L46 -130H-46z" fill="#ffb25e"/><path d="M-74 -20H74M-74 10H74" stroke="#5b7ba3" stroke-width="4"/><circle cy="-5" r="20" fill="#0b2545" stroke="#a9c4e4" stroke-width="4"/></g></g></g>' . rdsco_vc_camera( -216, -150, 92, 62, -78 ) );
		case 'cast':
			$rolls = '';
			foreach ( array( array( 190, -92 ), array( 110, -66 ), array( 30, -40 ), array( -50, -14 ) ) as $p ) {
				$rolls .= '<g transform="translate(' . $p[0] . ' ' . $p[1] . ')"><path d="M-150 -34L36 14" stroke="#5b7ba3" stroke-width="20" stroke-linecap="round"/><path d="M-150 -34L36 14" stroke="#12356a" stroke-width="14" stroke-linecap="round"/><ellipse cx="38" cy="15" rx="8" ry="10" fill="#0b2545" stroke="#a9c4e4" stroke-width="3"/></g>';
			}
			return array( 250, $rolls . '<g class="vc-slab"><path d="M-150 -62L90 -140L214 -108L-26 -30z" fill="url(#vc-hot)"/><path d="M-150 -62L-26 -30V-4L-150 -36z" fill="#a33c1f"/><path d="M-26 -30L214 -108V-82L-26 -4z" fill="#7d2a16"/><path d="M96 -116l14 -9 12 7 16 -10" stroke="#7d2a16" stroke-width="3"/><path d="M84 -112l-6 -8 14 -5M150 -118l6 7 -14 5" stroke="#f0b93a" stroke-width="3"/></g><g class="vc-beam"><path d="M-10 -190L-58 -92L66 -60L24 -182z" fill="url(#vc-beam)"/><path d="M-58 -92L66 -60" stroke="#fff" stroke-width="4"/></g><path d="M-74 -40V-214L92 -172V0" stroke="#2f6eb3" stroke-width="10" stroke-linejoin="round"/><g transform="translate(6 -196) skewY(14)"><rect x="-36" y="-17" width="72" height="34" rx="4" fill="url(#vc-steel)" stroke="#7fd3f7" stroke-width="2"/><path d="M-26 11h52" stroke="#d9f3ff" stroke-width="4" stroke-dasharray="8 4"/></g>' );
		case 'hot':
			$stand = static fn( int $x ): string => '<path d="M' . ( $x - 44 ) . ' 0v-196h88V0h-22v-174h-44V0z" fill="url(#vc-steel)" stroke="#7fb6ef" stroke-opacity=".7" stroke-width="2"/>' . rdsco_vc_roll( $x, -134, 26 ) . rdsco_vc_roll( $x, -91, 14, true ) . rdsco_vc_roll( $x, -51, 14 ) . rdsco_vc_roll( $x, -14, 14, true );
			return array( 300, rdsco_vc_rollers( -270, -50, 6, 36, true ) . rdsco_vc_rollers( 18, -50, 2, 36, true ) . rdsco_vc_rollers( 270, -50, 1, 36, true ) . '<path d="M300 -86H176L150 -76H-34V-66H150L176 -60H300z" fill="url(#vc-hot)"/><path d="M-46 -76H-300V-66H-46z" fill="url(#vc-hot)"/><path class="vc-flow" style="--p:-88px;--t:1.6s" d="M300 -71H-34M-46 -71H-300" stroke="#ffd9b0" stroke-opacity=".7" stroke-width="3" stroke-dasharray="26 18"/>' . $stand( 214 ) . $stand( 110 ) . '<path d="M-78 0V-190H-2V0" stroke="#a9c4e4" stroke-width="6"/><g class="vc-chop"><path d="M-66 -128L-40 -88L-14 -128" fill="#d9f3ff"/><path d="M-66 -186H-14V-128L-40 -104L-66 -128z" fill="url(#vc-steel)" stroke="#7fb6ef" stroke-width="2"/></g><path d="M-62 -28L-40 -56L-18 -28z" fill="#a9c4e4"/>' . rdsco_vc_camera( 34, -206, 130, 46 ) . rdsco_vc_camera( -190, -180, 104, 130 ) );
		case 'coil':
			return array( 190, '<path d="M4 -10H176L136 -44H4z" fill="url(#vc-hot)"/><path class="vc-flow" style="--p:-88px;--t:1.6s" d="M20 -26H150" stroke="#ffd9b0" stroke-opacity=".7" stroke-width="3" stroke-dasharray="26 18"/><g transform="translate(-30 -82)"><circle r="82" fill="url(#vc-coil)" stroke="#ffc08a" stroke-width="3"/><g class="vc-spin vc-spin--slow" stroke="#7d2a16" stroke-width="2.5"><circle r="68" stroke-dasharray="190 24"/><circle r="55" stroke-dasharray="150 23"/><circle r="43" stroke-dasharray="112 23"/></g><circle r="30" fill="#06142a" stroke="#ffc08a" stroke-width="3"/></g>' );
		case 'pickle':
			$strip = 'M-230 -128H-104L-72 -26H32L62 -128H230';
			return array( 250, '<path d="M-130 0V-92H86V0z" fill="#0b2545" stroke="#a9c4e4" stroke-width="5"/><path d="M-126 -74q18 -8 36 0t36 0 36 0 36 0 36 0 28 0V-4H-126z" fill="#43d392" fill-opacity=".28"/><g stroke="#43d392" stroke-width="2"><circle class="vc-bubble" cx="-52" cy="-14" r="5"/><circle class="vc-bubble" style="--d:-.7s" cx="-22" cy="-14" r="4"/><circle class="vc-bubble" style="--d:-1.5s" cx="6" cy="-14" r="6"/><circle class="vc-bubble" style="--d:-1.1s" cx="-96" cy="-14" r="4"/><circle class="vc-bubble" style="--d:-1.9s" cx="58" cy="-14" r="4"/></g><path d="' . $strip . '" stroke="#b9c9db" stroke-width="7" stroke-linejoin="round"/><path class="vc-flow" style="--p:-88px;--t:2.4s" d="' . $strip . '" stroke="#fff" stroke-width="3" stroke-dasharray="26 18"/><path d="M-212 -100V0M212 -100V0" ' . $frame . '/>' . rdsco_vc_roll( -106, -112, 14 ) . rdsco_vc_roll( -70, -40, 13, true ) . rdsco_vc_roll( 30, -40, 13, true ) . rdsco_vc_roll( 64, -112, 14 ) . rdsco_vc_roll( -212, -112, 12 ) . rdsco_vc_roll( 212, -112, 12 ) . rdsco_vc_camera( 142, -220, 90, 96 ) );
		case 'tin':
			$strip = 'M-290 -128H-124V-34Q-124 -22 -112 -22H-60Q-48 -22 -48 -34V-196H20V-128H300';
			return array( 300, '<path d="M-150 0V-78H-20V0z" fill="#0b2545" stroke="#a9c4e4" stroke-width="5"/><path d="M-146 -58q16 -7 32 0t32 0 32 0 26 0V-4H-146z" fill="#7fd3f7" fill-opacity=".35"/><path class="vc-glow" d="M-110 -52v26M-62 -52v26" stroke="#7fd3f7" stroke-width="4"/><path d="' . $strip . '" stroke="#b9c9db" stroke-width="7" stroke-linejoin="round"/><path class="vc-flow" style="--p:-88px;--t:2.4s" d="' . $strip . '" stroke="#fff" stroke-width="3" stroke-dasharray="26 18"/><path d="M-262 -100V0M276 -100V0" ' . $frame . '/>' . rdsco_vc_roll( -138, -112, 14 ) . rdsco_vc_roll( -86, -36, 15, true ) . rdsco_vc_roll( -14, -182, 15 ) . rdsco_vc_roll( 34, -112, 14 ) . rdsco_vc_roll( -262, -112, 12 ) . rdsco_vc_roll( 276, -112, 12 ) . rdsco_vc_camera( 104, -220, 90, 86 ) . '<path d="M236 0V-190H176V-156M236 -66H176V-100" stroke="#2f6eb3" stroke-width="18" stroke-linejoin="round"/><path d="M168 -158h16v14h-16zM168 -112h16v14h-16z" fill="#a9c4e4"/><path class="vc-flow" style="--p:-18px;--t:.5s" d="M176 -144V-112" stroke="#f0b93a" stroke-width="4" stroke-dasharray="5 4"/>' );
	}
	return array( 190, '' );
}

add_shortcode(
	'rds_value_chain',
	function () {
		wp_enqueue_style( 'rdsco-value-chain' );
		wp_enqueue_script( 'rdsco-value-chain' );

		$items = '';
		foreach ( rdsco_value_chain_stages() as $key => $stage ) {
			list( $half, $svg ) = rdsco_value_chain_view( $key );
			$tags               = '';
			foreach ( $stage[2] as $sys ) {
				$product = $sys[2] ? get_page_by_path( $sys[2], OBJECT, 'rds_product' ) : null;
				$text    = esc_html( $sys[0] ) . ( $sys[1] ? ' <b>' . esc_html( $sys[1] ) . '</b>' : '' );
				$tags   .= $product && 'publish' === $product->post_status
					? '<li><a href="' . esc_url( get_permalink( $product ) ) . '">' . $text . '</a></li>'
					: '<li><span>' . $text . '</span></li>';
			}
			$items .= sprintf(
				'<li class="rds-chain__stage rds-chain__stage--%1$s" data-row="%2$d"><svg class="rds-chain__view" viewBox="-%3$d -250 %4$d 250" fill="none" aria-hidden="true" focusable="false">%5$s</svg><div class="rds-chain__text">%6$s<h3>%7$s</h3>%8$s</div></li>',
				esc_attr( $key ),
				$stage[0],
				$half,
				$half * 2,
				$svg,
				'pickle' === $key || 'tin' === $key ? '<p class="rds-chain__area">' . esc_html__( 'Cold rolling', 'rdsco' ) . '</p>' : '',
				esc_html( $stage[1] ),
				$tags ? '<ul>' . $tags . '</ul>' : ''
			);
		}

		$defs = '<svg class="rds-chain__defs" width="0" height="0" aria-hidden="true" focusable="false"><defs>';
		foreach (
			array(
				'steel'    => array( '#2f6eb3', '#174a86' ),
				'hot'      => array( '#f59a58', '#d0572f' ),
				'ore'      => array( '#b5714c', '#7a4634' ),
				'ore-dark' => array( '#8a523a', '#4f2e24' ),
				'fire'     => array( '#8f2f16', '#f08a3c' ),
			) as $id => $c
		) {
			$defs .= '<linearGradient id="vc-' . $id . '" x1="0" y1="0" x2="0" y2="1"><stop stop-color="' . $c[0] . '"/><stop offset="1" stop-color="' . $c[1] . '"/></linearGradient>';
		}
		$defs .= '<radialGradient id="vc-coil"><stop offset=".3" stop-color="#d0572f"/><stop offset="1" stop-color="#f08a4b"/></radialGradient><linearGradient id="vc-beam" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#7fd3f7" stop-opacity=".5"/><stop offset="1" stop-color="#7fd3f7" stop-opacity=".12"/></linearGradient><linearGradient id="vc-fade-g" gradientUnits="userSpaceOnUse" x1="-190" x2="-140" y1="0" y2="0"><stop stop-color="#000"/><stop offset="1" stop-color="#fff"/></linearGradient><mask id="vc-fade" maskUnits="userSpaceOnUse" x="-190" y="-70" width="230" height="72"><path d="M-190 -70H40V2H-190z" fill="url(#vc-fade-g)"/></mask></defs></svg>';

		return '<div class="rds-chain" data-rds-chain>' . $defs . '<ol class="rds-chain__list">' . $items . '</ol><button class="rds-chain__btn" type="button" data-play="' . esc_attr__( 'Play animation', 'rdsco' ) . '" data-pause="' . esc_attr__( 'Pause animation', 'rdsco' ) . '">' . esc_html__( 'Pause animation', 'rdsco' ) . '</button></div>';
	}
);
