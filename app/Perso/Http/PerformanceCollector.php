<?php

declare(strict_types=1);

namespace App\Perso\Http;

/**
 * Collecteur de performance — affiche un graphique ASCII du timing
 * de chaque étape du cycle de vie de la requête.
 *
 * Mesure :
 *   - Total requête
 *   - Middlewares (before + after)
 *   - Contrôleur
 *   - Vues (estimation)
 *   - Temps total SQL
 */
class PerformanceCollector implements DebugCollectorInterface
{
    /** @var array<string, mixed> Données de métrique collectées */
    private array $data = [];

    public function id(): string
    {
        return 'debug-perf';
    }

    public function label(): string
    {
        return 'Performance';
    }

    public function priority(): int
    {
        return 45; // Entre PHP (40) et Routes (50)
    }

    public function shouldDisplay(): bool
    {
        return true; // Toujours visible quand le toolbar est actif
    }

    /**
     * Marque un timestamp nommé.
     * Utilisé par le pipeline pour mesurer les étapes.
     */
    public static function mark(string $name): void
    {
        $GLOBALS['_debug_perf_marks'][$name] = microtime(true);
    }

    public function collect(): void
    {
        $startTime = $_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true);
        $endTime = microtime(true);
        $elapsed = ($endTime - $startTime) * 1000;

        // Récupérer les marks du pipeline
        $marks = $GLOBALS['_debug_perf_marks'] ?? [];

        // Calculer les durées
        $middlewareTime = 0.0;
        $controllerTime = 0.0;
        $sqlTime = 0.0;

        if (isset($marks['middleware_start'], $marks['middleware_end'])) {
            $middlewareTime = ($marks['middleware_end'] - $marks['middleware_start']) * 1000;
        }
        if (isset($marks['controller_start'], $marks['controller_end'])) {
            $controllerTime = ($marks['controller_end'] - $marks['controller_start']) * 1000;
        }

        // SQL total depuis les logs
        $sqlTime = $this->getSqlTime();

        // Le temps non mesuré est estimé (vues, includes, etc.)
        $unaccounted = max(0, $elapsed - $middlewareTime - $controllerTime);

        $this->data = [
            'total_ms'        => round($elapsed, 1),
            'middleware_ms'    => round($middlewareTime, 1),
            'controller_ms'   => round($controllerTime, 1),
            'sql_ms'          => round($sqlTime, 1),
            'sql_count'       => $GLOBALS['nb_requetes_sql'] ?? 0,
            'memory_mb'       => round(memory_get_usage(true) / 1024 / 1024, 1),
            'estimated_view_ms' => round($unaccounted, 1),
            'marks'           => $marks,
        ];
    }

    public function render(): string
    {
        $d = $this->data;
        $total = max($d['total_ms'] ?? 0.1, 0.1);

        // Barres du graphique
        $barWidth = 300; // pixels max
        $sections = [
            ['label' => 'Middleware', 'value' => $d['middleware_ms'] ?? 0, 'color' => '#34d399', 'icon' => '⚙️'],
            ['label' => 'Contrôleur', 'value' => $d['controller_ms'] ?? 0, 'color' => '#60a5fa', 'icon' => '🎮'],
            ['label' => 'SQL total', 'value' => $d['sql_ms'] ?? 0, 'color' => '#fbbf24', 'icon' => '🗄️'],
            ['label' => 'Vues (est.)', 'value' => $d['estimated_view_ms'] ?? 0, 'color' => '#a78bfa', 'icon' => '👁️'],
        ];

        $barsHtml = '';
        foreach ($sections as $s) {
            $pct = $total > 0 ? min(100, ($s['value'] / $total) * 100) : 0;
            $width = max(2, ($pct / 100) * $barWidth);
            $isSlow = $s['value'] > 50;
            $valueColor = $isSlow ? '#f87171' : '#e2e8f0';

            $barsHtml .= '<div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;">'
                . '<span style="min-width:100px;color:#94a3b8;font-size:10px;">' . $s['icon'] . ' ' . $s['label'] . '</span>'
                . '<div style="flex:1;background:#1e293b;border-radius:3px;height:16px;overflow:hidden;position:relative;">'
                . '<div style="width:' . round($width) . 'px;height:100%;background:' . $s['color'] . ';border-radius:3px;transition:width 0.3s;"></div>'
                . '</div>'
                . '<span style="min-width:60px;text-align:right;font-size:11px;font-weight:600;color:' . $valueColor . ';">' . $s['value'] . 'ms</span>'
                . '<span style="min-width:35px;text-align:right;font-size:9px;color:#64748b;">' . round($pct) . '%</span>'
                . '</div>';
        }

        // Détail des marks
        $marksHtml = '';
        $marks = $d['marks'] ?? [];
        if (!empty($marks)) {
            $marksHtml = '<div style="margin-top:12px;padding:8px;background:#1e293b;border-radius:4px;">'
                . '<div style="color:#94a3b8;font-size:10px;text-transform:uppercase;font-weight:600;margin-bottom:6px;">⏱ Marqueurs temporels</div>'
                . '<table style="width:100%;border-collapse:collapse;">';
            foreach ($marks as $name => $ts) {
                $offset = round(($ts - ($_SERVER['REQUEST_TIME_FLOAT'] ?? 0)) * 1000, 1);
                $marksHtml .= '<tr style="border-bottom:1px solid #0d1117;">'
                    . '<td style="padding:2px 8px;color:#93c5fd;font-size:10px;font-family:monospace;">' . htmlspecialchars($name) . '</td>'
                    . '<td style="padding:2px 8px;color:#e2e8f0;font-size:10px;text-align:right;">+' . $offset . 'ms</td>'
                    . '</tr>';
            }
            $marksHtml .= '</table></div>';
        }

        return '<div class="mab-debug-content" id="' . $this->id() . '" style="display:none;padding:12px;">'
            . '<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">'
            // Colonne gauche : graphique
            . '<div>'
            . '<div style="color:#94a3b8;font-size:10px;text-transform:uppercase;font-weight:600;margin-bottom:8px;">📊 Répartition du temps</div>'
            . $barsHtml
            . '<div style="margin-top:8px;padding:6px 8px;background:#1e293b;border-radius:4px;display:flex;justify-content:space-between;">'
            . '<span style="color:#e2e8f0;font-size:11px;font-weight:700;">Total : ' . ($d['total_ms'] ?? 0) . 'ms</span>'
            . '<span style="color:#64748b;font-size:10px;">' . ($d['sql_count'] ?? 0) . ' SQL · ' . ($d['memory_mb'] ?? 0) . 'MB</span>'
            . '</div>'
            . '</div>'
            // Colonne droite : marks
            . '<div>'
            . ($marksHtml ?: '<div style="color:#64748b;font-size:11px;"><i class="fa fa-info-circle"></i> Ajoutez <code>PerformanceCollector::mark(\'nom\')</code> dans votre code pour des marqueurs détaillés.</div>')
            . '</div>'
            . '</div>'
            . '</div>';
    }

    /**
     * Calcule le temps total SQL depuis les logs.
     */
    private function getSqlTime(): float
    {
        try {
            if (!class_exists('\\App\\Perso\\LogsPerso')) {
                return 0.0;
            }
            $logSql = \App\Perso\LogsPerso::getInstance('sql');
            $contenu = $logSql->getContents();
            if ($contenu === null) {
                return 0.0;
            }

            $total = 0.0;
            foreach (explode("\n", $contenu) as $ligne) {
                if (preg_match('/"duree_ms":([0-9.]+)/', $ligne, $m)) {
                    $total += (float) $m[1];
                }
            }

            return $total;
        } catch (\Throwable) {
            return 0.0;
        }
    }
}
