<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\Http\RequetePerso;
use App\Perso\Http\ReponsePerso;
use App\Perso\Http\ThrottleMiddleware;
use PHPUnit\Framework\TestCase;

/**
 * Tests du limiteur de débit ThrottleMiddleware.
 *
 * Couvre la fenêtre glissante (compteur remis à zéro après expiration), le
 * court-circuit 429 avec Retry-After, l'isolation par adresse IP et
 * l'écriture sous verrou exclusif (pas de perte d'incrément).
 */
final class ThrottleMiddlewareTest extends TestCase
{
    private string $repertoire;

    protected function setUp(): void
    {
        $this->repertoire = sys_get_temp_dir() . '/mabdjulu_throttle_test_' . bin2hex(random_bytes(4)) . '/';
    }

    protected function tearDown(): void
    {
        if (!is_dir($this->repertoire)) {
            return;
        }

        foreach (glob($this->repertoire . '*') ?: [] as $fichier) {
            if (is_file($fichier)) {
                @unlink($fichier);
            }
        }

        @rmdir($this->repertoire);
    }

    private function requete(string $ip): RequetePerso
    {
        return new RequetePerso([
            'REQUEST_URI'    => '/login/index',
            'REQUEST_METHOD' => 'POST',
            'REMOTE_ADDR'    => $ip,
        ]);
    }

    /**
     * @return array{appele: bool, reponse: ReponsePerso}
     */
    private function executer(ThrottleMiddleware $middleware, string $ip): array
    {
        $reponse = new ReponsePerso();
        $appele = false;
        $_SERVER['REMOTE_ADDR'] = $ip;

        $middleware->handle($this->requete($ip), $reponse, static function () use (&$appele): void {
            $appele = true;
        });

        return ['appele' => $appele, 'reponse' => $reponse];
    }

    public function testLesRequetesSousLaLimitePassent(): void
    {
        $middleware = new ThrottleMiddleware(3, 60, $this->repertoire);

        for ($i = 1; $i <= 3; $i++) {
            $resultat = $this->executer($middleware, '198.51.100.10');
            $this->assertTrue($resultat['appele'], "requête {$i}");
            $this->assertNotSame(429, $resultat['reponse']->codeStatut());
        }
    }

    public function testAuDelaDeLaLimiteLaReponseEst429AvecRetryAfter(): void
    {
        $middleware = new ThrottleMiddleware(2, 60, $this->repertoire);

        $this->executer($middleware, '198.51.100.11');
        $this->executer($middleware, '198.51.100.11');
        $resultat = $this->executer($middleware, '198.51.100.11');

        $this->assertFalse($resultat['appele']);
        $this->assertSame(429, $resultat['reponse']->codeStatut());
        $this->assertSame('60', $resultat['reponse']->enTetetes()['Retry-After'] ?? null);
    }

    public function testLeCompteurEstIsoleParAdresseIp(): void
    {
        $middleware = new ThrottleMiddleware(1, 60, $this->repertoire);

        $this->assertTrue($this->executer($middleware, '198.51.100.12')['appele']);
        $this->assertFalse($this->executer($middleware, '198.51.100.12')['appele']);
        // Une autre IP dispose de sa propre fenêtre.
        $this->assertTrue($this->executer($middleware, '203.0.113.7')['appele']);
    }

    public function testLaFenetreExpireeRemetLeCompteurAZero(): void
    {
        $middleware = new ThrottleMiddleware(1, 1, $this->repertoire);

        $this->assertTrue($this->executer($middleware, '198.51.100.13')['appele']);
        $this->assertFalse($this->executer($middleware, '198.51.100.13')['appele']);

        // Fichier de compteur antidaté : la fenêtre est considérée expirée.
        foreach (glob($this->repertoire . '*.cache') ?: [] as $fichier) {
            file_put_contents($fichier, (string) json_encode(['debut' => time() - 120, 'compteur' => 50]));
        }

        $this->assertTrue($this->executer($middleware, '198.51.100.13')['appele']);
    }

    public function testLesIncrementsSontEcritsSousVerrou(): void
    {
        $middleware = new ThrottleMiddleware(500, 60, $this->repertoire);
        $ip = '192.0.2.55';
        $fichier = $this->repertoire . md5($ip) . '.cache';

        for ($i = 0; $i < 50; $i++) {
            $this->executer($middleware, $ip);
        }

        // Un incrément perdu laisserait un compteur inférieur à 50.
        $donnees = json_decode((string) file_get_contents($fichier), true);
        $this->assertIsArray($donnees);
        $this->assertSame(50, $donnees['compteur']);

        $middleware->reinitialiser($ip);
        $this->assertFileDoesNotExist($fichier);
    }

    public function testRepertoireNonInscriptibleNeBloquePasLeSite(): void
    {
        // Chemin inexistant et non créable (sous un fichier) : fopen échoue.
        $fichier = $this->repertoire . 'obstacle';
        mkdir($this->repertoire, 0775, true);
        file_put_contents($fichier, 'x');

        $middleware = new ThrottleMiddleware(1, 60, $fichier . '/sous/');
        $resultat = $this->executer($middleware, '192.0.2.99');

        $this->assertTrue($resultat['appele']);
    }
}
