<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\CollectionPerso;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires de la collection générique CollectionPerso (ArrayAccess + IteratorAggregate).
 */
final class CollectionPersoTest extends TestCase
{
    public function testGetEtHas(): void
    {
        $c = new CollectionPerso(['nom' => 'Dupont', 'age' => 42]);

        $this->assertTrue($c->has('nom'));
        $this->assertFalse($c->has('email'));
        $this->assertSame('Dupont', $c->get('nom'));
        $this->assertSame(42, $c->get('age'));
        $this->assertFalse($c->get('inexistant'));
    }

    public function testGetDefaut(): void
    {
        $c = new CollectionPerso(['nom' => 'Dupont']);

        $this->assertSame('inconnu', $c->getDefaut('email', 'inconnu'));
        $this->assertSame('Dupont', $c->getDefaut('nom', 'x'));
    }

    public function testSetSimpleEtMultiple(): void
    {
        $c = new CollectionPerso();

        $c->set('cle', 'valeur');
        $c->set(['a' => 1, 'b' => 2]);

        $this->assertSame('valeur', $c->get('cle'));
        $this->assertSame(1, $c->get('a'));
        $this->assertSame(2, $c->get('b'));
        $this->assertTrue($c->has('cle'));
    }

    public function testGetPointCheminPointe(): void
    {
        $c = new CollectionPerso([
            'user' => ['address' => ['city' => 'Brazzaville', 'zip' => '0000']],
        ]);

        $this->assertSame('Brazzaville', $c->getPoint('user.address.city'));
        $this->assertSame('0000', $c->getPoint('user.address.zip'));
        $this->assertNull($c->getPoint('user.address.ville'));
        $this->assertNull($c->getPoint('inconnu'));

        // Un nœud intermédiaire est renvoyé comme sous-collection
        $sous = $c->getPoint('user.address');
        $this->assertInstanceOf(CollectionPerso::class, $sous);
        $this->assertSame('Brazzaville', $sous->get('city'));
    }

    public function testListeEtExtraire(): void
    {
        $items = [
            ['id' => 1, 'nom' => 'A'],
            ['id' => 2, 'nom' => 'B'],
        ];
        $c = new CollectionPerso($items);

        $liste = $c->liste('id', 'nom');
        $this->assertSame([1 => 'A', 2 => 'B'], $liste->getIterator()->getArrayCopy());

        $extraits = $c->extraire('nom');
        $this->assertSame(['A', 'B'], $extraits->getIterator()->getArrayCopy());
    }

    public function testImploder(): void
    {
        $c = new CollectionPerso(['a', 'b', 'c']);
        $this->assertSame('a-b-c', $c->imploder('-'));
    }

    public function testMinimumMaximumSomme(): void
    {
        $c = new CollectionPerso([3, 7, 2]);
        $this->assertSame(2, $c->minimum());
        $this->assertSame(7, $c->maximum());
        $this->assertSame(12, $c->somme());
    }

    public function testAggregationsSurChamp(): void
    {
        $items = [
            ['prix' => 10],
            ['prix' => 20],
            ['prix' => 30],
        ];
        $c = new CollectionPerso($items);

        $this->assertSame(10, $c->minimum('prix'));
        $this->assertSame(30, $c->maximum('prix'));
        $this->assertSame(60, $c->somme('prix'));
    }

    public function testArrayAccess(): void
    {
        $c = new CollectionPerso();
        $c['nom'] = 'Dupont';

        $this->assertTrue(isset($c['nom']));
        $this->assertSame('Dupont', $c['nom']);

        unset($c['nom']);
        $this->assertFalse(isset($c['nom']));
        $this->assertFalse($c['nom']);
    }

    public function testIterationForeach(): void
    {
        $c = new CollectionPerso(['a' => 1, 'b' => 2]);

        $res = [];
        foreach ($c as $cle => $valeur) {
            $res[$cle] = $valeur;
        }

        $this->assertSame(['a' => 1, 'b' => 2], $res);
    }

    public function testConstructeurParDefautUtiliseRequest(): void
    {
        $_REQUEST = ['post_key' => 'valeur_request'];
        try {
            $c = new CollectionPerso();
            $this->assertSame('valeur_request', $c->get('post_key'));
        } finally {
            unset($_REQUEST);
        }
    }

    public function testOffsetSetEcrasement(): void
    {
        $c = new CollectionPerso(['cle' => 'ancienne']);
        $c['cle'] = 'nouvelle';
        $this->assertSame('nouvelle', $c['cle']);
    }
}
