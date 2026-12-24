<?php

declare(strict_types=1);

namespace App\Extras\Http\Psr;

use Psr\Container\NotFoundExceptionInterface;

/**
 * Service absent du conteneur (contrat PSR-11).
 */
final class ServiceIntrouvableException extends \RuntimeException implements NotFoundExceptionInterface
{
}
