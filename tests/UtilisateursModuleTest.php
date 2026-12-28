<?php

declare(strict_types=1);

namespace Tests;

use MabDJULU\ModuleKit\Module;
use MabDJULU\ModuleKit\Registre;
use PHPUnit\Framework\TestCase;

final class UtilisateursModuleTest extends TestCase
{
    private ?string $moduleDir = null;

    protected function setUp(): void
    {
        $dir = getenv('MABDJULU_MODULE_UTILISATEURS_DIR') ?: __DIR__ . '/Fixtures/modules/utilisateurs';
        if (!is_dir($dir)) {
            $this->markTestSkipped('Module utilisateurs introuvable : ' . $dir);
        }
        $this->moduleDir = $dir;
        Registre::reinitialiser();
    }

    protected function tearDown(): void
    {
        Registre::reinitialiser();
        parent::tearDown();
    }

    public function testDecouverte(): void
    {
        $module = Module::depuisDossier($this->moduleDir, Registre::versionFramework());
        $this->assertSame('utilisateurs', $module->nom);
        $this->assertSame('1.0.0', $module->version);
        $this->assertSame('^1.3', $module->frameworkRequis);
        $this->assertArrayHasKey('utilisateurs', $module->controleurs);
    }

    public function testRegistreDecouvreLeModule(): void
    {
        $racine = sys_get_temp_dir() . '/mabdjulu_utilisateurs_' . bin2hex(random_bytes(4));
        mkdir($racine . '/app', 0755, true);
        file_put_contents($racine . '/app/Modules.php', '<?php return ' . var_export(['chemins' => [$this->moduleDir], 'desactiver' => []], true) . ';');
        Registre::reinitialiser($racine);

        $modules = Registre::obtenir()->modules();
        $this->assertArrayHasKey('utilisateurs', $modules);

        // nettoyage
        $this->supprimer($racine);
    }

    public function testPrefixesDictionnaire(): void
    {
        $module = Module::depuisDossier($this->moduleDir, Registre::versionFramework());
        $dictionnaire = Module::lireDictionnaire($module->fichierDictionnaire, $module->nom);
        $this->assertNotEmpty($dictionnaire);
        foreach ($dictionnaire as $cle => $traductions) {
            $this->assertStringStartsWith('utilisateurs_', $cle);
            $this->assertArrayHasKey(0, $traductions);
            $this->assertArrayHasKey(1, $traductions);
            $this->assertNotSame('', trim((string) $traductions[0]));
            $this->assertNotSame('', trim((string) $traductions[1]));
        }
    }

    public function testVuesEtAssets(): void
    {
        $module = Module::depuisDossier($this->moduleDir, Registre::versionFramework());
        $this->assertNotNull($module->dossierVues);
        $this->assertFileExists($module->dossierVues . '/index_vue.php');
        $this->assertNotNull($module->dossierAssets);
        foreach ($module->styles as $style) {
            $this->assertFileExists($module->dossierAssets . '/' . $style);
        }
    }

    public function testMigrations(): void
    {
        $module = Module::depuisDossier($this->moduleDir, Registre::versionFramework());
        $this->assertNotNull($module->dossierMigrations);
        $fichiers = glob($module->dossierMigrations . '/*.php') ?: [];
        $this->assertNotEmpty($fichiers);
        foreach ($fichiers as $fichier) {
            require_once $fichier;
        }
        $classe = $module->namespaceMigrations . '\\CreateUtilisateursAuditTable';
        $this->assertTrue(class_exists($classe));
    }

    private function supprimer(string $dossier): void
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
