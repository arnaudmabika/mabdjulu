<?php

declare(strict_types=1);

namespace App\Extras\Storage;

use InvalidArgumentException;

/**
 * Stockage local sur disque dans un dossier racine.
 *
 * Les clés sont relatives et ne peuvent pas sortir du dossier racine
 * (protection contre les traversées de chemin).
 */
final class LocalStorage implements StorageInterface
{
    private string $racine;

    public function __construct(?string $racine = null)
    {
        $this->racine = $racine ?? dirname(__FILE__, 4) . '/writable/storage/';
    }

    private function resoudre(string $cle): string
    {
        $cle = str_replace('\\', '/', trim($cle));
        if ($cle === '' || str_starts_with($cle, '/') || str_contains($cle, "\0")) {
            throw new InvalidArgumentException('Clé de stockage invalide.');
        }

        $segments = explode('/', $cle);
        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new InvalidArgumentException('Clé de stockage invalide.');
            }
        }

        return rtrim($this->racine, '/\\') . '/' . implode('/', $segments);
    }

    public function chemin(string $cle): string
    {
        return $this->resoudre($cle);
    }

    public function ecrire(string $cle, string $contenu): bool
    {
        $chemin = $this->resoudre($cle);
        $dossier = dirname($chemin);
        if (!is_dir($dossier) && !@mkdir($dossier, 0755, true) && !is_dir($dossier)) {
            return false;
        }
        return @file_put_contents($chemin, $contenu) !== false;
    }

    public function lire(string $cle): ?string
    {
        $chemin = $this->resoudre($cle);
        if (!is_file($chemin)) {
            return null;
        }
        $contenu = @file_get_contents($chemin);
        return $contenu === false ? null : $contenu;
    }

    public function existe(string $cle): bool
    {
        return is_file($this->resoudre($cle));
    }

    public function supprimer(string $cle): bool
    {
        $chemin = $this->resoudre($cle);
        return is_file($chemin) && @unlink($chemin);
    }
}
