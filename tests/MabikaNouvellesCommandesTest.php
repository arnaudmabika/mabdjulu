<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

final class MabikaNouvellesCommandesTest extends TestCase
{
    private function execCli(string $arguments): array
    {
        $racine = dirname(__DIR__);
        $commande = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($racine . '/mabika') . ' ' . $arguments . ' 2>&1';
        exec($commande, $sortie, $code);
        return [$code, implode("\n", $sortie)];
    }

    public function testDoctorReussit(): void
    {
        [$code, $texte] = $this->execCli('doctor');
        $this->assertSame(0, $code, $texte);
        $this->assertStringContainsString('Tout est prêt', $texte);
    }

    public function testServeRefuseUneAdresseInvalide(): void
    {
        [$code, $texte] = $this->execCli('serve adresse-invalide');
        $this->assertSame(1, $code, $texte);
        $this->assertStringContainsString('Adresse invalide', $texte);
    }

    public function testHelpMentionneServe(): void
    {
        [$code, $texte] = $this->execCli('help');
        $this->assertSame(0, $code, $texte);
        $this->assertStringContainsString('php mabika serve', $texte);
    }

    public function testDbRestoreSansArgumentListe(): void
    {
        [$code, $texte] = $this->execCli('db:restore');
        $this->assertSame(0, $code, $texte);
    }

    public function testCreateModuleGenereUnScaffold(): void
    {
        $racine = dirname(__DIR__);
        $nom = 'testcli' . uniqid();
        [$code, $texte] = $this->execCli('create module:' . $nom);
        $this->assertSame(0, $code, $texte);
        $this->assertStringContainsString('Module scaffold', $texte);

        $dossier = $racine . '/modules/' . $nom;
        $this->assertDirectoryExists($dossier);
        $this->assertFileExists($dossier . '/composer.json');
        $this->assertFileExists($dossier . '/src/Controllers/' . ucfirst($nom) . '.php');
        $this->assertDirectoryExists($dossier . '/src/Models');
        $this->assertFileExists($dossier . '/views/index.php');
        $this->assertFileExists($dossier . '/dictionnaire.php');

        // nettoyage
        $this->supprimerDossier($dossier);
        $this->assertDirectoryDoesNotExist($dossier);
    }

    public function testModuleSearchSexecute(): void
    {
        [$code, $texte] = $this->execCli('module:search');
        // la commande ne doit pas planter (réseau ou non)
        $this->assertContains($code, [0, 1], $texte);
        $this->assertNotSame('', trim($texte));
    }

    public function testResetSupprimeEtReinitialise(): void
    {
        $racine = dirname(__DIR__);
        $db = $racine . '/writable/tmp/MABDJULU/mabdjulu.db';
        $backup = sys_get_temp_dir() . '/mabreset_backup_' . uniqid() . '.db';

        // sauvegarde préventive
        if (is_file($db)) {
            copy($db, $backup);
        }

        try {
            [$code, $texte] = $this->execCli('reset');
            $this->assertSame(0, $code, $texte);
            $this->assertStringContainsString('Base réinitialisée', $texte);
            $this->assertFileExists($db, $texte);
        } finally {
            // restauration de la base d'origine
            if (is_file($backup)) {
                $this->execCli('db:restore ' . escapeshellarg($backup));
                @unlink($backup);
            }
        }
    }

    public function testDbRestoreDepuisSauvegarde(): void
    {
        $racine = dirname(__DIR__);
        $db = $racine . '/writable/tmp/MABDJULU/mabdjulu.db';
        $backupDir = sys_get_temp_dir() . '/mabbackup_' . uniqid();
        mkdir($backupDir, 0755, true);

        [$codeB, $texteB] = $this->execCli('db:backup ' . escapeshellarg($backupDir));
        $this->assertSame(0, $codeB, $texteB);

        $fichiers = glob($backupDir . '/*.db') ?: [];
        // la sauvegarde peut être dans un sous-dossier daté
        if ($fichiers === []) {
            foreach (glob($backupDir . '/*/*.db') ?: [] as $f) {
                $fichiers[] = $f;
            }
        }
        $this->assertNotEmpty($fichiers, 'aucune sauvegarde produite');

        [$codeR, $texteR] = $this->execCli('db:restore ' . escapeshellarg($fichiers[0]));
        $this->assertSame(0, $codeR, $texteR);
        $this->assertStringContainsString('Base restaurée', $texteR);

        $this->supprimerDossier($backupDir);
    }

    private function supprimerDossier(string $dossier): void
    {
        if (!is_dir($dossier)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dossier, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $fichier) {
            if ($fichier->isDir()) {
                @rmdir($fichier->getRealPath());
            } else {
                @unlink($fichier->getRealPath());
            }
        }
        @rmdir($dossier);
    }
}
