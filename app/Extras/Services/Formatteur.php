<?php

declare(strict_types=1);

namespace App\Extras\Services;

use Throwable;

/**
 * Formatage des nombres, montants et dates (étage « services »).
 *
 * Les fonctions globales formatMil(), montant(), dateDuJour()… restent des
 * façades d'une ligne pour ne pas casser les appels existants ; toute la
 * logique et les tests se trouvent ici.
 */
final class Formatteur
{
    /**
     * Formate un nombre avec un espace comme séparateur de milliers et une
     * virgule comme séparateur décimal (format français).
     */
    public function formatMil(mixed $valeur = 0, int $decimale = 0): string
    {
        try {
            return number_format((float) $valeur, $decimale, ',', ' ');
        } catch (Throwable $e) {
            \App\Perso\ErreursPerso::catchError($e, true);
            return '';
        }
    }

    /**
     * Montant sans devise.
     */
    public function montant(mixed $valeur, int $decimales = 0): string
    {
        return $this->formatMil($valeur ?? 0, $decimales);
    }

    /**
     * Devise d'affichage : préférence de session, puis APP_DEVISE (.env),
     * puis « EUR » par défaut.
     */
    public function deviseActive(): string
    {
        $devise = trim((string) (getSess('devise_user') ?? ''));
        if ($devise !== '') {
            return $devise;
        }

        $config = trim((string) (function_exists('env') ? env('APP_DEVISE', '') : ''));

        return $config !== '' ? $config : 'EUR';
    }

    /**
     * Montant suivi de la devise active (ex. « 1 250 000 EUR »).
     */
    public function montantDevise(mixed $valeur, int $decimales = 0): string
    {
        return $this->montant($valeur, $decimales) . ' ' . $this->deviseActive();
    }

    /**
     * Montant avec ou sans symbole de devise (compatibilité argent()).
     */
    public function argent(mixed $valeur = 0, bool $symboleDevise = true): string
    {
        return $symboleDevise
            ? $this->montantDevise($valeur)
            : $this->montant($valeur);
    }

    /**
     * Nom du mois courant dans la langue de session (ex. « décembre »).
     */
    public function moisCourant(): string
    {
        static $moisFr = [
            1 => 'janvier', 2 => 'février', 3 => 'mars', 4 => 'avril',
            5 => 'mai', 6 => 'juin', 7 => 'juillet', 8 => 'août',
            9 => 'septembre', 10 => 'octobre', 11 => 'novembre', 12 => 'décembre',
        ];
        static $moisEn = [
            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
        ];

        $langue = \App\Perso\Language::langueCourante();
        $mois = in_array($langue, ['en', 'us'], true) ? $moisEn : $moisFr;

        return $mois[(int) date('n')] ?? '';
    }

    /**
     * Convertit un nombre en toutes lettres (français).
     */
    public function nombreEnLettres(float|int|string $montant): string
    {
        $unites = [
            0 => 'zéro', 1 => 'un', 2 => 'deux', 3 => 'trois', 4 => 'quatre',
            5 => 'cinq', 6 => 'six', 7 => 'sept', 8 => 'huit', 9 => 'neuf',
            10 => 'dix', 11 => 'onze', 12 => 'douze', 13 => 'treize', 14 => 'quatorze',
            15 => 'quinze', 16 => 'seize', 17 => 'dix-sept', 18 => 'dix-huit', 19 => 'dix-neuf',
        ];
        $dizaines = [2 => 'vingt', 3 => 'trente', 4 => 'quarante', 5 => 'cinquante', 6 => 'soixante', 8 => 'quatre-vingt'];

        $moinsDeCent = function (int $n) use ($unites, $dizaines): string {
            if ($n < 20) {
                return $unites[$n];
            }
            if ($n < 100) {
                $d = intdiv($n, 10);
                $r = $n % 10;
                if ($d === 7 || $d === 9) {
                    $base = $dizaines[$d - 1];
                    $complement = 10 + $r;
                    if ($d === 7) {
                        return $complement === 11 ? $base . ' et onze' : $base . '-' . $unites[$complement];
                    }
                    return $base . '-' . $unites[$complement];
                }
                $mot = $dizaines[$d];
                if ($r === 1 && $d !== 8) {
                    return $mot . ' et un';
                }
                if ($r === 0) {
                    return $d === 8 ? $mot . 's' : $mot;
                }
                return $mot . '-' . $unites[$r];
            }
            return '';
        };

        $tranche = function (int $n) use ($moinsDeCent, $unites): string {
            $mots = [];
            $centaines = intdiv($n, 100);
            $reste = $n % 100;
            if ($centaines > 0) {
                $mots[] = $centaines === 1 ? 'cent' : $unites[$centaines] . ' cent' . ($reste === 0 ? 's' : '');
            }
            if ($reste > 0) {
                $mots[] = $moinsDeCent($reste);
            }
            return implode(' ', $mots);
        };

        $entier = (int) round((float) $montant);
        if ($entier === 0) {
            return 'zéro';
        }

        $texte = '';

        $milliards = intdiv($entier, 1000000000);
        $reste = $entier % 1000000000;
        $millions = intdiv($reste, 1000000);
        $reste = $reste % 1000000;
        $milliers = intdiv($reste, 1000);
        $reste = $reste % 1000;

        if ($milliards > 0) {
            $texte .= $tranche($milliards) . ($milliards > 1 ? ' milliards' : ' milliard') . ' ';
        }
        if ($millions > 0) {
            $texte .= $tranche($millions) . ($millions > 1 ? ' millions' : ' million') . ' ';
        }
        if ($milliers > 0) {
            $texte .= ($milliers === 1 ? 'mille' : $tranche($milliers) . ' mille') . ' ';
        }
        if ($reste > 0 || $texte === '') {
            $texte .= $tranche($reste) . ' ';
        }

        return trim($texte);
    }

    /**
     * Date courante en toutes lettres, dans la langue de session
     * (ex. « Lundi, le 25 août 2026 » ou « Monday, August 25, 2026 »).
     */
    public function dateDuJour(): string
    {
        static $joursEn = [
            'Monday' => 'Lundi', 'Tuesday' => 'Mardi', 'Wednesday' => 'Mercredi',
            'Thursday' => 'Jeudi', 'Friday' => 'Vendredi', 'Saturday' => 'Samedi', 'Sunday' => 'Dimanche',
        ];
        static $moisFr = [
            '01' => 'janvier', '02' => 'février', '03' => 'mars', '04' => 'avril',
            '05' => 'mai', '06' => 'juin', '07' => 'juillet', '08' => 'août',
            '09' => 'septembre', '10' => 'octobre', '11' => 'novembre', '12' => 'décembre',
        ];
        static $joursUs = [
            'Monday' => 'Monday', 'Tuesday' => 'Tuesday', 'Wednesday' => 'Wednesday',
            'Thursday' => 'Thursday', 'Friday' => 'Friday', 'Saturday' => 'Saturday', 'Sunday' => 'Sunday',
        ];
        static $moisEn = [
            '01' => 'January', '02' => 'February', '03' => 'March', '04' => 'April',
            '05' => 'May', '06' => 'June', '07' => 'July', '08' => 'August',
            '09' => 'September', '10' => 'October', '11' => 'November', '12' => 'December',
        ];

        $langue = \App\Perso\Language::langueCourante();

        if (in_array($langue, ['en', 'us'], true)) {
            $jour = $joursUs[date('l')] ?? 'Monday';
            $mois = $moisEn[date('m')] ?? 'January';
            return $jour . ', ' . $mois . ' ' . date('d') . ', ' . date('Y');
        }

        $jour = $joursEn[date('l')] ?? 'Lundi';
        $mois = $moisFr[date('m')] ?? 'janvier';

        return $jour . ', le ' . date('d') . ' ' . $mois . ' ' . date('Y');
    }
}
