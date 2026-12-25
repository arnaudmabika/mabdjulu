<?php

declare(strict_types=1);

namespace Tests;

use App\AppLanguage;
use App\Extras\Services\Conteneur;
use App\Perso\Language;
use MabDJULU\ModuleKit\ErreurModule;
use MabDJULU\ModuleKit\Module;
use MabDJULU\ModuleKit\Registre;
use PHPUnit\Framework\TestCase;

/**
 * MabDJULU 1.3 : manifeste, registre, dictionnaire, vues, contrôleurs,
 * migrations et publication des assets des modules (kit v2).
 */
final class ModulesTest extends TestCase
{
    /** @var list<string> */
    private array $temporaires = [];

    protected function tearDown(): void
    {
        Registre::reinitialiser();
        Conteneur::reinitialiser();
        foreach ($this->temporaires as $dossier) {
            $this->supprimer($dossier);
        }
        $this->temporaires = [];
        parent::tearDown();
    }

    private function dossierModuleMessagerie(): string
    {
        return dirname(__DIR__) . '/modules/messagerie';
    }

    private function racineTemporaire(array $config): string
    {
        $racine = sys_get_temp_dir() . '/mabdjulu_modules_' . bin2hex(random_bytes(6));
        mkdir($racine . '/app', 0755, true);
        file_put_contents(
            $racine . '/app/Modules.php',
            '<?php return ' . var_export($config, true) . ';'
        );
        $this->temporaires[] = $racine;
        Registre::reinitialiser($racine);

        return $racine;
    }

    private function supprimer(string $dossier): void
    {
        if (!is_dir($dossier)) {
            return;
        }
        $elements = scandir($dossier);
        if ($elements === false) {
            return;
        }
        foreach ($elements as $element) {
            if ($element === '.' || $element === '..') {
                continue;
            }
            $chemin = $dossier . '/' . $element;
            if (is_dir($chemin)) {
                $this->supprimer($chemin);
            } else {
                unlink($chemin);
            }
        }
        rmdir($dossier);
    }

    private function moduleTemporaire(string $nom, array $dictionnaire, string $framework = '^1.3'): string
    {
        $dossier = sys_get_temp_dir() . '/mabdjulu_module_' . bin2hex(random_bytes(6));
        mkdir($dossier . '/views', 0755, true);
        file_put_contents($dossier . '/dictionnaire.php', '<?php return ' . var_export($dictionnaire, true) . ';');
        $composer = [
            'name' => 'mabdjulu/' . $nom,
            'version' => '2.0.0',
            'type' => 'mabdjulu-module',
            'extra' => [
                'mabdjulu' => [
                    'module' => [
                        'nom' => $nom,
                        'framework' => $framework,
                        'namespace' => 'MabDJULU\\Modules\\Test\\',
                        'controleurs' => [],
                        'vues' => 'views',
                        'dictionnaire' => 'dictionnaire.php',
                    ],
                ],
            ],
        ];
        file_put_contents($dossier . '/composer.json', json_encode($composer, JSON_THROW_ON_ERROR));
        $this->temporaires[] = $dossier;

        return $dossier;
    }

    public function testLeModuleMessagerieEstDecouvertAvecSonManifeste(): void
    {
        $this->racineTemporaire(['chemins' => [$this->dossierModuleMessagerie()]]);
        $registre = Registre::obtenir();
        $modules = $registre->modules();

        $this->assertArrayHasKey('messagerie', $modules);
        $this->assertSame('2.0.0', $modules['messagerie']->version);
        $this->assertSame('^1.3', $modules['messagerie']->frameworkRequis);
        $this->assertSame(
            'MabDJULU\\Modules\\Messagerie\\Controllers\\Messagerie',
            $registre->resoudreControleur('messagerie')
        );
        $this->assertSame([], $registre->controler());
    }

    public function testLeDictionnaireEstFusionneSansEcraserLApplication(): void
    {
        $this->racineTemporaire(['chemins' => [$this->dossierModuleMessagerie()]]);
        Conteneur::reinitialiser();
        $langue = new Language();
        $dictionnaire = $langue->dictionnaire();

        $this->assertSame(['Messagerie', 'Messaging'], $dictionnaire['messagerie_titre']);
        $this->assertSame(AppLanguage::TRADUCTIONS['accueil'], $dictionnaire['accueil']);
        foreach ($this->registreDictionnaire() as $cle => $traductions) {
            $this->assertStringStartsWith('messagerie_', $cle);
            $this->assertNotSame('', $traductions[0]);
            $this->assertNotSame('', $traductions[1]);
        }
    }

    /** @return array<string, list<string>> */
    private function registreDictionnaire(): array
    {
        return Registre::obtenir()->dictionnaire();
    }

    public function testUnModuleInvalideEstSignaleSansCasserLeRegistre(): void
    {
        $dossier = $this->moduleTemporaire('invalide', ['sans_prefixe' => ['FR', 'EN']]);
        $this->racineTemporaire(['chemins' => [$dossier]]);
        $registre = Registre::obtenir();

        $this->assertSame([], $registre->modules());
        $violations = $registre->controler();
        $this->assertNotEmpty($violations);
        $this->assertStringContainsString('invalide', $violations[0]);
    }

    public function testUnDictionnaireSansAnglaisEstRefuse(): void
    {
        $dossier = $this->moduleTemporaire('partiel', ['partiel_titre' => ['Titre']]);

        $this->expectException(ErreurModule::class);
        Module::depuisDossier($dossier, '1.3.0');
    }

    public function testUneVersionDeFrameworkTropRecenteEstRefusee(): void
    {
        $dossier = $this->moduleTemporaire('futur', ['futur_titre' => ['Titre', 'Title']], '^2.0');

        $this->expectException(ErreurModule::class);
        Module::depuisDossier($dossier, '1.3.0');
    }

    public function testContraintesDeVersionDuFramework(): void
    {
        $this->assertTrue(Module::compatible('^1.3', '1.3.0'));
        $this->assertFalse(Module::compatible('^1.3', '1.2.0'));
        $this->assertFalse(Module::compatible('^1.4', '1.3.0'));
        $this->assertFalse(Module::compatible('^2.0', '1.3.0'));
        $this->assertTrue(Module::compatible('>=1.3', '1.3.0'));
        $this->assertTrue(Module::compatible('1.3.*', '1.3.0'));
    }

    public function testVueMenuPermissionsEtMigrationsDuModule(): void
    {
        $this->racineTemporaire(['chemins' => [$this->dossierModuleMessagerie()]]);
        $registre = Registre::obtenir();

        $vue = $registre->resoudreVue('messagerie/index');
        $this->assertNotNull($vue);
        $this->assertStringEndsWith('index_vue.php', $vue);
        $this->assertNull($registre->resoudreVue('messagerie/../secret'));
        $this->assertNull($registre->resoudreVue('inconnu/index'));

        $menu = $registre->menu();
        $this->assertCount(1, $menu);
        $this->assertSame('messagerie/index', $menu[0]['route']);
        $this->assertSame('messagerie', $menu[0]['module']);
        $this->assertContains('messagerie_lire', $registre->permissions());
        $this->assertTrue($registre->accesNonAdmin('messagerie'));

        $migrations = $registre->migrations();
        $this->assertArrayHasKey('messagerie', $migrations);
        $this->assertSame('MabDJULU\\Modules\\Messagerie\\Migrations', $migrations['messagerie']['namespace']);
        $this->assertFileExists($migrations['messagerie']['chemin'] . '/CreateMessagesTable.php');
    }

    public function testLesAssetsSontPubliesDansPublicAssetsModules(): void
    {
        $racine = $this->racineTemporaire(['chemins' => [$this->dossierModuleMessagerie()]]);
        $registre = Registre::obtenir();

        $fichiers = $registre->publierAssets('messagerie', $racine);

        $this->assertGreaterThan(0, $fichiers);
        $this->assertFileExists($racine . '/public/assets/modules/messagerie/css/messagerie.css');
        $this->assertSame(
            ['assets/modules/messagerie/css/messagerie.css'],
            $registre->styles()
        );
    }

    public function testLaMigrationDuModuleCreeEtSupprimeLaTableMessages(): void
    {
        require_once dirname(__DIR__) . '/modules/messagerie/migrations/CreateMessagesTable.php';
        $pdo = new \PDO('sqlite::memory:');
        $migration = new \MabDJULU\Modules\Messagerie\Migrations\CreateMessagesTable('', $pdo);

        $migration->up();
        $table = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'messages'")->fetchColumn();
        $this->assertSame('messages', $table);

        $migration->down();
        $absente = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'messages'")->fetchColumn();
        $this->assertFalse($absente);
    }

    public function testUnModulePeutEtreDesactiveParConfiguration(): void
    {
        $this->racineTemporaire([
            'chemins' => [$this->dossierModuleMessagerie()],
            'desactiver' => ['messagerie'],
        ]);

        $this->assertSame([], Registre::obtenir()->modules());
    }
}
