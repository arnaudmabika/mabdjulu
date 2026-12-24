<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\PostRequest;
use App\Perso\GetRequest;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour PostRequest et GetRequest.
 *
 * Ces classes étendent CollectionPerso et wrappent respectivement $_POST et $_GET.
 */
final class PostRequestGetRequestTest extends TestCase
{
    protected function setUp(): void
    {
        $_POST = [];
        $_GET = [];
    }

    protected function tearDown(): void
    {
        $_POST = [];
        $_GET = [];
    }

    // ── PostRequest ─────────────────────────────────────────────────

    public function testPostRequestChargePost(): void
    {
        $_POST = ['nom' => 'Dupont', 'email' => 'dup@test.fr'];

        $post = new PostRequest();

        $this->assertSame('Dupont', $post->get('nom'));
        $this->assertSame('dup@test.fr', $post->get('email'));
    }

    public function testPostRequestValeurParDefaut(): void
    {
        $post = new PostRequest();

        $this->assertFalse($post->get('absente'));
        $this->assertSame('défaut', $post->getDefaut('absente', 'défaut'));
    }

    public function testPostRequestHas(): void
    {
        $_POST = ['clé' => 'valeur'];

        $post = new PostRequest();

        $this->assertTrue($post->has('clé'));
        $this->assertFalse($post->has('autre'));
    }

    public function testPostRequestSet(): void
    {
        $post = new PostRequest();
        $post->set('nouveau', 42);

        $this->assertSame(42, $post->get('nouveau'));
    }

    public function testPostRequestArrayAccess(): void
    {
        $_POST = ['x' => 10];

        $post = new PostRequest();

        $this->assertTrue(isset($post['x']));
        $this->assertSame(10, $post['x']);

        // set() modifie la collection interne (pas $_POST natif)
        $post->set('y', 20);
        $this->assertSame(20, $post->get('y'));
    }

    public function testPostRequestIteration(): void
    {
        $_POST = ['a' => 1, 'b' => 2, 'c' => 3];

        $post = new PostRequest();
        $cles = [];
        foreach ($post as $clé => $valeur) {
            $cles[] = $clé;
        }

        $this->assertSame(['a', 'b', 'c'], $cles);
    }

    public function testPostRequestImplode(): void
    {
        $_POST = ['a' => 'bonjour', 'b' => 'monde'];

        $post = new PostRequest();

        $this->assertSame('bonjour,monde', $post->imploder(','));
    }

    public function testPostRequestSomme(): void
    {
        $_POST = ['a' => 10, 'b' => 20, 'c' => 30];

        $post = new PostRequest();

        $this->assertSame(60, $post->somme());
    }

    // ── GetRequest ──────────────────────────────────────────────────

    public function testGetRequestChargeGet(): void
    {
        $_GET = ['page' => '2', 'tri' => 'nom'];

        $get = new GetRequest();

        $this->assertSame('2', $get->get('page'));
        $this->assertSame('nom', $get->get('tri'));
    }

    public function testGetRequestAvecTableauPersonnalise(): void
    {
        $get = new GetRequest(['clé' => 'valeur']);

        $this->assertSame('valeur', $get->get('clé'));
        $this->assertFalse($get->get('absente'));
    }

    public function testGetRequestValeurParDefaut(): void
    {
        $get = new GetRequest();

        $this->assertSame('def', $get->getDefaut('cle', 'def'));
    }

    public function testGetRequestIteration(): void
    {
        $_GET = ['x' => '1', 'y' => '2'];

        $get = new GetRequest();
        $resultat = [];
        foreach ($get as $clé => $valeur) {
            $resultat[$clé] = $valeur;
        }

        $this->assertSame(['x' => '1', 'y' => '2'], $resultat);
    }
}
