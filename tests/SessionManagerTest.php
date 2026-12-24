<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\SessionManager;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires du gestionnaire de session SessionManager (valeurs, flash, CSRF).
 */
final class SessionManagerTest extends TestCase
{
    private SessionManager $session;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->session = new SessionManager();
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testSetGetHasDelete(): void
    {
        $this->session->set('nom', 'Dupont');

        $this->assertTrue($this->session->has('nom'));
        $this->assertSame('Dupont', $this->session->get('nom'));
        $this->assertSame('defaut', $this->session->get('inconnu', 'defaut'));

        $this->session->delete('nom');
        $this->assertFalse($this->session->has('nom'));
    }

    public function testSetAvecTableau(): void
    {
        $this->session->set(['a' => 1, 'b' => 2]);

        $this->assertSame(1, $this->session->get('a'));
        $this->assertSame(2, $this->session->get('b'));
    }

    public function testAllEtRemoveArray(): void
    {
        $this->session->set(['a' => 1, 'b' => 2, 'c' => 3]);
        $this->assertCount(5, $this->session->all()); // a, b, c + flash + csrf

        $this->session->removeArray(['a', 'c']);
        $this->assertFalse($this->session->has('a'));
        $this->assertTrue($this->session->has('b'));
        $this->assertFalse($this->session->has('c'));
    }

    public function testFlashSetGetConsomme(): void
    {
        $this->session->setFlash('succes', 'Opération réussie');

        $this->assertTrue($this->session->hasFlash('succes'));
        $this->assertTrue($this->session->hasFlash());

        $this->assertSame('Opération réussie', $this->session->getFlash('succes'));
        $this->assertFalse($this->session->hasFlash('succes')); // consommé
    }

    public function testFlashDanger(): void
    {
        $this->session->setFlashDanger('erreur', 'Message erreur', '#form_id');

        $this->assertTrue($this->session->hasFlashDanger('erreur'));
        $resultat = $this->session->getFlashDanger('erreur');

        $this->assertSame(['Message erreur', '#form_id'], $resultat);
        $this->assertFalse($this->session->hasFlashDanger('erreur'));
    }

    public function testFlashModal(): void
    {
        $this->session->setFlashModal('modal', 'Contenu', 'form_contact');

        $message = $this->session->getFlash('modal');
        $this->assertStringContainsString('Contenu', $message);
        $this->assertStringContainsString('#form_contact', $message);
    }

    public function testClearFlashEtDeleteFlash(): void
    {
        $this->session->setFlash('succes', 'ok');
        $this->session->setFlash('notifs_gritter', 'notification');

        $this->session->deleteFlash();
        $this->assertFalse($this->session->hasFlash());
    }

    public function testCsrfTokenGenereEtValide(): void
    {
        $token = $this->session->csrfToken();
        $this->assertIsString($token);
        $this->assertSame(64, strlen($token));

        $this->assertTrue($this->session->validateCsrfToken($token));
        $this->assertFalse($this->session->validateCsrfToken('mauvais-token'));
    }

    public function testErrors(): void
    {
        $this->session->setErrors(['email' => 'Email invalide']);

        $erreurs = $this->session->getErrors();
        $this->assertSame(['email' => 'Email invalide'], $erreurs);
        $this->assertSame([], $this->session->getErrors()); // consommées
    }

    public function testOldInput(): void
    {
        $this->session->setOldInput(['email' => 'dupont@exemple.fr']);

        $this->assertSame('dupont@exemple.fr', $this->session->old('email'));
        $this->assertNull($this->session->old('inconnu'));
        $this->assertSame('x', $this->session->old('inconnu', 'x'));
    }

    public function testLesHelperFlashDeCommunsSontTypees(): void
    {
        $source = (string) file_get_contents(
            dirname(__DIR__) . '/app/Perso/Communs.php'
        );

        $this->assertStringContainsString('function hasFlash(?string $nom_session = null): bool', $source);
        $this->assertStringContainsString('function setFlash(string $nom_session, string $valeur_session): void', $source);
        $this->assertStringContainsString('function getFlash(string $nom_session): ?string', $source);
        $this->assertStringContainsString('function setFlashNow(string $nom_session, string $valeur_session): void', $source);
        $this->assertStringContainsString('function getFlashNow(string $nom_session): ?string', $source);
        $this->assertStringContainsString('function setFlashDanger(string $nom_session, string $valeur_session, string $id_erreur): void', $source);
        $this->assertStringContainsString('function getFlashDanger(string $nom_session): ?array', $source);
    }
}
