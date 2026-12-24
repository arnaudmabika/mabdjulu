<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\SessionArrayAccess;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires du SessionArrayAccess (accès encapsulé à $_SESSION).
 */
final class SessionArrayAccessTest extends TestCase
{
    private SessionArrayAccess $session;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->session = new SessionArrayAccess();
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    // ── ArrayAccess ─────────────────────────────────────────────────

    public function testSetEtGet(): void
    {
        $this->session['nom'] = 'Dupont';
        $this->assertSame('Dupont', $this->session['nom']);
    }

    public function testGetCleInexistanteRetourneNull(): void
    {
        $this->assertNull($this->session['inexistante']);
    }

    public function testIssetTrue(): void
    {
        $this->session['clé'] = 'valeur';
        $this->assertTrue(isset($this->session['clé']));
    }

    public function testIssetFalse(): void
    {
        $this->assertFalse(isset($this->session['absente']));
    }

    public function testUnset(): void
    {
        $this->session['a'] = 1;
        unset($this->session['a']);
        $this->assertFalse(isset($this->session['a']));
    }

    // ── toArray ─────────────────────────────────────────────────────

    public function testToArray(): void
    {
        $this->session['a'] = 1;
        $this->session['b'] = 'texte';

        $tableau = $this->session->toArray();

        $this->assertIsArray($tableau);
        $this->assertSame(1, $tableau['a']);
        $this->assertSame('texte', $tableau['b']);
    }

    // ── pull ────────────────────────────────────────────────────────

    public function testPull(): void
    {
        $this->session['token'] = 'abc123';

        $valeur = $this->session->pull('token');

        $this->assertSame('abc123', $valeur);
        $this->assertFalse(isset($this->session['token'])); // supprimée
    }

    public function testPullCleInexistante(): void
    {
        $valeur = $this->session->pull('absente', 'defaut');
        $this->assertSame('defaut', $valeur);
    }

    // ── only / except ───────────────────────────────────────────────

    public function testOnly(): void
    {
        $this->session['a'] = 1;
        $this->session['b'] = 2;
        $this->session['c'] = 3;

        $sousEnsemble = $this->session->only(['a', 'c']);

        $this->assertSame(['a' => 1, 'c' => 3], $sousEnsemble);
    }

    public function testExcept(): void
    {
        $this->session['a'] = 1;
        $this->session['b'] = 2;
        $this->session['c'] = 3;

        $sansB = $this->session->except(['b']);

        $this->assertSame(['a' => 1, 'c' => 3], $sansB);
    }

    // ── patch ───────────────────────────────────────────────────────

    public function testPatch(): void
    {
        $this->session->patch([
            'x' => 'texte',
            'y' => 42,
            'z' => true,
        ]);

        $this->assertSame('texte', $this->session['x']);
        $this->assertSame(42, $this->session['y']);
        $this->assertTrue($this->session['z']);
    }

    // ── estVide / count ─────────────────────────────────────────────

    public function testEstVide(): void
    {
        $this->assertTrue($this->session->estVide());

        $this->session['clé'] = 'valeur';
        $this->assertFalse($this->session->estVide());
    }

    public function testCount(): void
    {
        $this->assertSame(0, $this->session->count());

        $this->session['a'] = 1;
        $this->session['b'] = 2;

        $this->assertSame(2, $this->session->count());
    }

    // ── enregistrer (closure) ───────────────────────────────────────

    public function testEnregistrer(): void
    {
        $this->session['a'] = 'bonjour';

        $resultat = $this->session->enregistrer(function (array $session): string {
            return $session['a'] ?? '';
        });

        $this->assertSame('bonjour', $resultat);
    }

    public function testEnregistrerPeutModifier(): void
    {
        $this->session->enregistrer(function (array &$session): void {
            $session['modifie'] = true;
        });

        $this->assertTrue($this->session['modifie']);
    }

    // ── __get / __set (magic) ──────────────────────────────────────

    public function testMagicGet(): void
    {
        $_SESSION['magic'] = 'test';
        $this->assertSame('test', $this->session->magic);
    }

    public function testMagicSet(): void
    {
        $this->session->nouveau = 123;
        $this->assertSame(123, $_SESSION['nouveau']);
    }

    public function testMagicIsset(): void
    {
        $this->assertFalse(isset($this->session->absent));

        $this->session->present = 'oui';
        $this->assertTrue(isset($this->session->present));
    }

    public function testMagicUnset(): void
    {
        $this->session->aSupprimer = 'gone';
        unset($this->session->aSupprimer);
        $this->assertFalse(isset($this->session->aSupprimer));
    }

    // ── synchroniser ────────────────────────────────────────────────

    public function testSynchroniseDepuisSessionNative(): void
    {
        $this->session['x'] = 1;

        // Modification externe via $_SESSION
        $_SESSION['x'] = 99;
        $_SESSION['externe'] = 'ajout';

        // Le tableau interne n'est pas synchronisé
        $this->session->synchroniser();

        // Maintenant accessible via le tableau interne
        $this->assertSame(99, $this->session->toArray()['x']);
    }

    // ── Session globale intacte ─────────────────────────────────────

    public function testModificationsAffectentLaSessionGlobale(): void
    {
        $this->session['test'] = 'valeur_globale';

        $this->assertSame('valeur_globale', $_SESSION['test']);
    }
}
