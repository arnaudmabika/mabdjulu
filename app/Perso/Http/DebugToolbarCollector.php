<?php

declare(strict_types=1);

namespace App\Perso\Http;

/**
 * Registre des collecteurs du DebugToolbar.
 *
 * Gère l'enregistrement, la collecte et le rendu de tous les collecteurs.
 * Les collecteurs sont triés par priorité (plus petit = plus à gauche).
 *
 * @example
 *   DebugToolbarCollector::register(new PerformanceCollector());
 *   DebugToolbarCollector::register(new ConfigCollector());
 *   $collectors = DebugToolbarCollector::all();
 */
class DebugToolbarCollector
{
    /** @var list<DebugCollectorInterface> Collecteurs enregistrés (ordre d'insertion) */
    private static array $collectors = [];

    /**
     * Enregistre un collecteur.
     *
     * @param DebugCollectorInterface $collector Instance du collecteur.
     * @return self Fluent.
     */
    public static function register(DebugCollectorInterface $collector): self
    {
        self::$collectors[] = $collector;
        return new self();
    }

    /**
     * Retourne tous les collecteurs visibles, triés par priorité.
     *
     * @return list<DebugCollectorInterface>
     */
    public static function visible(): array
    {
        $visible = array_filter(
            self::$collectors,
            fn(DebugCollectorInterface $c) => $c->shouldDisplay()
        );

        usort($visible, fn($a, $b) => $a->priority() <=> $b->priority());

        return $visible;
    }

    /**
     * Retourne tous les collecteurs (visibles + masqués).
     *
     * @return list<DebugCollectorInterface>
     */
    public static function all(): array
    {
        return self::$collectors;
    }

    /**
     * Collecte les données de tous les collecteurs visibles.
     */
    public static function collectAll(): void
    {
        foreach (self::visible() as $collector) {
            $collector->collect();
        }
    }

    /**
     * Rend le HTML de tous les onglets des collecteurs visibles.
     * Chaque collecteur génère une div.mab-debug-content.
     */
    public static function renderAll(): string
    {
        $html = '';

        foreach (self::visible() as $collector) {
            $content = $collector->render();
            if ($content !== '') {
                $html .= $content . "\n";
            }
        }

        return $html;
    }

    /**
     * Génère les boutons d'onglets pour tous les collecteurs visibles.
     */
    public static function renderTabs(): string
    {
        $html = '';
        $first = true;

        foreach (self::visible() as $collector) {
            $activeClass = $first ? 'active' : '';
            $color = $first ? '#93c5fd' : '#94a3b8';
            $border = $first ? '2px solid #e67e22' : '2px solid transparent';
            $weight = $first ? 'font-weight:600;' : '';

            $html .= '<button class="mab-debug-tab ' . $activeClass . '" '
                . 'data-panel="' . htmlspecialchars($collector->id()) . '" '
                . 'style="padding:8px 12px;background:transparent;color:' . $color . ';border:none;cursor:pointer;font-size:11px;white-space:nowrap;' . $weight . 'border-bottom:' . $border . ';">'
                . htmlspecialchars($collector->label())
                . '</button>';

            $first = false;
        }

        return $html;
    }

    /**
     * Réinitialise le registre (utile pour les tests).
     */
    public static function reset(): void
    {
        self::$collectors = [];
    }
}
