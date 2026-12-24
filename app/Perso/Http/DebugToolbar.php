<?php

declare(strict_types=1);

namespace App\Perso\Http;

use App\Perso\Http\Collectors\SummaryCollector;
use App\Perso\Http\Collectors\SqlCollector;
use App\Perso\Http\Collectors\VariablesCollector;
use App\Perso\Http\Collectors\ModelsCollector;
use App\Perso\Http\Collectors\PhpCollector;
use App\Perso\Http\Collectors\RoutesCollector;
use App\Perso\Http\Collectors\LogsCollector;
use App\Perso\Http\Collectors\FilesCollector;

/**
 * Barre de déboggage style CodeIgniter 4 — composant du framework MabDJULU.
 *
 * Architecture extensible via des collecteurs (DebugCollectorInterface).
 * Les onglets built-in sont enregistrés automatiquement, et des collecteurs
 * supplémentaires (Performance, Config, JSON) sont ajoutés par défaut.
 *
 * Usage :
 *   $toolbar = DebugToolbar::collect();
 *   echo $toolbar->render();   // injecte le HTML en bas de page
 */
class DebugToolbar
{
    private float $startTime;
    private bool $devMode = false;
    private string $role = '';

    /** @var array<string, mixed> Métriques collectées */
    private array $metrics = [];

    /** @var bool Les collecteurs ont-ils été initialisés ? */
    private static bool $collectorsInit = false;

    private function __construct()
    {
        $this->startTime = $_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true);
    }

    /**
     * Collecte les métriques de la requête courante.
     */
    public static function collect(): self
    {
        $toolbar = new self();
        $toolbar->detectDevMode();
        $toolbar->initCollectors();
        $toolbar->collectMetrics();
        return $toolbar;
    }

    public function isDevMode(): bool
    {
        return $this->devMode;
    }

    /**
     * Rend le HTML du toolbar (barre + panneau dépliable).
     */
    public function render(): string
    {
        if (!$this->shouldDisplay()) {
            return '';
        }

        $m = $this->metrics;

        // Raccourcis
        $elapsed = $m['elapsed_ms'];
        $queries = $m['sql_count'];
        $memUsed = $m['memory_mb'];
        $memPeak = $m['memory_peak_mb'];
        $route = $m['route_class'] . '::' . $m['route_method'];
        $method = $m['http_method'];
        $uri = $m['uri'];
        $isHtmx = $m['is_htmx'];

        // Collecter les données de tous les collecteurs
        DebugToolbarCollector::collectAll();

        // Rendre les onglets et le contenu
        $tabsHtml = DebugToolbarCollector::renderTabs();
        $panelsHtml = DebugToolbarCollector::renderAll();

        ob_start();
        include dirname(__DIR__, 2) . '/Perso/Http/views/debug_toolbar.php';
        return (string) ob_get_clean();
    }

    // ── Détection du mode ──────────────────────────────────────────

    private function detectDevMode(): void
    {
        $this->role = \role();
        if ($this->role !== 'programmeur') {
            $this->devMode = false;
            return;
        }
        $this->devMode = (bool) (\getSess('dev_mode') ?? false);
    }

    public static function toggleDevMode(): void
    {
        // Défense en profondeur : même si la route est appelée directement,
        // un non-programmeur ne peut pas modifier le mode de la session.
        if (!function_exists('role') || \role() !== 'programmeur') {
            return;
        }

        $current = (bool) (\getSess('dev_mode') ?? false);
        \setSess('dev_mode', !$current);
    }

    /**
     * Réinitialise l'état statique entre deux requêtes (mode worker).
     */
    public static function reinitialiser(): void
    {
        self::$collectorsInit = false;
        DebugToolbarCollector::reset();
    }

    // ── Initialisation des collecteurs ─────────────────────────────

    private function initCollectors(): void
    {
        if (self::$collectorsInit) {
            return;
        }

        DebugToolbarCollector::reset();

        // Built-in collectors (définis dans des classes dédiées)
        DebugToolbarCollector::register(new SummaryCollector());
        DebugToolbarCollector::register(new SqlCollector());
        DebugToolbarCollector::register(new VariablesCollector());
        DebugToolbarCollector::register(new ModelsCollector());
        DebugToolbarCollector::register(new PhpCollector());
        DebugToolbarCollector::register(new RoutesCollector());
        DebugToolbarCollector::register(new PerformanceCollector());
        DebugToolbarCollector::register(new ConfigCollector());
        DebugToolbarCollector::register(new LogsCollector());
        DebugToolbarCollector::register(new FilesCollector());

        // Les collecteurs externes (JSON) ne sont pas affichés comme onglets
        // mais la route /debug/json est gérée par DebugToolbarMiddleware

        self::$collectorsInit = true;
    }

    // ── Collecte ───────────────────────────────────────────────────

    private function collectMetrics(): void
    {
        $elapsed = round((microtime(true) - $this->startTime) * 1000, 1);
        $memUsed = round(memory_get_usage(true) / 1024 / 1024, 1);
        $memPeak = round(memory_get_peak_usage(true) / 1024 / 1024, 1);

        $this->metrics = [
            'elapsed_ms'       => $elapsed,
            'start_time'       => $this->startTime,
            'memory_mb'        => $memUsed,
            'memory_peak_mb'   => $memPeak,
            'memory_limit'     => ini_get('memory_limit'),
            'http_method'      => $_SERVER['REQUEST_METHOD'] ?? 'GET',
            'uri'              => $_SERVER['REQUEST_URI'] ?? '/',
            'ip'               => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            'is_htmx'          => !empty($_SERVER['HTTP_HX_REQUEST']),
            'is_ajax'          => !empty($_SERVER['HTTP_X_REQUESTED_WITH']),
            'route_class'      => $this->getRouteInfo('class'),
            'route_method'     => $this->getRouteInfo('method'),
            'route_params'     => $this->getRouteInfo('params'),
            'script'           => $_SERVER['SCRIPT_FILENAME'] ?? '',
            'sql_count'        => $GLOBALS['nb_requetes_sql'] ?? 0,
            'models'           => \App\Models\BaseModels::$queriesParModele,
            'user_id'          => \getSess('id_user') ?? 0,
            'user_name'        => \getSess('name_user') ?? '',
            'role'             => $this->role,
            'session_id'       => substr((string) session_id(), 0, 16),
            'php_version'      => PHP_VERSION,
            'extensions_count' => count(get_loaded_extensions()),
        ];
    }

    private function getRouteInfo(string $key): mixed
    {
        $r = \routeur();
        return match ($key) {
            'class'  => $r->classe(),
            'method' => $r->methode(),
            'params' => array_filter(
                array_map(fn($i) => $r->param($i), range(1, 5)),
                fn($p) => $p !== null
            ),
            default => null,
        };
    }

    private function shouldDisplay(): bool
    {
        return $this->devMode && $this->role === 'programmeur';
    }
}
