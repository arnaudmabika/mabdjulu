<?php

declare(strict_types=1);

namespace App\Perso\Http\Collectors;

use App\Perso\Http\DebugCollectorInterface;

class FilesCollector implements DebugCollectorInterface
{
    /** @var array<string, list<string>> */
    private array $groups = ['app' => [], 'perso' => [], 'vendor' => [], 'other' => []];
    private int $totalCount = 0;

    public function id(): string { return 'debug-files'; }
    public function label(): string { return 'Fichiers (' . $this->totalCount . ')'; }
    public function priority(): int { return 70; }
    public function shouldDisplay(): bool { return true; }

    public function collect(): void
    {
        foreach (get_included_files() as $f) {
            if (str_contains($f, '/Perso/') && !str_contains($f, '/vendor/')) {
                $this->groups['perso'][] = $f;
            } elseif (str_contains($f, '/app/') && !str_contains($f, '/vendor/')) {
                $this->groups['app'][] = $f;
            } elseif (str_contains($f, '/vendor/')) {
                $this->groups['vendor'][] = $f;
            } else {
                $this->groups['other'][] = $f;
            }
        }
        $this->totalCount = count($this->groups['app']) + count($this->groups['perso']) + count($this->groups['vendor']) + count($this->groups['other']);
    }

    public function render(): string
    {
        $groupMeta = [
            ['label' => 'Application (app/)', 'key' => 'app', 'color' => '#34d399', 'icon' => 'fa-cube'],
            ['label' => 'Framework (Perso/)', 'key' => 'perso', 'color' => '#93c5fd', 'icon' => 'fa-cog'],
            ['label' => 'Vendor (Composer)', 'key' => 'vendor', 'color' => '#a5b4fc', 'icon' => 'fa-archive'],
            ['label' => 'Autres', 'key' => 'other', 'color' => '#fbbf24', 'icon' => 'fa-file-o'],
        ];

        $html = '<div class="mab-debug-content" id="' . $this->id() . '" style="display:none;padding:12px;"><div style="max-height:300px;overflow:auto;">';

        foreach ($groupMeta as $g) {
            $files = $this->groups[$g['key']];
            if (empty($files)) continue;

            $html .= '<div style="margin-bottom:10px;"><div style="display:flex;align-items:center;gap:6px;padding:4px 8px;background:#1e293b;border-radius:4px;border-left:3px solid ' . $g['color'] . ';margin-bottom:4px;">'
                . '<i class="fa ' . $g['icon'] . '" style="color:' . $g['color'] . ';font-size:11px;"></i>'
                . '<span style="font-weight:700;color:' . $g['color'] . ';font-size:11px;">' . $g['label'] . '</span>'
                . '<span style="background:#334155;color:#94a3b8;padding:1px 6px;border-radius:8px;font-size:9px;">' . count($files) . '</span></div>';

            foreach ($files as $f) {
                $display = $f;
                if (preg_match('#/Projets/[^/]+/(.*)#', $f, $m)) { $display = $m[1]; }
                $html .= '<div style="padding:2px 8px 2px 20px;font-size:10px;color:#8b949e;font-family:monospace;word-break:break-all;border-bottom:1px solid #0d1117;">' . htmlspecialchars($display) . '</div>';
            }
            $html .= '</div>';
        }

        $html .= '</div><div style="margin-top:8px;padding:4px 8px;background:#1e293b;border-radius:4px;font-size:10px;color:#64748b;">'
            . $this->totalCount . ' fichier(s) — app: ' . count($this->groups['app']) . ' · perso: ' . count($this->groups['perso']) . ' · vendor: ' . count($this->groups['vendor']) . ' · autres: ' . count($this->groups['other'])
            . '</div></div>';
        return $html;
    }
}
