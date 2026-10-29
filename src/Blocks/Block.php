<?php

declare(strict_types=1);

/**
 * Base class of the blocks.
 *
 * @package OWC_Mijn_Vergunningen
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\MijnVergunningen\Blocks;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use OWC\Centric\Contracts\Client;
use OWC\MijnVergunningen\Auth\DigiD;
use OWC\MijnVergunningen\ContainerResolver;
use OWC\MijnVergunningen\Services\LoggerService;
use OWC\MijnVergunningen\Services\VergunningenService;
use OWC\MijnVergunningen\Services\ZakenCache;
use Throwable;
use WP_Block;
use WP_Screen;

use function OWC\Centric\apiClientManager;

/**
 * Base class of the blocks: resolves the BSN of the DigiD session and the Centric client.
 *
 * @since 0.1.0
 */
abstract class Block
{
	/**
	 * Render callback of the block. The signature is dictated by register_block_type().
	 */
	final public function render( array $attributes, string $block_content, WP_Block $block ): string // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	{
		if ( $this->is_block_editor() ) {
			return $this->render_placeholder();
		}

		$bsn = DigiD::make()->bsn();

		if ( '' === $bsn ) {
			return $this->render_error( __( 'Je moet ingelogd zijn met DigiD om je aanvragen te kunnen zien.', 'owc-mijn-vergunningen' ) );
		}

		try {
			$client = $this->resolve_client( (string) ( $attributes['client'] ?? '' ) );
		} catch ( Throwable $e ) {
			LoggerService::log_exception( $e, array( 'context' => 'Resolving the Centric client failed.' ) );

			return $this->render_error( __( 'De koppeling met het vergunningensysteem is niet geconfigureerd.', 'owc-mijn-vergunningen' ) );
		}

		$service = new VergunningenService( $client, ContainerResolver::make()->get( ZakenCache::class ) );

		return $this->render_block( $attributes, $bsn, $service );
	}

	abstract protected function render_block( array $attributes, string $bsn, VergunningenService $service ): string;

	abstract protected function render_placeholder(): string;

	/**
	 * Uses the client selected in the block, or the first configured client.
	 */
	protected function resolve_client( string $name ): Client
	{
		$manager = apiClientManager();

		if ( '' === $name ) {
			$name = (string) ( $manager->getClientNames()[0] ?? '' );
		}

		return $manager->getClient( $name );
	}

	protected function render_error( string $message ): string
	{
		return owc_mijn_vergunningen_render_view( 'owc-error', array( 'message' => $message ) );
	}

	protected function data_age_notice(): string
	{
		$hours = (int) ContainerResolver::make()->get( 'display.data-age-hours' );

		/* translators: %d: number of hours */
		return sprintf( __( 'De gegevens kunnen tot %d uur oud zijn.', 'owc-mijn-vergunningen' ), $hours );
	}

	protected function is_block_editor(): bool
	{
		global $current_screen;

		if ( $current_screen instanceof WP_Screen && $current_screen->is_block_editor() ) {
			return true;
		}

		return defined( 'REST_REQUEST' ) && REST_REQUEST && 'edit' === sanitize_key( wp_unslash( $_GET['context'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
}
