<?php

declare(strict_types=1);

namespace App\Perso\Http\Collectors;

use App\Perso\Http\DebugCollectorInterface;

class RoutesCollector implements DebugCollectorInterface
{
    /** @var list<array{method: string, path: string, controller: string, public: bool}> */
    private array $routes = [];
    private int $count = 0;

    public function id(): string { return 'debug-routes'; }
    public function label(): string { return 'Routes (' . $this->count . ')'; }
    public function priority(): int { return 50; }
    public function shouldDisplay(): bool { return true; }

    public function collect(): void
    {
        try {
            $r = \routeur();
            if (property_exists($r, 'routes') && is_array($r->routes)) {
                foreach ($r->routes as $route) {
                    $this->routes[] = [
                        'method'     => (string) ($route['methode'] ?? 'GET'),
                        'path'       => (string) ($route['chemin'] ?? '/'),
                        'controller' => (string) ($route['classe'] ?? '?') . '::' . (string) ($route['methode'] ?? 'index'),
                        'public'     => (bool) ($route['publique'] ?? false),
                    ];
                }
            }
            if (property_exists($r, 'routesPubliques') && is_array($r->routesPubliques)) {
                foreach ($r->routesPubliques as $route) {
                    $this->routes[] = [
                        'method'     => (string) ($route['methode'] ?? 'GET'),
                        'path'       => (string) ($route['chemin'] ?? '/'),
                        'controller' => (string) ($route['classe'] ?? '?') . '::' . (string) ($route['methode'] ?? 'index'),
                        'public'     => true,
                    ];
                }
            }
        } catch (\Throwable) {}
        $this->count = count($this->routes);
    }

    public function render(): string
    {
        if (empty($this->routes)) {
            return '<div class="mab-debug-content" id="' . $this->id() . '" style="display:none;padding:12px;"><p style="color:#64748b;">Aucune route enregistrée (propriétés non accessibles).</p></div>';
        }

        $methodColors = ['GET' => '#34d399', 'POST' => '#fbbf24', 'PUT' => '#60a5fa', 'DELETE' => '#f87171'];

        $html = '<div class="mab-debug-content" id="' . $this->id() . '" style="display:none;padding:12px;"><div style="max-height:280px;overflow:auto;"><table style="width:100%;border-collapse:collapse;">'
            . '<thead><tr style="border-bottom:2px solid #334155;"><th style="padding:4px 8px;text-align:left;color:#94a3b8;font-size:10px;">Méthode</th><th style="padding:4px 8px;text-align:left;color:#94a3b8;font-size:10px;">Chemin</th><th style="padding:4px 8px;text-align:left;color:#94a3b8;font-size:10px;">Contrôleur</th><th style="padding:4px 8px;text-align:center;color:#94a3b8;font-size:10px;">Publique</th></tr></thead><tbody>';

        foreach ($this->routes as $route) {
            $mc = $methodColors[strtoupper($route['method'])] ?? '#94a3b8';
            $pub = $route['public'] ? '🔓' : '🔒';
            $pubColor = $route['public'] ? '#34d399' : '#f87171';
            $html .= '<tr style="border-bottom:1px solid #1e293b;"><td style="padding:3px 8px;font-size:10px;font-weight:600;color:' . $mc . ';font-family:monospace;width:60px;">' . htmlspecialchars(strtoupper($route['method'])) . '</td><td style="padding:3px 8px;color:#e2e8f0;font-size:11px;font-family:monospace;">' . htmlspecialchars($route['path']) . '</td><td style="padding:3px 8px;color:#93c5fd;font-size:10px;">' . htmlspecialchars($route['controller']) . '</td><td style="padding:3px 8px;text-align:center;color:' . $pubColor . ';font-size:10px;">' . $pub . '</td></tr>';
        }

        $html .= '</tbody></table></div>'
            . '<div style="margin-top:8px;padding:4px 8px;background:#1e293b;border-radius:4px;font-size:10px;color:#64748b;">' . $this->count . ' route(s) enregistrée(s)</div></div>';
        return $html;
    }
}
