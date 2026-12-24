<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\FileEncryptor;
use PHPUnit\Framework\TestCase;

/**
 * Tests FileEncryptor.
 *
 * Régression P0 : la classe utilisait les constantes ENCRYPTION_KEY_FILE et
 * ENCRYPTION_METHOD jamais définies → Error fatale à l'instanciation.
 * Les constantes sont définies ici AVANT le chargement de la classe pour
 * isoler la clé dans un dossier temporaire (le fichier de la classe ne les
 * définit que si elles n'existent pas déjà).
 */
final class FileEncryptorTest extends TestCase
{
    private static string $dossierTest = '';

    protected function setUp(): void
    {
        if (!defined('ENCRYPTION_KEY_FILE') || !defined('ENCRYPTION_METHOD')) {
            self::$dossierTest = sys_get_temp_dir() . '/mabdjulu_fileenc_test/';
            if (!is_dir(self::$dossierTest)) {
                mkdir(self::$dossierTest, 0755, true);
            }
            define('ENCRYPTION_KEY_FILE', self::$dossierTest . 'cle.php');
            define('ENCRYPTION_METHOD', 'AES-256-CBC');
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$dossierTest !== '') {
            foreach (glob(self::$dossierTest . '*') ?: [] as $f) {
                unlink($f);
            }
            rmdir(self::$dossierTest);
        }
    }

    public function testInstanciationNeLancePlusDeFatal(): void
    {
        $objet = new FileEncryptor();

        $this->assertInstanceOf(FileEncryptor::class, $objet);
    }

    public function testCleGenereeEtEnregistree(): void
    {
        new FileEncryptor();

        $this->assertFileExists(ENCRYPTION_KEY_FILE);
        $this->assertStringStartsWith('<?php', (string) file_get_contents(ENCRYPTION_KEY_FILE));
    }

    public function testSingleton(): void
    {
        $a = FileEncryptor::getInstance();
        $b = FileEncryptor::getInstance();

        $this->assertSame($a, $b);
    }

    public function testChiffrementDechiffrementAllerRetour(): void
    {
        $objet = new FileEncryptor();
        $secret = 'Note comptable confidentielle — 2026';

        $chiffre = $objet->encryptData($secret);
        $this->assertNotSame($secret, $chiffre);

        $this->assertSame($secret, $objet->decryptData($chiffre));
    }

    public function testChiffrementsNonDeterministes(): void
    {
        $objet = new FileEncryptor();

        $a = $objet->encryptData('meme donnee');
        $b = $objet->encryptData('meme donnee');

        // IV aléatoire : deux chiffrements identiques ne le sont jamais.
        $this->assertNotSame($a, $b);
    }

    public function testDecryptDonneesInviteesNeLancePasDeTypeError(): void
    {
        $objet = new FileEncryptor();

        // base64_decode(false) était passé à substr() → TypeError.
        $this->assertSame('', $objet->decryptData('pas du base64 valide !!!'));
    }

    public function testChiffrementFichierAllerRetour(): void
    {
        $objet = new FileEncryptor();
        $source = self::$dossierTest . 'source.txt';
        $chiffre = self::$dossierTest . 'chiffre.bin';
        $retour = self::$dossierTest . 'retour.txt';
        file_put_contents($source, 'contenu du fichier source');

        $this->assertTrue($objet->encryptFile($source, $chiffre));
        $this->assertTrue($objet->decryptFile($chiffre, $retour));

        $this->assertSame('contenu du fichier source', (string) file_get_contents($retour));
        $this->assertNotSame(
            'contenu du fichier source',
            (string) file_get_contents($chiffre)
        );
    }
}