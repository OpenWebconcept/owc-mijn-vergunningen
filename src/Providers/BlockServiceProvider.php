<?php

declare(strict_types=1);

/**
 * Register block service provider.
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

use OWC\MijnVergunningen\Blocks\MijnVergunningen;
use OWC\MijnVergunningen\Blocks\Vergunning;
use OWC\MijnVergunningen\PluginLifecycle;
use Throwable;
use WP_Block_Editor_Context;
use WP_Block_Type;

use function OWC\Centric\apiClientManager;

/**
 * Registers the blocks and the URL of the detail page: /vergunning/{zaaknummer}/.
 *
 * @since 0.1.0
 */
class BlockServiceProvider extends ServiceProvider
{
	public const BLOCK_CATEGORY   = 'owc-mijn-vergunningen';
	public const DETAIL_PAGE_SLUG = 'vergunning';
	public const QUERY_VAR        = 'owc-vergunning';

	/**
	 * Allowed characters of a zaaknummer in the URL, e.g. 2025OPA045703.
	 */
	public const ZAAKNUMMER_PATTERN = '[A-Za-z0-9.-]{1,64}';

	protected bool $client_options_added = false;

	/**
	 * @inheritDoc
	 */
	public function register(): void
	{
		add_filter( 'query_vars', $this->add_query_vars( ... ) );
		add_action( 'init', $this->register_rewrite_rules( ... ) );
		add_action( 'init', $this->flush_rewrite_rules( ... ), 99 );
		add_filter( 'block_categories_all', $this->register_block_category( ... ), 10, 2 );
		add_action( 'init', $this->register_blocks( ... ) );
	}

	public static function permalink( string $zaaknummer ): string
	{
		if ( 1 !== preg_match( '/^' . self::ZAAKNUMMER_PATTERN . '$/', $zaaknummer ) ) {
			return '';
		}

		return home_url( sprintf( '/%s/%s/', self::DETAIL_PAGE_SLUG, rawurlencode( $zaaknummer ) ) );
	}

	public function add_query_vars( array $vars ): array
	{
		$vars[] = self::QUERY_VAR;

		return $vars;
	}

	public function register_rewrite_rules(): void
	{
		add_rewrite_rule(
			'^' . self::DETAIL_PAGE_SLUG . '/(' . self::ZAAKNUMMER_PATTERN . ')/?$',
			'index.php?pagename=' . self::DETAIL_PAGE_SLUG . '&' . self::QUERY_VAR . '=$matches[1]',
			'top'
		);
	}

	/**
	 * Flushes the rewrite rules once after activation, when the rule above is registered.
	 */
	public function flush_rewrite_rules(): void
	{
		if ( ! get_option( PluginLifecycle::FLUSH_REWRITE_RULES_OPTION ) ) {
			return;
		}

		flush_rewrite_rules();
		delete_option( PluginLifecycle::FLUSH_REWRITE_RULES_OPTION );
	}

	public function register_block_category( array $block_categories, WP_Block_Editor_Context $block_editor_context ): array
	{
		$block_categories[] = array(
			'slug'  => self::BLOCK_CATEGORY,
			'title' => 'OWC Mijn Vergunningen',
		);

		return $block_categories;
	}

	public function register_blocks(): void
	{
		$blocks = array(
			'mijn-vergunningen' => new MijnVergunningen(),
			'vergunning'        => new Vergunning(),
		);

		foreach ( $blocks as $directory => $block ) {
			$path = owc_mijn_vergunningen_asset_path( $directory );

			if ( ! file_exists( $path . '/block.json' ) ) {
				continue; // Assets are not built.
			}

			$block_type = register_block_type(
				$path,
				array(
					'render_callback' => array( $block, 'render' ),
					'category'        => self::BLOCK_CATEGORY,
				)
			);

			if ( $block_type instanceof WP_Block_Type ) {
				$this->add_client_options( $block_type );
			}
		}
	}

	/**
	 * Passes the configured Centric clients to the block editor, once.
	 */
	protected function add_client_options( WP_Block_Type $block_type ): void
	{
		if ( $this->client_options_added || ! is_admin() || empty( $block_type->editor_script_handles ) ) {
			return;
		}

		try {
			$names = apiClientManager()->getClientNames();
		} catch ( Throwable $e ) {
			$names = array();
		}

		$options = array_map(
			fn ( string $name ) => array(
				'value' => $name,
				'label' => $name,
			),
			$names
		);

		$this->client_options_added = wp_add_inline_script(
			$block_type->editor_script_handles[0],
			'window.owcMijnVergunningen = window.owcMijnVergunningen || {}; window.owcMijnVergunningen.clientOptions = ' . wp_json_encode( $options ) . ';',
			'before'
		);
	}
}
