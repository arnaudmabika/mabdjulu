<?php

declare(strict_types=1);

namespace App\Extras\Storage;

/** Contrat minimal de stockage de fichiers par clé relative. */
interface StorageInterface
{
    public function ecrire(string $cle, string $contenu): bool;

    public function lire(string $cle): ?string;

    public function existe(string $cle): bool;

    public function supprimer(string $cle): bool;

    public function chemin(string $cle): string;
}
