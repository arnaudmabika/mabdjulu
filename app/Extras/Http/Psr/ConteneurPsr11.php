<?php

declare(strict_types=1);

namespace App\Extras\Http\Psr;

use App\Extras\Services\Conteneur;
use Psr\Container\ContainerInterface;

/**
 * Adaptateur PSR-11 du conteneur MabDJULU (Conteneur).
 */
final class ConteneurPsr11 implements ContainerInterface
{
    /**
     * @param string $id
     * @return mixed
     */
    public function get(string $id): mixed
    {
        if (!Conteneur::a($id)) {
            throw new ServiceIntrouvableException(sprintf('Service "%s" introuvable.', $id));
        }

        try {
            /** @var class-string $classe */
            $classe = $id;
            return Conteneur::obtenir($classe);
        } catch (\Throwable $e) {
            throw new ServiceException(sprintf('Impossible de résoudre le service "%s".', $id), 0, $e);
        }
    }

    public function has(string $id): bool
    {
        return Conteneur::a($id);
    }
}
