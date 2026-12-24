<?php

declare(strict_types=1);

namespace App\Extras\Auth;

/** Contrat du service d'authentification. */
interface AuthInterface
{
    /**
     * @return array{0: mixed, 1: mixed, 2: object|null}
     */
    public function authentifier(string $identifiant, string $motDePasse): array;

    /** @return array<string, mixed> */
    public function donneesSession(object $utilisateur): array;
}
