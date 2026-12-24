<?php

declare(strict_types=1);

namespace App\Perso\Http;

/**
 * Exporteur JSON du DebugToolbar — fournit les données de débogage
 * via une route /debug/json pour les outils externes.
 *
 * Cette route est interceptée par le DebugToolbarMiddleware AVANT
 * le pipeline de middlewares, et renvoie directement du JSON.
 *
 * Données exportées :
 *   - Timing global + par étape
 *   - Requêtes SQL avec durée
 *   - Variables superglobales
 *   - Session utilisateur
 *   - Informations serveur
 */
class JsonExporterCollector implements DebugCollectorInterface
{
    public function id(): string
    {
        return 'debug-json';
    }

    public function label(): string
    {
        return 'JSON';
    }

    public function priority(): int
    {
        return 80; // Dernier onglet
    }

    public function shouldDisplay(): bool
    {
        return false; // N'affiche pas d'onglet — c'est une route séparée
    }

    public function collect(): void
    {
        // Pas de collecte spéciale — exporte les données existantes
    }

    public function render(): string
    {
        return ''; // Pas d'onglet
    }

    /**
     * Génère le tableau JSON complet des données de débogage.
     *
     * @return array<string, mixed>
     */
    public static function export(): array
    {
        $startTime = $_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true);
        $elapsed = round((microtime(true) - $startTime) * 1000, 1);

        // SQL depuis les logs
        $sqlQueries = [];
        $sqlTime = 0.0;
        try {
            if (class_exists('\\App\\Perso\\LogsPerso')) {
                $logSql = \App\Perso\LogsPerso::getInstance('sql');
                $contenu = $logSql->getContents();
                if ($contenu !== null) {
                    foreach (explode("\n", trim($contenu)) as $ligne) {
                        $ligne = trim($ligne);
                        if ($ligne === '') continue;
                        if (preg_match('/\] \w+\.(?:INFO|DEBUG): (.+?) \{(.*)\}/', $ligne, $m)) {
                            $meta = json_decode('{' . $m[2] . '}', true);
                            if (!is_array($meta)) { $meta = []; }
                            $sqlQueries[] = [
                                'query'    => $m[1],
                                'duration' => $meta['duree_ms'] ?? 0,
                                'rows'     => $meta['lignes'] ?? null,
                                'params'   => $meta['params'] ?? [],
                            ];
                            $sqlTime += (float) ($meta['duree_ms'] ?? 0);
                        }
                    }
                }
            }
        } catch (\Throwable) {}

        // Session (sans secrets)
        $session = [];
        foreach ($_SESSION ?? [] as $k => $v) {
            if (str_contains($k, 'csrf') || str_contains($k, 'password')) {
                $session[$k] = '***';
            } else {
                $session[$k] = $v;
            }
        }

        // Fichiers chargés
        $files = [];
        foreach (get_included_files() as $f) {
            if (str_contains($f, '/Perso/')) {
                $files[] = ['path' => $f, 'type' => 'framework'];
            } elseif (str_contains($f, '/app/')) {
                $files[] = ['path' => $f, 'type' => 'app'];
            } elseif (str_contains($f, '/vendor/')) {
                $files[] = ['path' => $f, 'type' => 'vendor'];
            } else {
                $files[] = ['path' => $f, 'type' => 'other'];
            }
        }

        // Route
        $routeClass = 'unknown';
        $routeMethod = 'unknown';
        try {
            $r = \routeur();
            $routeClass = $r->classe();
            $routeMethod = $r->methode();
        } catch (\Throwable) {}

        return [
            'meta' => [
                'timestamp'  => date('c'),
                'php_version' => PHP_VERSION,
                'elapsed_ms' => $elapsed,
                'memory_mb'  => round(memory_get_usage(true) / 1024 / 1024, 1),
                'memory_peak_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 1),
            ],
            'request' => [
                'method'   => $_SERVER['REQUEST_METHOD'] ?? 'GET',
                'uri'      => $_SERVER['REQUEST_URI'] ?? '/',
                'ip'       => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'is_htmx'  => !empty($_SERVER['HTTP_HX_REQUEST']),
            ],
            'route' => [
                'class'  => $routeClass,
                'method' => $routeMethod,
            ],
            'user' => [
                'id'    => \getSess('id_user') ?? 0,
                'name'  => \getSess('name_user') ?? '',
                'email' => \getSess('email_user') ?? '',
                'role'  => \role(),
            ],
            'session'   => $session,
            'sql' => [
                'count'     => $GLOBALS['nb_requetes_sql'] ?? 0,
                'total_ms'  => round($sqlTime, 2),
                'queries'   => $sqlQueries,
            ],
            'files' => $files,
            'models' => \App\Models\BaseModels::$queriesParModele,
            'server' => [
                'software'      => $_SERVER['SERVER_SOFTWARE'] ?? '',
                'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? '',
                'extensions'    => count(get_loaded_extensions()),
            ],
        ];
    }
}
