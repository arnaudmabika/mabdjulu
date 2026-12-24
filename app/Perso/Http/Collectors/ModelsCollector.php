<?php

declare(strict_types=1);

namespace App\Perso\Http\Collectors;

use App\Perso\Http\DebugCollectorInterface;

class ModelsCollector implements DebugCollectorInterface
{
    /** @var array<string, int> */
    private array $models = [];

    public function id(): string { return 'debug-models'; }
    public function label(): string { return 'Modèles'; }
    public function priority(): int { return 30; }
    public function shouldDisplay(): bool { return true; }

    public function collect(): void
    {
        $this->models = \App\Models\BaseModels::$queriesParModele;
        arsort($this->models);
    }

    public function render(): string
    {
        if (empty($this->models)) {
            return '<div class="mab-debug-content" id="' . $this->id() . '" style="display:none;padding:12px;"><p style="color:#64748b;">Aucun modèle utilisé.</p></div>';
        }

        $html = '<div class="mab-debug-content" id="' . $this->id() . '" style="display:none;padding:12px;">'
            . '<table style="width:100%;border-collapse:collapse;"><thead><tr style="border-bottom:2px solid #334155;"><th style="padding:6px 8px;text-align:left;color:#94a3b8;font-size:10px;text-transform:uppercase;">Classe</th><th style="padding:6px 8px;text-align:right;color:#94a3b8;font-size:10px;text-transform:uppercase;">Requêtes</th></tr></thead><tbody>';

        foreach ($this->models as $classe => $nb) {
            $classeNom = (string) $classe;
            $name = class_exists($classeNom) ? (new \ReflectionClass($classeNom))->getShortName() : $classeNom;
            $color = $nb > 5 ? '#f87171' : '#34d399';
            $html .= '<tr style="border-bottom:1px solid #1e293b;"><td style="padding:4px 8px;color:#93c5fd;font-family:monospace;font-size:11px;">' . htmlspecialchars($name) . '</td><td style="padding:4px 8px;text-align:right;color:' . $color . ';font-weight:600;">' . $nb . '</td></tr>';
        }

        $html .= '</tbody></table></div>';
        return $html;
    }
}
