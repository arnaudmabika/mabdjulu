<?php

declare(strict_types=1);

namespace Tests;

use App\Extras\Http\ErreurPage;
use PHPUnit\Framework\TestCase;

/**
 * Les pages d'erreur ne divulguent les détails qu'en développement
 * et échappent tout ce qui provient de la requête.
 */
final class ErreurPageTest extends TestCase
{
    /** @var array<string, string|false> */
    private array $envAvant = [];

    protected function setUp(): void
    {
        foreach (['APP_DEBUG', 'APP_ENV'] as $cle) {
            $this->envAvant[$cle] = getenv($cle);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->envAvant as $cle => $valeur) {
            if ($valeur === false) {
                putenv($cle);
                unset($_ENV[$cle]);
            } else {
                putenv($cle . '=' . $valeur);
                $_ENV[$cle] = $valeur;
            }
        }
    }

    private function definir(string $cle, string $valeur): void
    {
        putenv($cle . '=' . $valeur);
        $_ENV[$cle] = $valeur;
    }

    public function testLesStatutsCorrespondentAuType(): void
    {
        $this->assertSame(404, ErreurPage::pour('controleur')['statut']);
        $this->assertSame(404, ErreurPage::pour('methode')['statut']);
        $this->assertSame(500, ErreurPage::pour('vue')['statut']);
        $this->assertSame(415, ErreurPage::pour('extension')['statut']);
        $this->assertSame(403, ErreurPage::pour('403')['statut']);
        $this->assertSame(500, ErreurPage::pour('inconnue')['statut']);
    }

    public function testLaProductionMasqueLesDetails(): void
    {
        $this->definir('APP_ENV', 'production');
        $this->definir('APP_DEBUG', 'false');

        $page = ErreurPage::pour('controleur', [
            'classe' => 'Comptabilite',
            'fichier' => 'app/Controllers/Comptabilite.php',
        ]);

        $this->assertFalse($page['debug']);
        $this->assertNull($page['details']);
        $this->assertSame("La page demandée n'existe pas.", $page['message']);
    }

    public function testLeDeveloppementAfficheLesDetails(): void
    {
        $this->definir('APP_ENV', 'development');
        $this->definir('APP_DEBUG', 'true');

        $page = ErreurPage::pour('methode', ['methode' => 'supprimer']);

        $this->assertTrue($page['debug']);
        $this->assertSame('Méthode « supprimer » inexistante.', $page['details']);
    }

    public function testLeGabaritMasqueLesDetailsEnProduction(): void
    {
        $this->definir('APP_ENV', 'production');
        $this->definir('APP_DEBUG', 'false');

        $type = 'controleur';
        $contexte = ['classe' => 'ClasseInterne', 'fichier' => 'app/Controllers/Interne.php'];
        $app = null;
        $lien = '';

        ob_start();
        require dirname(__DIR__) . '/app/Views/erreurs/template_erreur.php';
        $html = (string) ob_get_clean();

        $this->assertStringNotContainsString('ClasseInterne', $html);
        $this->assertStringNotContainsString('Détails (développement)', $html);
        $this->assertStringContainsString('La page demandée', $html);
        $this->assertStringContainsString('existe pas.', $html);
    }

    public function testLeGabaritEchappeLeNomDeClasse(): void
    {
        $this->definir('APP_ENV', 'development');
        $this->definir('APP_DEBUG', 'true');

        $type = 'controleur';
        $contexte = ['classe' => '<script>alert(1)</script>'];
        $app = null;
        $lien = '';

        ob_start();
        require dirname(__DIR__) . '/app/Views/erreurs/template_erreur.php';
        $html = (string) ob_get_clean();

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }
}
