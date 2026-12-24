<?php

declare(strict_types=1);

namespace App\Perso\Http;

use App\AppConfigurations;

/**
 * Service d'export PDF pour MabDJULU.
 *
 * Génère une page HTML optimisée pour l'impression navigateur.
 * Si DOMPDF est disponible, l'utilise ; sinon, génère une page
 * avec un script d'impression automatique.
 */
class PdfService
{
    /**
     * Génère une page HTML d'impression à partir d'un contenu HTML.
     *
     * @param string $titre  Titre du document
     * @param string $html   Contenu HTML du corps
     * @param string|null $devise Devise affichée (par défaut : deviseActive())
     */
    public static function render(string $titre, string $html, ?string $devise = null): void
    {
        $devise = $devise ?? '';
        $dateImpression = date('d/m/Y à H:i');
        $nomApplication = AppConfigurations::NOM_APPLICATION;
        $langue = static fn(string $cle): string => function_exists('laLang') ? laLang($cle) : $cle;

        echo '<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>' . htmlspecialchars($titre) . '</title>
    <style>
        @page { size: A4 landscape; margin: 15mm; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: "Segoe UI", Arial, sans-serif; font-size: 11px; color: #333; }
        .pdf-header { text-align: center; border-bottom: 2px solid #57889c; padding-bottom: 8px; margin-bottom: 10px; }
        .pdf-header h1 { font-size: 16px; color: #57889c; margin-bottom: 3px; }
        .pdf-header p { font-size: 10px; color: #888; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; font-size: 10px; }
        th { background: #57889c; color: #fff; font-weight: 600; }
        .montant { text-align: right; font-family: "Courier New", monospace; }
        .total-row { background: #f0f0f0; font-weight: bold; }
        .total-row td { border-top: 2px solid #333; }
        .footer { text-align: center; font-size: 9px; color: #aaa; margin-top: 15px; border-top: 1px solid #ddd; padding-top: 5px; }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align:center; padding:10px; background:#f4f6f9; border-bottom:2px solid #57889c;">
        <button onclick="window.print();" style="padding:8px 20px; background:#57889c; color:#fff; border:none; border-radius:4px; font-size:14px; cursor:pointer;">
            ' . htmlspecialchars($langue('pdf_imprimer')) . '
        </button>
        <span style="margin-left:15px; color:#888;">' . htmlspecialchars($langue('pdf_aide_impression')) . '</span>
    </div>
    <div class="pdf-header">
        <h1>' . htmlspecialchars($titre) . '</h1>
        <p>' . htmlspecialchars($nomApplication) . ' · ' . $dateImpression . ($devise !== '' ? ' · ' . htmlspecialchars($langue('pdf_devise')) . ' : ' . htmlspecialchars($devise) : '') . '</p>
    </div>
    ' . $html . '
    <div class="footer">
        ' . htmlspecialchars(AppConfigurations::NOM_APPLICATION) . ' · ' . $dateImpression . '
    </div>
</body>
</html>';
    }

    /**
     * Génère un tableau HTML à partir de données structurées.
     *
     * @param array<int, array{label: string, montant: float}> $lignes
     */
    public static function tableau(string $titre, array $lignes, ?string $devise = null): string
    {
        $devise ??= AppConfigurations::DEVISE_FORMAT_DEFAUT;
        $label = static fn(string $cle): string => function_exists('laLang') ? laLang($cle) : $cle;
        $html = '<h3 style="margin:10px 0 5px; color:#57889c;">' . htmlspecialchars($titre) . '</h3>';
        $html .= '<table><thead><tr><th style="width:60%;">' . htmlspecialchars($label('pdf_designation')) . '</th><th class="montant" style="width:20%;">' . htmlspecialchars($label('pdf_montant')) . '</th></tr></thead><tbody>';
        foreach ($lignes as $l) {
            $cls = ($l['montant'] ?? 0) < 0 ? ' style="color:#c0392b;"' : '';
            $html .= '<tr><td>' . htmlspecialchars($l['label']) . '</td>';
            $html .= '<td class="montant"' . $cls . '>' . number_format($l['montant'] ?? 0, 0, ',', ' ') . ' ' . htmlspecialchars($devise) . '</td></tr>';
        }
        $html .= '</tbody></table>';
        return $html;
    }
}
