<?php

declare(strict_types=1);

namespace Tests;

use App\Controllers\Login;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * Blocage temporaire des tentatives de connexion (Login).
 *
 * Le compteur d'échecs est tenu par IP + identifiant, il n'est donc plus
 * remis à zéro en effaçant ses cookies. Après BLOQUAGE_SEUIL échecs
 * consécutifs, la connexion est refusée avant même de vérifier le mot de
 * passe, jusqu'à expiration de la fenêtre.
 */
final class LoginBlocageTentativesTest extends TestCase
{
    protected function setUp(): void
    {
        require_once dirname(__DIR__) . '/app/Perso/Configs.php';
        session()->clear();
        $_SERVER['REMOTE_ADDR'] = '203.0.113.42';
        $_POST = ['emailUser' => 'Test@Exemple.MG'];
    }

    protected function tearDown(): void
    {
        session()->delete('failed_attempts');
        $_POST = [];
        unset($_SERVER['REMOTE_ADDR']);
    }

    /**
     * Appelle une méthode privée de Login sans passer par le routage.
     *
     * @param Login $login  Instance (le constructeur ne touche pas la base).
     * @param array<mixed> $arguments Arguments de la méthode.
     */
    private function appeler(Login $login, string $methode, array $arguments = []): mixed
    {
        return (new ReflectionMethod($login, $methode))->invokeArgs($login, $arguments);
    }

    private function login(): Login
    {
        return new Login();
    }

    public function testLeCompteurEstPartageParIpEtIdentifiant(): void
    {
        $login = $this->login();

        // Même identifiant écrit différemment = même compteur (normalisation).
        $_POST['emailUser'] = 'Test@Exemple.MG';
        $cle1 = $this->appeler($login, 'cleTentatives');
        $_POST['emailUser'] = '  test@exemple.mg ';
        $cle2 = $this->appeler($login, 'cleTentatives');

        $this->assertSame($cle1, $cle2);
        $this->assertStringStartsWith('203.0.113.42|', (string) $cle1);

        // Une autre IP ou un autre identifiant ouvrent un compteur distinct.
        $_POST['emailUser'] = 'autre@exemple.mg';
        $this->assertNotSame($cle1, $this->appeler($login, 'cleTentatives'));
        $_SERVER['REMOTE_ADDR'] = '198.51.100.7';
        $_POST['emailUser'] = 'Test@Exemple.MG';
        $this->assertNotSame($cle1, $this->appeler($login, 'cleTentatives'));
    }

    public function testAucunBlocageAvantLeSeuil(): void
    {
        $login = $this->login();

        for ($i = 1; $i < 6; $i++) {
            $this->appeler($login, 'recordFailedAttempt', ['mot de passe invalide', 'passwordUser']);
            $this->assertFalse($this->appeler($login, 'estBloque', ['passwordUser']), "échec {$i}");
        }
    }

    public function testBlocageApresLeSeuilPuisExpiration(): void
    {
        $login = $this->login();

        for ($i = 0; $i < 6; $i++) {
            $this->appeler($login, 'recordFailedAttempt', ['mot de passe invalide', 'passwordUser']);
        }

        $this->assertTrue($this->appeler($login, 'estBloque', ['passwordUser']));

        // Un autre identifiant depuis la même IP reste autorisé : le blocage
        // vise le compte ciblé, pas tout le réseau.
        $_POST['emailUser'] = 'autre@exemple.mg';
        $this->assertFalse($this->appeler($login, 'estBloque', ['passwordUser']));

        // Expiration de la fenêtre de blocage.
        $_POST['emailUser'] = 'Test@Exemple.MG';
        $registre = session()->get('failed_attempts', []);
        foreach ($registre as $jour => $entrees) {
            foreach ($entrees as $cle => $entree) {
                $entrees[$cle]['jusqu'] = time() - 1;
            }
            $registre[$jour] = $entrees;
        }
        session()->set('failed_attempts', $registre);

        $this->assertFalse($this->appeler($login, 'estBloque', ['passwordUser']));
    }

    public function testUneConnexionReussieReinitialiseLeCompteur(): void
    {
        $login = $this->login();

        $this->appeler($login, 'recordFailedAttempt', ['mot de passe invalide', 'passwordUser']);
        $this->appeler($login, 'recordFailedAttempt', ['mot de passe invalide', 'passwordUser']);
        $this->appeler($login, 'clearFailedAttempts');

        $this->assertSame([], (array) (session()->get('failed_attempts', [])[date('Y-m-d')] ?? []));
        $this->assertFalse($this->appeler($login, 'estBloque', ['passwordUser']));
    }

    public function testLeRegistreNeConserveQueLeJourCourant(): void
    {
        session()->set('failed_attempts', ['2000-01-01' => ['1.2.3.4|x' => ['nb' => 9, 'jusqu' => 0]]]);
        $login = $this->login();

        $this->appeler($login, 'recordFailedAttempt', ['mot de passe invalide', 'passwordUser']);

        $registre = (array) session()->get('failed_attempts', []);
        $this->assertSame([date('Y-m-d')], array_keys($registre));
        $this->assertArrayHasKey('203.0.113.42|test@exemple.mg', $registre[date('Y-m-d')]);
    }
}
