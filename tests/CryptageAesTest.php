<?php

declare(strict_types=1);

namespace Tests;

use App\Extras\Security\CryptageAes;
use PHPUnit\Framework\TestCase;

/**
 * Chiffrement applicatif AES-256-GCM des colonnes sensibles.
 */
final class CryptageAesTest extends TestCase
{
    /** @var array<string, string|false> */
    private array $envAvant = [];

    protected function setUp(): void
    {
        defined('CRYPTAGE_BDD') || define('CRYPTAGE_BDD', true);

        foreach (['DB_CRYPT_KEY', 'DB_CRYPT_KEY_OLD', 'APP_ENV'] as $cle) {
            $this->envAvant[$cle] = getenv($cle);
        }

        $this->definirEnv('APP_ENV', 'development');
        $this->definirEnv('DB_CRYPT_KEY', 'cle-de-test-aes');
        putenv('DB_CRYPT_KEY_OLD');
        unset($_ENV['DB_CRYPT_KEY_OLD']);
        CryptageAes::instance()->reinitialiser();
    }

    protected function tearDown(): void
    {
        foreach ($this->envAvant as $cle => $valeur) {
            if ($valeur === false) {
                putenv($cle);
                unset($_ENV[$cle]);
            } else {
                $this->definirEnv($cle, $valeur);
            }
        }
        CryptageAes::instance()->reinitialiser();
    }

    private function definirEnv(string $cle, string $valeur): void
    {
        putenv($cle . '=' . $valeur);
        $_ENV[$cle] = $valeur;
    }

    public function testAllerRetour(): void
    {
        $chiffre = CryptageAes::instance()->crypter('donnée sensible');

        $this->assertNotSame('donnée sensible', $chiffre);
        $this->assertTrue(CryptageAes::instance()->estChiffre($chiffre));
        $this->assertSame('donnée sensible', CryptageAes::instance()->decrypter($chiffre));
    }

    public function testUneValeurNonChiffreeEstRetourneeTelleQuelle(): void
    {
        $this->assertSame('texte brut', CryptageAes::instance()->decrypter('texte brut'));
        $this->assertFalse(CryptageAes::instance()->estChiffre('texte brut'));
    }

    public function testRotationDeCle(): void
    {
        $ancienneCle = 'ancienne-cle';
        $this->definirEnv('DB_CRYPT_KEY', $ancienneCle);
        CryptageAes::instance()->reinitialiser();
        $chiffre = CryptageAes::instance()->crypter('secret');

        // Nouvelle clé courante, ancienne conservée pour le déchiffrement.
        $this->definirEnv('DB_CRYPT_KEY', 'nouvelle-cle');
        $this->definirEnv('DB_CRYPT_KEY_OLD', $ancienneCle);
        CryptageAes::instance()->reinitialiser();

        $this->assertSame('secret', CryptageAes::instance()->decrypter($chiffre));

        $rechiffre = CryptageAes::instance()->rechiffrer($chiffre);
        $this->assertTrue(CryptageAes::instance()->estChiffre($rechiffre));

        // L'ancienne clé n'est plus nécessaire.
        putenv('DB_CRYPT_KEY_OLD');
        unset($_ENV['DB_CRYPT_KEY_OLD']);
        CryptageAes::instance()->reinitialiser();

        $this->assertSame('secret', CryptageAes::instance()->decrypter($rechiffre));
    }
}
