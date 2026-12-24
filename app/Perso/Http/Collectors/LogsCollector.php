<?php

declare(strict_types=1);

namespace App\Perso\Http\Collectors;

use App\Perso\Http\DebugCollectorInterface;

class LogsCollector implements DebugCollectorInterface
{
    /** @var array<string, list<array{file: string, channel: string, date: string, lines: int, size: string, content: string}>> */
    private array $logsByChannel = [];
    private int $totalCount = 0;

    public function id(): string { return 'debug-logs'; }
    public function label(): string { return 'Logs (' . $this->totalCount . ')'; }
    public function priority(): int { return 60; }
    public function shouldDisplay(): bool { return true; }

    public function collect(): void
    {
        $logDir = defined('WRITABLE_PATH') ? WRITABLE_PATH . 'logs/' : '';
        if ($logDir === '' || !is_dir($logDir)) return;

        $fichiers = glob($logDir . '*.log');
        if ($fichiers === false || empty($fichiers)) return;

        usort($fichiers, fn($a, $b) => filemtime($b) - filemtime($a));

        $entries = [];
        foreach ($fichiers as $f) {
            $contenu = trim(@file_get_contents($f) ?: '');
            if ($contenu === '') continue;
            $channel = pathinfo(basename($f), PATHINFO_FILENAME);
            $mtime = @filemtime($f);
            if ($mtime === false) { $mtime = time(); }
            $taille = @filesize($f);
            if ($taille === false) { $taille = 0; }
            $entries[] = [
                'file'    => basename($f),
                'channel' => $channel,
                'date'    => date('Y-m-d', $mtime),
                'lines'   => count(explode("\n", $contenu)),
                'size'    => $this->humanSize($taille),
                'content' => $contenu,
            ];
        }

        foreach ($entries as $e) {
            $this->logsByChannel[$e['channel']][] = $e;
        }
        $this->totalCount = count($entries);
        uksort($this->logsByChannel, fn($a, $b) => strcmp($this->logsByChannel[$b][0]['date'], $this->logsByChannel[$a][0]['date']));
    }

    public function render(): string
    {
        if (empty($this->logsByChannel)) {
            return '<div class="mab-debug-content" id="' . $this->id() . '" style="display:none;padding:12px;"><p style="color:#64748b;">Aucun log.</p></div>';
        }

        $badgeColors = ['EMERGENCY' => '#dc2626', 'ALERT' => '#dc2626', 'CRITICAL' => '#dc2626', 'ERROR' => '#f87171', 'WARNING' => '#fbbf24', 'NOTICE' => '#60a5fa', 'INFO' => '#34d399', 'DEBUG' => '#94a3b8'];

        $html = '<div class="mab-debug-content" id="' . $this->id() . '" style="display:none;padding:12px;"><div style="max-height:300px;overflow:auto;">';

        foreach ($this->logsByChannel as $canal => $entries) {
            // Stats par niveau
            $stats = [];
            foreach ($entries as $e) {
                foreach (explode("\n", $e['content']) as $line) {
                    if (preg_match('/\.(EMERGENCY|ALERT|CRITICAL|ERROR|WARNING|NOTICE|INFO|DEBUG):/', $line, $lm)) {
                        $stats[strtoupper($lm[1])] = ($stats[strtoupper($lm[1])] ?? 0) + 1;
                    }
                }
            }

            $html .= '<div style="margin-bottom:12px;"><div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;padding:4px 8px;background:#1e293b;border-radius:4px;border-left:3px solid #e67e22;">'
                . '<span style="font-weight:700;color:#e2e8f0;font-size:12px;">📂 ' . htmlspecialchars(ucfirst($canal)) . '</span>'
                . '<span style="background:#334155;color:#94a3b8;padding:1px 6px;border-radius:8px;font-size:9px;">' . count($entries) . ' fichier(s)</span>';

            foreach ($stats as $niveau => $cnt) {
                $c = $badgeColors[$niveau] ?? '#64748b';
                $html .= '<span style="background:' . $c . '20;color:' . $c . ';padding:1px 5px;border-radius:4px;font-size:8px;font-weight:600;">' . $niveau . ': ' . $cnt . '</span>';
            }
            $html .= '</div>';

            foreach ($entries as $e) {
                $html .= '<div style="margin-left:12px;margin-bottom:8px;"><div style="display:flex;justify-content:space-between;align-items:center;padding:2px 8px;">'
                    . '<span style="color:#93c5fd;font-size:10px;font-family:monospace;">' . htmlspecialchars($e['file']) . '</span>'
                    . '<span style="color:#64748b;font-size:9px;">' . $e['date'] . ' · ' . $e['lines'] . ' lignes · ' . $e['size'] . '</span></div>'
                    . '<pre style="background:#0d1117;padding:6px 8px;border-radius:3px;font-size:10px;color:#8b949e;overflow:auto;max-height:120px;margin:2px 0 0 0;font-family:monospace;white-space:pre-wrap;word-break:break-all;">' . htmlspecialchars(mb_substr($e['content'], -2000)) . '</pre></div>';
            }
            $html .= '</div>';
        }

        $html .= '</div></div>';
        return $html;
    }

    private function humanSize(int $bytes): string
    {
        return $bytes > 1024 * 1024 ? round($bytes / 1024 / 1024, 1) . ' MB' : ($bytes > 1024 ? round($bytes / 1024, 1) . ' KB' : $bytes . ' B');
    }
}
