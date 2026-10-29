<?php

declare(strict_types=1);

/**
 * Register gatekeeper service provider.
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

use OWC\MijnVergunningen\Auth\DigiD;
use OWC\MijnVergunningen\ContainerResolver;
use WP_Post;

/**
 * Pages with a Mijn Vergunningen block show personal data:
 * - they are never cached by browsers, proxies or page caches, and not indexed;
 * - visitors without a DigiD session are redirected to the configured login page, if any.
 *
 * @since 0.1.0
 */
class GatekeeperServiceProvider extends ServiceProvider
{
	public const BLOCKS = array(
		'owc-mijn-vergunningen/mijn-vergunningen',
		'owc-mijn-vergunningen/vergunning',
	);

	/**
	 * @inheritDoc
	 */
	public function register(): void
	{
		add_action( 'template_redirect', $this->handle_protected_page( ... ), 1 );
	}

	public function handle_protected_page(): void
	{
		if ( ! is_singular() ) {
			return;
		}

		$post = get_queried_object();

		if ( ! $post instanceof WP_Post || ! $this->has_protected_block( $post ) ) {
			return;
		}

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );

		if ( '' !== DigiD::make()->bsn() ) {
			return;
		}

		$login_page_id = (int) ContainerResolver::make()->get( 'gatekeeper.login-page-id' );
		$redirect_url  = 0 < $login_page_id && $login_page_id !== $post->ID ? get_permalink( $login_page_id ) : false;

		if ( false === $redirect_url ) {
			return; // The blocks show a message to log in instead.
		}

		wp_safe_redirect( $redirect_url );
		exit;
	}

	protected function has_protected_block( WP_Post $post ): bool
	{
		foreach ( self::BLOCKS as $block ) {
			if ( has_block( $block, $post ) ) {
				return true;
			}
		}

		return false;
	}
}
