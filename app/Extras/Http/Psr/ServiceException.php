<?php

declare(strict_types=1);

namespace App\Extras\Http\Psr;

use Psr\Container\ContainerExceptionInterface;

/**
 * Échec de résolution d'un service (contrat PSR-11).
 */
final class ServiceException extends \RuntimeException implements ContainerExceptionInterface
{
}
