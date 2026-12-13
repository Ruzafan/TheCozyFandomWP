<?php
/**
 * Serves the Stripe/Apple Pay domain association file at /.well-known/
 * without TranslatePress/canonical redirects and triggers WooPayments
 * domain re-verification once per version bump.
 *
 * @package CozyFandomChild
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'COZY_APPLE_PAY_FIX_VERSION', '2026-12-12-v2' );
define( 'COZY_APPLE_PAY_WELL_KNOWN_PATH', '/.well-known/apple-developer-merchantid-domain-association' );

/**
 * Return the normalized URL path for the current request or supplied URL.
 *
 * @param string $url Optional URL to parse instead of REQUEST_URI.
 * @return string
 */
function cozy_apple_pay_request_path( $url = '' ) {
	if ( '' !== $url ) {
		$path = wp_parse_url( $url, PHP_URL_PATH );
		return is_string( $path ) ? $path : '';
	}

	if ( empty( $_SERVER['REQUEST_URI'] ) ) {
		return '';
	}

	$raw_uri = wp_unslash( $_SERVER['REQUEST_URI'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$path    = wp_parse_url( $raw_uri, PHP_URL_PATH );
	return is_string( $path ) ? $path : '';
}

/**
 * Determine whether a request targets any /.well-known/ endpoint.
 *
 * @param string $url Optional URL to inspect instead of REQUEST_URI.
 * @return bool
 */
function cozy_apple_pay_is_well_known_request( $url = '' ) {
	$path = cozy_apple_pay_request_path( $url );
	if ( '' === $path ) {
		return false;
	}
	return 0 === strpos( $path, '/.well-known/' ) || '/.well-known' === $path;
}

/**
 * Return the official Stripe Apple Pay domain association verification payload.
 *
 * @return string
 */
function cozy_apple_pay_get_association_payload() {
	static $payload = null;
	if ( null !== $payload ) {
		return $payload;
	}

	$data_file = __DIR__ . '/apple-pay-association-data.php';
	$raw       = file_exists( $data_file ) ? require $data_file : '';
	$payload   = is_string( $raw ) ? trim( $raw ) : '';
	return $payload;
}

/**
 * Never let TranslatePress add a language prefix redirect to /.well-known/ paths.
 */
add_filter(
	'trp_allow_language_redirect',
	function ( $allow_redirect, $needed_language = '', $current_page_url = '' ) {
		if ( cozy_apple_pay_is_well_known_request() || ( is_string( $current_page_url ) && cozy_apple_pay_is_well_known_request( $current_page_url ) ) ) {
			return false;
		}
		return $allow_redirect;
	},
	10,
	3
);

/**
 * Skip TranslatePress processing entirely on /.well-known/ endpoints.
 */
add_filter(
	'trp_allow_tp_to_run',
	function ( $allow_tp ) {
		if ( cozy_apple_pay_is_well_known_request() ) {
			return false;
		}
		return $allow_tp;
	},
	10
);

/**
 * Prevent WordPress canonical redirects (trailing slash or host swaps) on /.well-known/.
 */
add_filter(
	'redirect_canonical',
	function ( $redirect_url ) {
		if ( cozy_apple_pay_is_well_known_request() ) {
			return false;
		}
		return $redirect_url;
	},
	10
);

/**
 * Serve /.well-known/apple-developer-merchantid-domain-association cleanly before theme/plugin redirects.
 */
add_action(
	'after_setup_theme',
	function () {
		if ( COZY_APPLE_PAY_WELL_KNOWN_PATH !== cozy_apple_pay_request_path() ) {
			return;
		}

		$payload = cozy_apple_pay_get_association_payload();
		if ( '' === $payload ) {
			return;
		}

		if ( ! headers_sent() ) {
			status_header( 200 );
			header( 'Content-Type: text/plain; charset=utf-8' );
			header( 'Cache-Control: public, max-age=3600' );
			header( 'X-LiteSpeed-Cache-Control: no-cache' );
		}

		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : 'GET'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( 'HEAD' !== $method ) {
			echo $payload; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		exit;
	},
	0
);

/**
 * Write the static verification file to ABSPATH/.well-known/ so the web server can serve it directly.
 *
 * @return bool
 */
function cozy_apple_pay_ensure_well_known_file() {
	$payload = cozy_apple_pay_get_association_payload();
	if ( '' === $payload || ! defined( 'ABSPATH' ) ) {
		return false;
	}

	$dir  = trailingslashit( ABSPATH ) . '.well-known';
	$file = $dir . '/apple-developer-merchantid-domain-association';

	if ( file_exists( $file ) ) {
		$existing = @file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( is_string( $existing ) && trim( $existing ) === $payload ) {
			return true;
		}
	}

	if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
		return false;
	}

	$written = @file_put_contents( $file, $payload, LOCK_EX ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	if ( false === $written ) {
		return false;
	}

	@chmod( $file, 0644 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod
	return true;
}

/**
 * One-shot post-deploy setup: materialize .well-known file, purge LiteSpeed cache,
 * and ask WooPayments/Stripe to verify the domain now that .well-known returns 200 OK.
 */
function cozy_apple_pay_sync_once() {
	if ( wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return;
	}

	if ( get_option( 'cozy_apple_pay_fix_version' ) === COZY_APPLE_PAY_FIX_VERSION ) {
		return;
	}

	if ( get_transient( 'cozy_apple_pay_fix_lock' ) ) {
		return;
	}

	if ( ! class_exists( 'WC_Payments' ) ) {
		return;
	}

	if ( ! class_exists( 'WC_Payments_Apple_Pay_Registration' ) && defined( 'WCPAY_ABSPATH' ) ) {
		$reg_file = WCPAY_ABSPATH . 'includes/class-wc-payments-apple-pay-registration.php';
		if ( file_exists( $reg_file ) ) {
			require_once $reg_file;
		}
	}

	if ( ! class_exists( 'WC_Payments_Apple_Pay_Registration' ) ) {
		return;
	}

	set_transient( 'cozy_apple_pay_fix_lock', 1, 60 );

	$file_ok = cozy_apple_pay_ensure_well_known_file();

	if ( has_action( 'litespeed_purge_all' ) ) {
		do_action( 'litespeed_purge_all' );
	}

	$gateway           = WC_Payments::get_gateway();
	$site_host         = wp_parse_url( get_site_url(), PHP_URL_HOST );
	$home_host         = wp_parse_url( get_home_url(), PHP_URL_HOST );
	$before_domain     = $gateway ? $gateway->get_option( 'apple_pay_verified_domain' ) : '';
	$before_domain_set = $gateway ? $gateway->get_option( 'apple_pay_domain_set' ) : '';
	$pr_opt            = $gateway ? $gateway->get_option( 'payment_request' ) : '';
	$after_domain      = $before_domain;
	$after_domain_set  = $before_domain_set;
	$domain_error      = '';
	$direct_reg_json   = '';
	$exception_message = '';

	try {
		if ( $gateway ) {
			$api_client = WC_Payments::get_payments_api_client();
			if ( is_string( $site_host ) && '' !== $site_host && method_exists( $api_client, 'register_domain' ) ) {
				$direct_reg      = $api_client->register_domain( $site_host );
				$direct_reg_json = wp_json_encode( $direct_reg );
			}

			$registration = new WC_Payments_Apple_Pay_Registration(
				$api_client,
				WC_Payments::get_account_service(),
				$gateway
			);
			$registration->register_domain();

			$after_domain     = $gateway->get_option( 'apple_pay_verified_domain' );
			$after_domain_set = $gateway->get_option( 'apple_pay_domain_set' );
			$err_option       = get_option( WC_Payments_Apple_Pay_Registration::APPLE_PAY_DOMAIN_ERROR_OPTION, '' );
			$domain_error     = is_string( $err_option ) ? $err_option : wp_json_encode( $err_option );
		}
	} catch ( Throwable $e ) {
		$exception_message = $e->getMessage();
	}

	update_option( 'cozy_apple_pay_fix_version', COZY_APPLE_PAY_FIX_VERSION, true );
	delete_transient( 'cozy_apple_pay_fix_lock' );

	error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		sprintf(
			'[Cozy Apple Pay Fix] version=%s file_ok=%s site=%s home=%s pr=%s before_domain=%s before_set=%s after_domain=%s after_set=%s err=%s direct=%s exc=%s',
			COZY_APPLE_PAY_FIX_VERSION,
			$file_ok ? '1' : '0',
			(string) $site_host,
			(string) $home_host,
			(string) $pr_opt,
			(string) $before_domain,
			(string) $before_domain_set,
			(string) $after_domain,
			(string) $after_domain_set,
			(string) $domain_error,
			(string) $direct_reg_json,
			(string) $exception_message
		)
	);
}
add_action( 'init', 'cozy_apple_pay_sync_once', 40 );
