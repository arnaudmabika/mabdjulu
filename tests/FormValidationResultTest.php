<?php

declare(strict_types=1);

namespace Tests;

use App\Extras\Services\ValidationResult;
use App\Perso\FormCreationPerso;
use App\Perso\FormValidationPerso;
use App\Perso\SessionManager;
use PHPUnit\Framework\TestCase;

final class FormValidationResultTest extends TestCase
{
    protected function setUp(): void
    {
        $_POST = [];
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_POST = [];
        $_SESSION = [];
    }

    public function testValiderRetourneUnResultatTypéValide(): void
    {
        $_POST['nom'] = '  Ada  ';
        $resultat = (new FormValidationPerso())->valider('nom', 'trim');

        $this->assertInstanceOf(ValidationResult::class, $resultat);
        $this->assertTrue($resultat->estValide());
        $this->assertSame('Ada', $resultat->valeur('nom'));
    }

    public function testValiderRetourneUneErreurParChamp(): void
    {
        $_POST['email'] = 'invalide';
        $resultat = (new FormValidationPerso())->valider('email', 'email');

        $this->assertFalse($resultat->estValide());
        $this->assertArrayHasKey('email', $resultat->erreurs());
        $this->assertNotNull($resultat->premiereErreur());
    }

    public function testValiderFormulaireAgregeLesChamps(): void
    {
        $_POST = ['nom' => 'Ada', 'age' => 'abc'];
        $resultat = (new FormValidationPerso())->validerFormulaire([
            'nom' => 'trim|required',
            'age' => 'numeric',
        ]);

        $this->assertFalse($resultat->estValide());
        $this->assertSame('Ada', $resultat->valeur('nom'));
        $this->assertArrayHasKey('age', $resultat->erreurs());
    }

    public function testAjoutFormInjecteLeCsrfPourPostMaisPasGet(): void
    {
        (new SessionManager())->csrfToken();
        $form = new FormCreationPerso();

        ob_start();
        $form->ajoutForm('/action', 'POST');
        $post = (string) ob_get_clean();

        ob_start();
        $form->ajoutForm('/recherche', 'GET');
        $get = (string) ob_get_clean();

        $this->assertStringContainsString('name="le__csrf"', $post);
        $this->assertStringContainsString('<form action="/action" method="POST"', $post);
        $this->assertStringNotContainsString('le__csrf', $get);
        $this->assertStringContainsString('<form action="/recherche" method="GET"', $get);
    }
}
