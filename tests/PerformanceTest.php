<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\FakerPerso;
use App\Perso\MyQueryPerso3;
use App\Perso\Http\RequetePerso;
use PHPUnit\Framework\TestCase;

/**
 * Tests de performance anti-régression.
 *
 * Les seuils sont volontairement généreux pour rester stables en CI et sous
 * PCOV : ils détectent une dégradation catastrophique, pas une variation de
 * quelques millisecondes.
 */
final class PerformanceTest extends TestCase
{
    private const BUDGET_SECONDES = 2.0;

    public function testGenerationSqlResteRapide(): void
    {
        $debut = hrtime(true);
        $sql = '';
        for ($i = 0; $i < 500; $i++) {
            $sql = (new MyQueryPerso3())
                ->select('id, nom, email')
                ->from('users')
                ->where(['statut' => 'actif'])
                ->and(['age' => 18], '>=')
                ->orderBy(['nom' => 'ASC'])
                ->limit(20)
                ->toSql();
        }
        $duree = (hrtime(true) - $debut) / 1_000_000_000;

        self::assertSame(
            'SELECT id, nom, email FROM users WHERE statut = ? AND age >= ? ORDER BY nom ASC LIMIT 20',
            $sql
        );
        self::assertLessThan(self::BUDGET_SECONDES, $duree, 'Génération SQL trop lente.');
    }

    public function testConstructionDeRequeteHttpResteRapide(): void
    {
        $serveur = [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI'    => '/articles/index?page=2&tri=nom',
            'HTTP_HOST'      => 'localhost',
            'HTTP_X_TOKEN'   => 'abc',
            'REMOTE_ADDR'    => '127.0.0.1',
        ];
        $debut = hrtime(true);
        $chemin = '';
        for ($i = 0; $i < 1000; $i++) {
            $requete = new RequetePerso($serveur, ['page' => '2', 'tri' => 'nom']);
            $chemin = $requete->chemin();
            $requete->enTete('X-Token');
            $requete->query('page');
        }
        $duree = (hrtime(true) - $debut) / 1_000_000_000;

        self::assertSame('/articles/index', $chemin);
        self::assertLessThan(self::BUDGET_SECONDES, $duree, 'Construction de RequetePerso trop lente.');
    }

    public function testFakerResteRapide(): void
    {
        $faker = new FakerPerso('fr_FR', 42);
        $debut = hrtime(true);
        $nom = '';
        for ($i = 0; $i < 500; $i++) {
            $nom = $faker->name();
        }
        $duree = (hrtime(true) - $debut) / 1_000_000_000;

        self::assertNotSame('', $nom);
        self::assertLessThan(self::BUDGET_SECONDES, $duree, 'Génération FakerPerso trop lente.');
    }
}
