<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\ErreursPerso;
use PHPUnit\Framework\TestCase;

/**
 * Tests du gestionnaire d'erreurs ErreursPerso, notamment saveErrors()
 * qui ne doit jamais lever d'exception (même sans fichier de log).
 */
final class ErreursPersoTest extends TestCase
{
    private string $fichierLog;
    private bool $existaitAvant;

    protected function setUp(): void
    {
        require_once dirname(__DIR__) . '/app/Perso/Configs.php';

        $this->fichierLog = DEFAUT_FICHIER_LOGS;
        $this->existaitAvant = is_file($this->fichierLog);

        $_SESSION['choix_bdd'] = 'compta_test';
        unset($_POST['Deconnexion']);
    }

    protected function tearDown(): void
    {
        unset($_SESSION['choix_bdd']);
        // On retire le fichier de log s'il a été créé par le test.
        if (!$this->existaitAvant && is_file($this->fichierLog)) {
            unlink($this->fichierLog);
        }
    }

    public function testSaveErrorsSansFichierDeLogNePlantePas(): void
    {
        // Le fichier de log n'existe pas (ou a été supprimé) : saveErrors
        // ne doit pas lever d'exception (unserialize(false) corrigé).
        if ($this->existaitAvant) {
            unlink($this->fichierLog);
        }

        ErreursPerso::saveErrors('Message de test');

        $this->assertFileExists($this->fichierLog);
        $contenu = file_get_contents($this->fichierLog);
        $this->assertIsString($contenu);
        // saveErrors enveloppe le message ({*** établissement ***}\n[ message ])
        $messages = array_column(unserialize($contenu), 'message');
        $this->assertNotEmpty($messages);
        $this->assertStringContainsString('Message de test', (string) $messages[0]);
    }

    public function testSaveErrorsNePlantePasSansSession(): void
    {
        unset($_SESSION['choix_bdd']);
        // Aucune écriture attendue, mais surtout aucune exception.
        ErreursPerso::saveErrors('Message ignoré');
        $this->addToAssertionCount(1);
    }

    public function testMotifsErreurTraduits(): void
    {
        unset($_SESSION['lang']);
        $html = ErreursPerso::Erreur('SQLSTATE duplicate entry', false);
        $this->assertStringContainsString('Impossible de dupliquer une écriture déjà enregistrée!', $html);

        $_SESSION['lang'] = 'en';
        $html = ErreursPerso::Erreur('SQLSTATE duplicate entry', false);
        $this->assertStringContainsString('Duplicate data already in database!', $html);

        $html = ErreursPerso::Erreur('Column cannot be null', false);
        $this->assertStringContainsString('Field incorrectly informed!', $html);
    }

    public function testMessagesParDefautTraduits(): void
    {
        $_SESSION['lang'] = 'en';
        $html = ErreursPerso::mab_succes2(null, null);
        $this->assertStringContainsString('Unknown or empty error!', $html);
        $this->assertStringContainsString('Notifications!', $html);

        $_SESSION['lang'] = 'fr';
        $html = ErreursPerso::mab_succes2(null, null);
        $this->assertStringContainsString('Erreur inconnue ou vide!', $html);
    }
}
