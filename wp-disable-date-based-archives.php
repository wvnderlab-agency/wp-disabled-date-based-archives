<?php

/*
 * Plugin Name:     Wvnderlab - Disable Date Archives
 * Plugin URI:      https://github.com/wvnderlab-agency/disable-posts/
 * Description:     Deactivate the default post tags.
 * Author:          Wvnderlab Agency
 * Author URI:      https://wvnderlab.com
 * Text Domain:     wvnderlab-disable-date-based-archives
 * Version:         0.1.0
 */

/*
 *  ################
 *  ##            ##    Copyright (c) 2026 Wvnderlab Agency
 *  ##
 *  ##   ##  ###  ##    ✉️ moin@wvnderlab.com
 *  ##    #### ####     🔗 https://wvnderlab.com
 *  #####  ##  ###
 */

declare(strict_types=1);

namespace WvnderlabAgency\DisableTags;

use WP_Query;

defined( 'ABSPATH' ) || die;

// Return early if running in WP-CLI context.
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	return;
}

/**
 * Filter: Disable Date Archives Enabled
 *
 * @param bool $enabled Whether to enable the disable functionality. Default true.
 * @return bool
 */
if ( ! apply_filters( 'wvnderlab/disable-date-based-archives/enabled', true ) ) {
	return;
}

/**
 * Disable Date Archives Queries
 *
 * @link   https://developer.wordpress.org/reference/hooks/pre_get_posts/
 * @hooked action pre_get_posts
 *
 * @param WP_Query $query The WP_Query instance.
 * @return void
 */
function disable_date_archives_query( WP_Query $query ): void {

	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	if ( $query->is_date() ) {
		$query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}

add_action( 'pre_get_posts', __NAMESPACE__ . '\\disable_date_archives_query', PHP_INT_MAX );

/**
 * Redirect or Disable Date Archive Requests
 *
 * @link   https://developer.wordpress.org/reference/hooks/template_redirect/
 * @hooked action template_redirect
 *
 * @return void
 */
function disable_or_redirect_date_archives(): void {

	if ( ! is_date() ) {
		return;
	}

	if (
		is_admin()
		|| wp_doing_ajax()
		|| wp_doing_cron()
		|| ( defined( 'REST_REQUEST' ) && REST_REQUEST )
	) {
		return;
	}

	/**
	 * Filter: Disable Date Archives Status Code
	 *
	 * Supported:
	 * - 301 / 302 / 307 / 308 → redirect
	 * - 404 / 410             → no redirect, proper error response
	 *
	 * @param int $status_code The HTTP status code. Default 404.
	 */
	$status_code = (int) apply_filters(
		'wvnderlab/disable-date-based-archives/status-code',
		404
	);

	// Handle 404 / 410.
	if ( in_array( $status_code, array( 404, 410 ), true ) ) {

		global $wp_query;

		$wp_query->set_404();
		status_header( $status_code );
		nocache_headers();

		$template = get_query_template( '404' );

		if ( $template ) {
			include $template;
		} else {
			wp_die(
				esc_html__( '404 Not Found', 'wvnderlab-disable-date-based-archives' ),
				esc_html__( 'Not Found', 'wvnderlab-disable-date-based-archives' ),
				array( 'response' => esc_html( $status_code ) )
			);
		}

		exit;
	}

	// Ensure valid redirect code.
	if ( $status_code < 300 || $status_code > 399 ) {
		$status_code = 301;
	}

	/**
	 * Filter: Disable Date Archives Redirect URL
	 *
	 * @param string $redirect_url The URL to redirect to. Default homepage.
	 */
	$redirect_url = (string) apply_filters(
		'wvnderlab/disable-date-based-archives/redirect-url',
		home_url()
	);

	if ( empty( $redirect_url ) ) {
		$redirect_url = home_url();
	}

	wp_safe_redirect( $redirect_url, $status_code );
	exit;
}

add_action( 'template_redirect', __NAMESPACE__ . '\\disable_or_redirect_date_archives', PHP_INT_MIN );

/**
 * Remove Date Archive Links
 *
 * @link   https://developer.wordpress.org/reference/hooks/get_archives_link/
 * @hooked filter get_archives_link
 *
 * @return string
 */
function remove_date_archive_links(): string {

	return '';
}

add_filter( 'get_archives_link', __NAMESPACE__ . '\\remove_date_archive_links', PHP_INT_MAX );

/**
 * Remove Date Archives Widget
 *
 * @link   https://developer.wordpress.org/reference/hooks/widgets_init/
 * @hooked action widgets_init
 *
 * @return void
 */
function unregister_archives_widget(): void {
	unregister_widget( 'WP_Widget_Archives' );
}

add_action( 'widgets_init', __NAMESPACE__ . '\\unregister_archives_widget', PHP_INT_MAX );

/**
 * Remove Date Rewrite Rules
 *
 * @link   https://developer.wordpress.org/reference/hooks/rewrite_rules_array/
 * @hooked filter rewrite_rules_array
 *
 * @param array<string,string> $rules Rewrite rules.
 * @return array<string,string>
 */
function remove_date_rewrite_rules( array $rules ): array {

	foreach ( $rules as $rule => $rewrite ) {
		if ( preg_match( '/\d{4}\/\d{2}/', $rule ) ) {
			unset( $rules[ $rule ] );
		}
	}

	return $rules;
}

add_filter( 'rewrite_rules_array', __NAMESPACE__ . '\\remove_date_rewrite_rules', PHP_INT_MAX );
