<?php

declare(strict_types=1);

namespace App\Extras\Services;

/**
 * Période de travail (année scolaire, exercice, campagne…).
 *
 * Le framework ne connaît aucune période métier : la valeur vient de
 * APP_PERIODE dans .env, sinon elle est calculée à partir de la date
 * (une année « 2025-2026 » commence en août). Cela remplace les listes
 * d'années codées en dur qui se trouvaient dans le CORE.
 */
final class Periode
{
    /**
     * Libellé de la période courante, par exemple « 2026-2027 ».
     */
    public function courante(): string
    {
        $configuree = $this->env('APP_PERIODE');
        if ($configuree !== '') {
            return $configuree;
        }

        return $this->scolaire((int) date('Y'), (int) date('n'));
    }

    /**
     * Période contenant une date donnée (mois 1-12).
     */
    public function scolaire(int $annee, int $mois, int $premierMois = 8): string
    {
        $debut = $mois >= $premierMois ? $annee : $annee - 1;

        return $debut . '-' . ($debut + 1);
    }

    /**
     * Représentation objet utilisée par la façade periode().
     */
    public function objet(): object
    {
        return (object) ['periode' => $this->courante()];
    }

    /**
     * Position de la période courante par rapport à APP_PERIODE_REFERENCE :
     * -1 (avant), 0 (même période) ou 1 (après). Sans référence : 0.
     */
    public function indice(): int
    {
        $reference = $this->env('APP_PERIODE_REFERENCE');
        if ($reference === '') {
            return 0;
        }

        return $this->debut($this->courante()) <=> $this->debut($reference);
    }

    private function debut(string $periode): int
    {
        return (int) substr(trim($periode), 0, 4);
    }

    private function env(string $cle): string
    {
        return trim((string) (function_exists('env') ? env($cle, '') : ''));
    }
}
