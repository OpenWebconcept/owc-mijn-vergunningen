<?php

declare(strict_types=1);

/**
 * Register cache service provider.
 *
 * @package OWC_Mijn_Vergunningen
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\MijnVergunningen\Providers;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use OWC\MijnVergunningen\Services\ZakenCache;

/**
 * Handles the 'Cache legen' action on the settings page.
 *
 * @since 0.1.0
 */
class CacheServiceProvider extends ServiceProvider
{
	public const CLEAR_ACTION = 'owc_mijn_vergunningen_clear_cache';

	/**
	 * @inheritDoc
	 */
	public function register(): void
	{
		add_action( 'admin_post_' . self::CLEAR_ACTION, $this->handle_clear_cache_request( ... ) );
		add_action( 'admin_notices', $this->render_cache_cleared_notice( ... ) );
	}

	public function handle_clear_cache_request(): void
	{
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Je hebt geen toegang tot deze actie.', 'owc-mijn-vergunningen' ), 403 );
		}

		check_admin_referer( self::CLEAR_ACTION );

		$deleted = ZakenCache::flush();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'                 => OWC_MIJN_VERGUNNINGEN_SETTINGS_KEY,
					'owc-mv-cache-cleared' => $deleted,
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	public static function render_clear_cache_button(): void
	{
		printf(
			'<p><a class="button" href="%s">%s</a></p>',
			esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . self::CLEAR_ACTION ), self::CLEAR_ACTION ) ),
			esc_html__( 'Cache legen', 'owc-mijn-vergunningen' )
		);
	}

	public function render_cache_cleared_notice(): void
	{
		if ( ! isset( $_GET['owc-mv-cache-cleared'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		printf(
			'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
			esc_html__( 'De cache van Mijn Vergunningen is geleegd.', 'owc-mijn-vergunningen' )
		);
	}
}
