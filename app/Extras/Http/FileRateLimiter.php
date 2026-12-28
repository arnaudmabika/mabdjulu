<?php

declare(strict_types=1);

namespace App\Extras\Http;

/**
 * Limiteur de débit stocké en fichiers JSON, sous verrou exclusif (flock).
 */
final class FileRateLimiter implements RateLimiterInterface
{
    private string $repertoire;

    public function __construct(
        ?string $repertoire = null,
        private int $fenetreSecondes = 60
    ) {
        $this->repertoire = $repertoire ?? dirname(__FILE__, 4) . '/writable/tmp/throttle/';
    }

    private function cle(string $identifiant): string
    {
        return $this->repertoire . md5($identifiant) . '.cache';
    }

    public function incrementer(string $identifiant): int
    {
        $cle = $this->cle($identifiant);
        if (!is_dir($this->repertoire)) {
            @mkdir($this->repertoire, 0700, true);
        }

        if (is_link($cle)) {
            return 0;
        }

        $poignee = @fopen($cle, 'c+');
        if ($poignee === false) {
            return 0;
        }

        try {
            if (!flock($poignee, LOCK_EX)) {
                return 0;
            }

            $contenu = stream_get_contents($poignee);
            $donnees = is_string($contenu) && $contenu !== '' ? json_decode($contenu, true) : null;

            if (!is_array($donnees) || (time() - (int) ($donnees['debut'] ?? 0)) > $this->fenetreSecondes) {
                $donnees = ['debut' => time(), 'compteur' => 0];
            }

            $donnees['compteur'] = (int) ($donnees['compteur'] ?? 0) + 1;

            ftruncate($poignee, 0);
            rewind($poignee);
            fwrite($poignee, (string) json_encode($donnees));
            fflush($poignee);
            flock($poignee, LOCK_UN);

            return (int) $donnees['compteur'];
        } finally {
            fclose($poignee);
        }
    }

    public function reinitialiser(string $identifiant): void
    {
        $cle = $this->cle($identifiant);
        if (is_file($cle)) {
            unlink($cle);
        }
    }
}
