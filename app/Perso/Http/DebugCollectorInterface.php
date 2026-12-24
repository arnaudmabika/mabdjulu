<?php

declare(strict_types=1);

namespace App\Perso\Http;

/**
 * Interface pour les collecteurs de données du DebugToolbar.
 *
 * Chaque collecteur peut :
 *   - Collecter des données pendant le cycle de vie de la requête (collect)
 *   - Fournir un identifiant unique pour l'onglet (id)
 *   - Fournir un libellé pour l'onglet (label)
 *   - Rendre le contenu de son onglet HTML (render)
 *   - Être prioritaire dans l'ordre d'affichage (priority)
 *
 * @example
 *   class MonCollecteur implements DebugCollectorInterface { ... }
 *   DebugToolbarCollector::register(new MonCollecteur());
 */
interface DebugCollectorInterface
{
    /**
     * Identifiant unique de l'onglet (utilisé comme data-panel).
     */
    public function id(): string;

    /**
     * Libellé affiché dans l'onglet (ex. "SQL (3)", "Logs (25)").
     */
    public function label(): string;

    /**
     * Priorité d'affichage (plus petit = plus à gauche).
     * Résumé=0, SQL=10, Variables=20, Modèles=30, PHP=40,
     * Performance=45, Routes=50, Config=55, Logs=60, Fichiers=70, JSON=80.
     */
    public function priority(): int;

    /**
     * Collecte les données nécessaires au rendu.
     * Appelé après l'exécution du contrôleur (pendant le buffering).
     */
    public function collect(): void;

    /**
     * Rend le HTML du contenu de l'onglet.
     *
     * @return string HTML du panneau (sans l'en-tête onglet, juste le contenu).
     */
    public function render(): string;

    /**
     * Le collecteur doit-il s'afficher ? (ex. seulement en mode dev).
     */
    public function shouldDisplay(): bool;
}
