<?php
/**
 * Theme updates from GitHub Releases, shown in Dashboard → Updates like any other theme.
 *
 * How it works:
 * - style.css declares "Update URI: https://github.com/<owner>/<repo>", so WordPress.org never
 *   offers an update for this theme (no clash with a same-named theme there).
 * - The theme adds the latest GitHub release to WordPress's update list itself. A release asset named RDSCo_fresh_template.zip
 *   (built by .github/workflows/release.yml) is preferred; the source zipball is the fallback.
 * - Optional: define( 'RDSCO_GITHUB_TOKEN', '...' ) in wp-config.php for a private repository
 *   or to avoid GitHub API rate limits.
 *
 * @package RDSCo
 */

defined( 'ABSPATH' ) || exit;

const RDSCO_GH_REPO      = 'masoodvahid/RDSCO-WP-Dorsa-template';
const RDSCO_GH_ASSET     = 'RDSCo_fresh_template.zip';
const RDSCO_GH_TRANSIENT = 'rdsco_github_release';

/**
 * Latest release as [ version, package, url ], cached for six hours.
 */
function rdsco_github_release(): ?array {
	$cached = get_site_transient( RDSCO_GH_TRANSIENT );
	if ( is_array( $cached ) ) {
		return $cached ? $cached : null;
	}

	$response = wp_remote_get(
		'https://api.github.com/repos/' . RDSCO_GH_REPO . '/releases/latest',
		array(
			'timeout' => 10,
			'headers' => rdsco_github_headers( 'application/vnd.github+json' ),
		)
	);

	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		set_site_transient( RDSCO_GH_TRANSIENT, array(), HOUR_IN_SECONDS ); // Back off for an hour.
		return null;
	}

	$release = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( empty( $release['tag_name'] ) ) {
		set_site_transient( RDSCO_GH_TRANSIENT, array(), HOUR_IN_SECONDS );
		return null;
	}

	$package = (string) ( $release['zipball_url'] ?? '' );
	foreach ( (array) ( $release['assets'] ?? array() ) as $asset ) {
		if ( RDSCO_GH_ASSET === ( $asset['name'] ?? '' ) ) {
			$package = (string) $asset['browser_download_url'];
			break;
		}
	}

	$data = array(
		'version' => ltrim( (string) $release['tag_name'], 'vV' ),
		'package' => $package,
		'url'     => (string) ( $release['html_url'] ?? 'https://github.com/' . RDSCO_GH_REPO ),
	);
	set_site_transient( RDSCO_GH_TRANSIENT, $data, 6 * HOUR_IN_SECONDS );
	return $data;
}

function rdsco_github_headers( string $accept ): array {
	$headers = array(
		'Accept'     => $accept,
		'User-Agent' => 'RDSCo-Theme-Updater/' . RDSCO_VERSION,
	);
	if ( defined( 'RDSCO_GITHUB_TOKEN' ) && RDSCO_GITHUB_TOKEN ) {
		$headers['Authorization'] = 'Bearer ' . RDSCO_GITHUB_TOKEN;
	}
	return $headers;
}

/**
 * Add the GitHub release to WordPress's theme update list when it is newer.
 *
 * Hooked to both writing and reading the "update_themes" transient, so the update shows up
 * even when api.wordpress.org cannot be reached (WordPress stops its own check early then).
 * Only the write hook may call GitHub; the read hook uses the cached release.
 */
function rdsco_inject_update( $value, bool $may_fetch ) {
	if ( ! is_object( $value ) ) {
		$value = new stdClass();
	}
	$stylesheet = get_template();
	$theme      = wp_get_theme( $stylesheet );
	$release    = $may_fetch ? rdsco_github_release() : get_site_transient( RDSCO_GH_TRANSIENT );
	if ( ! is_array( $release ) || empty( $release['package'] ) ) {
		return $value;
	}
	$item = array(
		'theme'        => $stylesheet,
		'new_version'  => $release['version'],
		'url'          => $release['url'],
		'package'      => $release['package'],
		'requires'     => '6.5',
		'requires_php' => '8.1',
	);
	if ( version_compare( $release['version'], (string) $theme->get( 'Version' ), '>' ) ) {
		$value->response                = isset( $value->response ) ? (array) $value->response : array();
		$value->response[ $stylesheet ] = $item;
		if ( isset( $value->no_update[ $stylesheet ] ) ) {
			unset( $value->no_update[ $stylesheet ] );
		}
	} else {
		$value->no_update                = isset( $value->no_update ) ? (array) $value->no_update : array();
		$value->no_update[ $stylesheet ] = $item;
		if ( isset( $value->response[ $stylesheet ] ) ) {
			unset( $value->response[ $stylesheet ] );
		}
	}
	return $value;
}
add_filter( 'pre_set_site_transient_update_themes', fn( $value ) => rdsco_inject_update( $value, true ) );
add_filter( 'site_transient_update_themes', fn( $value ) => rdsco_inject_update( $value, false ) );

// "Check again" on Dashboard → Updates also refreshes the GitHub cache. Core runs its own theme
// check (wp_update_themes) on this hook at priority 10 and skips it if the last check was under a
// minute ago, so clear both caches first: the check on the same page load then asks GitHub again.
add_action(
	'load-update-core.php',
	function () {
		if ( isset( $_GET['force-check'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			delete_site_transient( RDSCO_GH_TRANSIENT );
			delete_site_transient( 'update_themes' );
		}
	},
	1
);

// Authenticate downloads from GitHub when a token is configured.
add_filter(
	'http_request_args',
	function ( array $args, string $url ) {
		if ( defined( 'RDSCO_GITHUB_TOKEN' ) && RDSCO_GITHUB_TOKEN && preg_match( '#^https://(api\.)?github\.com/#', $url ) ) {
			$args['headers']                  = isset( $args['headers'] ) ? (array) $args['headers'] : array();
			$args['headers']['Authorization'] = 'Bearer ' . RDSCO_GITHUB_TOKEN;
		}
		return $args;
	},
	10,
	2
);

// A source zipball unpacks to "owner-repo-sha/": rename it to the installed theme folder.
add_filter(
	'upgrader_source_selection',
	function ( $source, $remote_source, $upgrader, $hook_extra = array() ) {
		global $wp_filesystem;
		$theme = get_template();
		if ( is_wp_error( $source ) || empty( $hook_extra['theme'] ) || $hook_extra['theme'] !== $theme ) {
			return $source;
		}
		if ( basename( untrailingslashit( $source ) ) === $theme ) {
			return $source;
		}
		$target = trailingslashit( $remote_source ) . $theme . '/';
		if ( $wp_filesystem && $wp_filesystem->move( $source, $target, true ) ) {
			return $target;
		}
		return new WP_Error( 'rdsco_rename_failed', __( 'Could not rename the downloaded theme folder.', 'rdsco' ) );
	},
	10,
	4
);
