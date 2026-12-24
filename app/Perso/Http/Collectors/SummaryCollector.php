<?php

declare(strict_types=1);

namespace App\Perso\Http\Collectors;

use App\Perso\Http\DebugCollectorInterface;

class SummaryCollector implements DebugCollectorInterface
{
    /** @var array{elapsed: float|int, memUsed: float|int, memPeak: float|int, queries: int} */
    private array $data = ['elapsed' => 0, 'memUsed' => 0, 'memPeak' => 0, 'queries' => 0];

    public function id(): string { return 'debug-overview'; }
    public function label(): string { return 'Résumé'; }
    public function priority(): int { return 0; }
    public function shouldDisplay(): bool { return true; }

    public function collect(): void
    {
        $elapsed = round((microtime(true) - ($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true))) * 1000, 1);
        $memUsed = round(memory_get_usage(true) / 1024 / 1024, 1);
        $memPeak = round(memory_get_peak_usage(true) / 1024 / 1024, 1);
        $queries = (int) ($GLOBALS['nb_requetes_sql'] ?? 0);

        $this->data = compact('elapsed', 'memUsed', 'memPeak', 'queries');
    }

    public function render(): string
    {
        $d = $this->data;
        $elapsed = $d['elapsed'];
        $memUsed = $d['memUsed'];
        $memPeak = $d['memPeak'];
        $queries = $d['queries'];

        $routeClass = 'unknown';
        $routeMethod = 'unknown';
        $routeParams = [];
        try { $r = \routeur(); $routeClass = $r->classe(); $routeMethod = $r->methode(); } catch (\Throwable) {}

        $userName = \getSess('name_user') ?? '';
        $userId = \getSess('id_user') ?? 0;
        $role = \role();
        $sessionId = substr((string) session_id(), 0, 16);
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $extCount = count(get_loaded_extensions());
        $startTime = date('H:i:s', (int) ($_SERVER['REQUEST_TIME_FLOAT'] ?? 0));
        $memLimit = ini_get('memory_limit');

        $fileCount = count(get_included_files());
        $logCount = count(glob((defined('WRITABLE_PATH') ? WRITABLE_PATH . 'logs/' : '') . '*.log') ?: []);

        return <<<HTML
<div class="mab-debug-content" id="{$this->id()}">
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;padding:12px;">
    <div style="background:#1e293b;border-radius:6px;padding:10px;border:1px solid #334155;">
      <div style="color:#94a3b8;font-size:10px;text-transform:uppercase;margin-bottom:4px;">⏱ Temps</div>
      <div style="font-size:18px;font-weight:700;color:{$this->colorTime($elapsed)};">{$elapsed}ms</div>
      <div style="color:#64748b;font-size:10px;">Début: {$startTime}</div>
    </div>
    <div style="background:#1e293b;border-radius:6px;padding:10px;border:1px solid #334155;">
      <div style="color:#94a3b8;font-size:10px;text-transform:uppercase;margin-bottom:4px;">🗄️ SQL</div>
      <div style="font-size:18px;font-weight:700;color:#93c5fd;">{$queries} requête(s)</div>
      <div style="color:#64748b;font-size:10px;">{$this->avgSql($elapsed, $queries)}</div>
    </div>
    <div style="background:#1e293b;border-radius:6px;padding:10px;border:1px solid #334155;">
      <div style="color:#94a3b8;font-size:10px;text-transform:uppercase;margin-bottom:4px;">💾 Mémoire</div>
      <div style="font-size:18px;font-weight:700;color:#a5b4fc;">{$memUsed} MB</div>
      <div style="color:#64748b;font-size:10px;">Peak: {$memPeak} MB / {$memLimit}</div>
    </div>
    <div style="background:#1e293b;border-radius:6px;padding:10px;border:1px solid #334155;">
      <div style="color:#94a3b8;font-size:10px;text-transform:uppercase;margin-bottom:4px;">👤 Session</div>
      <div style="font-size:14px;font-weight:600;color:#e2e8f0;">{$userName}</div>
      <div style="color:#64748b;font-size:10px;">{$role} · #{$userId} · {$sessionId}…</div>
    </div>
    <div style="background:#1e293b;border-radius:6px;padding:10px;border:1px solid #334155;">
      <div style="color:#94a3b8;font-size:10px;text-transform:uppercase;margin-bottom:4px;">📁 Fichiers</div>
      <div style="font-size:18px;font-weight:700;color:#fbbf24;">{$fileCount}</div>
    </div>
    <div style="background:#1e293b;border-radius:6px;padding:10px;border:1px solid #334155;">
      <div style="color:#94a3b8;font-size:10px;text-transform:uppercase;margin-bottom:4px;">📋 Logs</div>
      <div style="font-size:18px;font-weight:700;color:#f87171;">{$logCount}</div>
    </div>
  </div>
  <div style="padding:0 12px 12px;">
    <table style="width:100%;border-collapse:collapse;">
      <tr style="border-bottom:1px solid #1e293b;"><td style="padding:4px 8px;color:#64748b;width:120px;">Route</td><td style="padding:4px 8px;color:#e2e8f0;"><strong>{$routeClass}</strong> → <strong>{$routeMethod}</strong></td></tr>
      <tr style="border-bottom:1px solid #1e293b;"><td style="padding:4px 8px;color:#64748b;">URL</td><td style="padding:4px 8px;color:#e2e8f0;word-break:break-all;">{$uri}</td></tr>
      <tr style="border-bottom:1px solid #1e293b;"><td style="padding:4px 8px;color:#64748b;">IP</td><td style="padding:4px 8px;color:#e2e8f0;">{$ip}</td></tr>
      <tr><td style="padding:4px 8px;color:#64748b;">Extensions</td><td style="padding:4px 8px;color:#e2e8f0;">{$extCount} chargées</td></tr>
    </table>
  </div>
</div>
HTML;
    }

    private function colorTime(float $ms): string
    {
        return $ms > 100 ? '#f87171' : ($ms > 50 ? '#fbbf24' : '#34d399');
    }

    private function avgSql(float $elapsed, int $queries): string
    {
        if ($queries <= 0) return '—';
        return round($elapsed / max($queries, 1), 1) . 'ms/réq.';
    }
}
