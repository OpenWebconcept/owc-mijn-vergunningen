<?php

declare(strict_types=1);

/**
 * Plugin lifecycle hooks for activation and deactivation.
 *
 * @package OWC_Mijn_Vergunningen
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\MijnVergunningen;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use OWC\MijnVergunningen\Providers\BlockServiceProvider;
use WP_Filesystem_Direct;
use WP_Post;

/**
 * Plugin lifecycle hooks for activation and deactivation.
 *
 * @since 0.1.0
 */
class PluginLifecycle
{
	public const FLUSH_REWRITE_RULES_OPTION = 'owc_mijn_vergunningen_flush_rewrite_rules';

	public function activate(): void
	{
		update_option( self::FLUSH_REWRITE_RULES_OPTION, true );
		$this->insert_detail_page();
	}

	public function deactivate(): void
	{
		flush_rewrite_rules();
		$this->remove_blade_cache_dir();
	}

	/**
	 * Creates the page that shows a single vergunningsaanvraag, see BlockServiceProvider::register_rewrite_rules().
	 */
	private function insert_detail_page(): void
	{
		$page = get_page_by_path( BlockServiceProvider::DETAIL_PAGE_SLUG );

		if ( $page instanceof WP_Post ) {
			return;
		}

		wp_insert_post(
			array(
				'post_title'   => 'Vergunning',
				'post_name'    => BlockServiceProvider::DETAIL_PAGE_SLUG,
				'post_content' => '<!-- wp:owc-mijn-vergunningen/vergunning /-->',
				'post_status'  => 'publish',
				'post_type'    => 'page',
			)
		);
	}

	private function remove_blade_cache_dir(): void
	{
		$uploads   = wp_upload_dir();
		$cache_dir = trailingslashit( $uploads['basedir'] ) . 'owc-mijn-vergunningen-blade';

		if ( ! is_dir( $cache_dir ) ) {
			return;
		}

		global $wp_filesystem;

		if ( ! $wp_filesystem instanceof WP_Filesystem_Direct ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			WP_Filesystem();
		}

		if ( $wp_filesystem instanceof WP_Filesystem_Direct ) {
			$wp_filesystem->delete( $cache_dir, true );
		}
	}
}
