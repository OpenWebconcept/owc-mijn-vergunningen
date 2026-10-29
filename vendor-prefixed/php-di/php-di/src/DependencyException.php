<?php
/**
 * @license MIT
 *
 * Modified by plugin on 30-October-2026 using {@see https://github.com/BrianHenryIE/strauss}.
 */

declare(strict_types=1);

namespace OWC\MijnVergunningen\Vendor_Prefixed\DI;

use OWC\MijnVergunningen\Vendor_Prefixed\Psr\Container\ContainerExceptionInterface;

/**
 * Exception for the Container.
 */
class DependencyException extends \Exception implements ContainerExceptionInterface
{
}
