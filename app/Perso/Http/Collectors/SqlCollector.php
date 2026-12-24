<?php

declare(strict_types=1);

namespace App\Perso\Http\Collectors;

use App\Perso\Http\DebugCollectorInterface;

class SqlCollector implements DebugCollectorInterface
{
    /** @var list<array{sql: string, duree: float}> */
    private array $queries = [];
    private int $count = 0;

    public function id(): string { return 'debug-sql'; }
    public function label(): string { return 'SQL (' . $this->count . ')'; }
    public function priority(): int { return 10; }
    public function shouldDisplay(): bool { return true; }

    public function collect(): void
    {
        $this->count = $GLOBALS['nb_requetes_sql'] ?? 0;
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
                            $this->queries[] = [
                                'sql'     => $m[1],
                                'duree'   => (float) ($meta['duree_ms'] ?? 0),
                            ];
                        }
                    }
                }
            }
        } catch (\Throwable) {}
    }

    public function render(): string
    {
        if (empty($this->queries)) {
            return '<div class="mab-debug-content" id="' . $this->id() . '" style="display:none;padding:12px;"><p style="color:#64748b;">Aucune requête SQL.</p></div>';
        }

        $html = '<div class="mab-debug-content" id="' . $this->id() . '" style="display:none;padding:12px;"><div style="max-height:250px;overflow:auto;">';
        $i = 0;
        foreach ($this->queries as $q) {
            $i++;
            $duree = $q['duree'];
            $color = '#64748b';
            if ($duree > 50) $color = '#f87171';
            elseif ($duree > 10) $color = '#fbbf24';
            $sql = htmlspecialchars(substr($q['sql'], 0, 400));
            $html .= '<div style="border-bottom:1px solid #1e293b;padding:6px 0;display:flex;gap:8px;">'
                . '<span style="color:#475569;font-size:10px;min-width:20px;text-align:right;padding-top:2px;">' . $i . '</span>'
                . '<div style="flex:1;"><pre style="margin:0;color:#c9d1d9;font-size:11px;white-space:pre-wrap;word-break:break-all;font-family:monospace;">' . $sql . '</pre>';
            if ($duree > 0) {
                $html .= '<small style="color:' . $color . ';">⏱ ' . $duree . 'ms</small>';
            }
            $html .= '</div></div>';
        }
        $html .= '</div></div>';
        return $html;
    }
}
