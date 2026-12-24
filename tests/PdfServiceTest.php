<?php

declare(strict_types=1);

namespace Tests;

use App\AppConfigurations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests du contrat d'export PDF (PdfService).
 *
 * PdfService ne produit pas un binaire PDF : il émet la page HTML d'impression
 * (Ctrl+P → « Enregistrer en PDF »). On vérifie donc l'échappement de tout ce
 * qui vient des données, et l'absence de constante codée en dur dans le rendu.
 */
final class PdfServiceTest extends TestCase
{
    private ?array $sessionAvant = null;

    protected function setUp(): void
    {
        $this->sessionAvant = $_SESSION ?? null;
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = $this->sessionAvant ?? [];
    }

    private function rendre(string $titre, string $html, ?string $devise = null): string
    {
        ob_start();
        \App\Perso\Http\PdfService::render($titre, $html, $devise);
        return (string) ob_get_clean();
    }

    // ── En-tête du document ────────────────────────────────────────

    public function testLeTitreEstEchappe(): void
    {
        $sortie = $this->rendre('<script>alert(1)</script>', '<p>ok</p>');

        $this->assertStringNotContainsString('<script>alert(1)</script>', $sortie);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $sortie);
    }

    public function testLaDeviseEstEchappee(): void
    {
        $sortie = $this->rendre('Bilan', '<p>ok</p>', '<b>FCFA</b>');

        $this->assertStringNotContainsString('<b>FCFA</b>', $sortie);
        $this->assertStringContainsString('&lt;b&gt;FCFA&lt;/b&gt;', $sortie);
    }

    public function testLeNomDeSessionMetierNEstPasRepris(): void
    {
        $_SESSION['nom_compta'] = 'Compta <Test>';

        $sortie = $this->rendre('Bilan', '<p>ok</p>');

        // Le rendu ne dépend plus d'une donnée métier de session : seul le
        // nom de l'application (AppConfigurations) est affiché.
        $this->assertStringNotContainsString('Compta &lt;Test&gt;', $sortie);
        $this->assertStringContainsString(AppConfigurations::NOM_APPLICATION, $sortie);
    }

    public function testSansComptabiliteLeNomDeLAplicationEstUtilise(): void
    {
        $sortie = $this->rendre('Bilan', '<p>ok</p>');

        $this->assertStringContainsString(AppConfigurations::NOM_APPLICATION, $sortie);
    }

    public function testLeRenduNeContientPasDeNomDeProjetCodeEnDur(): void
    {
        $sortie = $this->rendre('Bilan', '<p>ok</p>');

        // Le nom affiché vient exclusivement de AppConfigurations.
        $this->assertStringNotContainsString('MabCOMPTA', $sortie);
        $this->assertStringNotContainsString('MABcompta', $sortie);
    }

    public function testLeDocumentEstUnePageHTMLComplete(): void
    {
        $sortie = $this->rendre('Bilan 2026', '<table><tr><td>1</td></tr></table>');

        $this->assertStringStartsWith('<!DOCTYPE html>', $sortie);
        $this->assertStringContainsString('<meta charset="UTF-8">', $sortie);
        $this->assertStringContainsString('@page { size: A4 landscape; margin: 15mm; }', $sortie);
        $this->assertStringContainsString('<table><tr><td>1</td></tr></table>', $sortie);
        $this->assertStringContainsString('window.print()', $sortie, 'Le bouton d\'impression doit être présent.');
    }

    // ── Tableau de données ─────────────────────────────────────────

    public function testTableauContientUneLigneParEntree(): void
    {
        $html = \App\Perso\Http\PdfService::tableau('Charges', [
            ['label' => 'Loyer', 'montant' => 150000.0],
            ['label' => 'Salaire', 'montant' => 250000.0],
        ]);

        $this->assertSame(2, substr_count($html, '<tr><td>'));
        $this->assertStringContainsString('Loyer', $html);
        $this->assertStringContainsString('150 000 EUR', $html, 'Les montants sont séparés par des espaces.');
    }

    public function testTableauEchappeLesLibelles(): void
    {
        $html = \App\Perso\Http\PdfService::tableau('T', [
            ['label' => '<img onerror=1>', 'montant' => 1],
        ]);

        $this->assertStringNotContainsString('<img onerror=1>', $html);
        $this->assertStringContainsString('&lt;img onerror=1&gt;', $html);
    }

    public function testMontantNegatifEstSignale(): void
    {
        $html = \App\Perso\Http\PdfService::tableau('T', [
            ['label' => 'Perte', 'montant' => -1000.0],
        ]);

        $this->assertStringContainsString('style="color:#c0392b;"', $html);
        $this->assertStringContainsString('-1 000', $html);
    }

    public static function devises(): array
    {
        return [
            'euro'  => ['EUR'],
            'dollar' => ['USD'],
            'fcfa'   => ['FCFA'],
        ];
    }

    #[DataProvider('devises')]
    public function testLaDeviseChoisieApparaitDansLeTableau(string $devise): void
    {
        $html = \App\Perso\Http\PdfService::tableau('T', [
            ['label' => 'A', 'montant' => 10],
        ], $devise);

        $this->assertStringContainsString($devise, $html);
    }
}
