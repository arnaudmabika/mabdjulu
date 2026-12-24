<?php

declare(strict_types=1);

namespace App\Perso;

use Stringable;

/**
 * Contrat de journalisation interne de MabDJULU.
 *
 * Reproduit la forme de PSR-3 (8 niveaux + log()) sans dépendance externe :
 * le framework est autonome, aucune bibliothèque tierce n'est nécessaire à
 * l'exécution. Les signatures restent identiques à PSR-3, donc un logger
 * compatible peut être injecté dans setLogger() sans adaptation.
 */
interface LoggerInterface
{
    /**
     * Système inutilisable.
     *
     * @param array<string, mixed> $context
     */
    public function emergency(string|Stringable $message, array $context = []): void;

    /**
     * Action immédiate requise.
     *
     * @param array<string, mixed> $context
     */
    public function alert(string|Stringable $message, array $context = []): void;

    /**
     * Condition critique.
     *
     * @param array<string, mixed> $context
     */
    public function critical(string|Stringable $message, array $context = []): void;

    /**
     * Erreur à surveiller.
     *
     * @param array<string, mixed> $context
     */
    public function error(string|Stringable $message, array $context = []): void;

    /**
     * Situation exceptionnelle non erronée.
     *
     * @param array<string, mixed> $context
     */
    public function warning(string|Stringable $message, array $context = []): void;

    /**
     * Événement normal mais significatif.
     *
     * @param array<string, mixed> $context
     */
    public function notice(string|Stringable $message, array $context = []): void;

    /**
     * Événement intéressant.
     *
     * @param array<string, mixed> $context
     */
    public function info(string|Stringable $message, array $context = []): void;

    /**
     * Information de débogage détaillée.
     *
     * @param array<string, mixed> $context
     */
    public function debug(string|Stringable $message, array $context = []): void;

    /**
     * Journalise avec un niveau arbitraire.
     *
     * @param mixed                $level   Niveau (constantes de la classe ou chaîne).
     * @param array<string, mixed> $context Contexte structuré.
     */
    public function log(mixed $level, string|Stringable $message, array $context = []): void;
}
