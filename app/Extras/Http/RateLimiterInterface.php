<?php

declare(strict_types=1);

namespace App\Extras\Http;

/** Contrat de stockage d'un limiteur de débit. */
interface RateLimiterInterface
{
    /** Incrémente le compteur de l'identifiant pour la fenêtre courante. */
    public function incrementer(string $identifiant): int;

    public function reinitialiser(string $identifiant): void;
}
