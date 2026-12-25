<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

/**
 * Audit automatisé de la couverture de tests du framework MabDJULU.
 *
 * Chaque composant de app/Perso/ doit être associé à un fichier de test qui
 * existe réellement. L'audit échoue (assertion) si un composant n'a pas de
 * test, sans émettre de warning PHPUnit : un composant volontairement non
 * testé doit être déclaré dans la liste d'exclusion.
 */
final class AuditCouvertureTest extends TestCase
{
    /**
     * Composants volontairement non testés en unitaire.
     *
     * @var list<string>
     */
    private const EXCLUS = [
        'Configs.php',              // bootstrap à effets de bord
        'Constantes.php',           // constantes chargées au bootstrap
        'index.html',               // protection de répertoire
        'EventDispatcher.php',      // dispatcheur d'événements (utilitaire)
    ];

    /**
     * Association composant → fichier de test.
     *
     * @return array<string, string>
     */
    private function getMappingComposants(): array
    {
        return [
            'RouteurPerso.php'                     => 'RouteurPersoTest.php',
            'FakerPerso.php'                       => 'FakerPersoTest.php',
            'MyQueryPerso3.php'                    => 'MyQueryPerso3Test.php',
            'SQLPerso.php'                         => 'SQLPersoTest.php',

            'Http/RequetePerso.php'                => 'RequetePersoTest.php',
            'Http/ReponsePerso.php'                => 'ReponsePersoTest.php',
            'Http/MiddlewareInterface.php'         => 'MiddlewarePipelineTest.php',
            'Http/MiddlewarePipeline.php'          => 'MiddlewarePipelineTest.php',
            'Http/SecurityHeadersMiddleware.php'   => 'MiddlewarePipelineTest.php',
            'Http/ThrottleMiddleware.php'          => 'ThrottleMiddlewareTest.php',
            'Http/CsrfMiddleware.php'              => 'CsrfMiddlewareTest.php',
            'Http/AuthMiddleware.php'              => 'AuthMiddlewareTest.php',
            'Http/CacheHeadersMiddleware.php'      => 'CacheHeadersMiddlewareTest.php',
            'Http/PdfService.php'                  => 'PdfServiceTest.php',

            'Http/DebugCollectorInterface.php'     => 'DebugToolbarTest.php',
            'Http/DebugToolbar.php'                => 'DebugToolbarTest.php',
            'Http/DebugToolbarCollector.php'       => 'DebugToolbarTest.php',
            'Http/DebugToolbarMiddleware.php'      => 'DebugToolbarTest.php',
            'Http/ConfigCollector.php'             => 'DebugToolbarTest.php',
            'Http/JsonExporterCollector.php'       => 'DebugToolbarTest.php',
            'Http/PerformanceCollector.php'        => 'DebugToolbarTest.php',
            'Http/Collectors/SummaryCollector.php'    => 'DebugToolbarTest.php',
            'Http/Collectors/SqlCollector.php'        => 'DebugToolbarTest.php',
            'Http/Collectors/VariablesCollector.php'  => 'DebugToolbarTest.php',
            'Http/Collectors/ModelsCollector.php'     => 'DebugToolbarTest.php',
            'Http/Collectors/PhpCollector.php'        => 'DebugToolbarTest.php',
            'Http/Collectors/RoutesCollector.php'     => 'DebugToolbarTest.php',
            'Http/Collectors/LogsCollector.php'       => 'DebugToolbarTest.php',
            'Http/Collectors/FilesCollector.php'      => 'DebugToolbarTest.php',
            'Http/views/debug_toolbar.php'            => 'DebugToolbarViewTest.php',

            'SessionManager.php'                   => 'SessionManagerTest.php',
            'ContexteExecution.php'                => 'ContexteExecutionTest.php',
            'ArretRequete.php'                     => 'ContexteExecutionTest.php',
            'SessionArrayAccess.php'               => 'SessionArrayAccessTest.php',
            'RolesPerso.php'                       => 'RolesPersoTest.php',
            'CryptagesPerso.php'                   => 'FileEncryptorTest.php',
            'CryptagesArchivesPerso.php'           => 'CryptagesArchivesPersoTest.php',
            'FileEncryptor.php'                    => 'FileEncryptorTest.php',

            'CachePerso.php'                       => 'CachePersoTest.php',
            'CollectionPerso.php'                  => 'CollectionPersoTest.php',
            'PaginationPerso.php'                  => 'PaginationPersoTest.php',

            'FormCreationPerso.php'                => 'FormCreationXssTest.php',
            'FormValidationPerso.php'              => 'FormValidationPersoLanguageTest.php',

            'LogsPerso.php'                        => 'LogsPersoTest.php',
            'LoggerInterface.php'                  => 'LogsPersoTest.php',
            'ErreursPerso.php'                     => 'ErreursPersoTest.php',

            'Communs.php'                          => 'CommunsEnvTest.php',
            'Language.php'                         => 'FormValidationPersoLanguageTest.php',
            'PostRequest.php'                      => 'PostRequestGetRequestTest.php',
            'GetRequest.php'                       => 'PostRequestGetRequestTest.php',

            'TraitsCommuns.php'                    => 'TraitsCommunsCleanTest.php',
            'TraitsPostsCommuns.php'               => 'TraitsCommunsCleanTest.php',

            'Database/Forge.php'                   => 'ForgeTest.php',
        ];
    }

    /**
     * Préfixes de dossiers de app/Perso/ dont les fichiers sont des
     * déclarations de schéma/données exécutées par le CLI `mabika`
     * (migrations, seeds, gabarits de scaffolding) : leur exécution est déjà
     * vérifiée de bout en bout par ForgeTest.
     *
     * @var list<string>
     */
    private const PREFIXES_COUVERTS_PAR_FORGE = [
        'Database/Copies/',
        'Database/Migrations/',
        'Database/Seeds/',
    ];

    /**
     * Liste récursive des composants PHP de app/Perso/ (hors templates).
     *
     * @return list<string>
     */
    private function getComposants(): array
    {
        $racine = dirname(__DIR__) . '/app/Perso/';
        $composants = [];

        $iterateur = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($racine, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterateur as $fichier) {
            if (!$fichier->isFile() || $fichier->getExtension() !== 'php') {
                continue;
            }
            $chemin = str_replace('\\', '/', $fichier->getRealPath());
            if (str_contains($chemin, '/templates/') || str_contains($chemin, '/Views/')) {
                continue;
            }
            $composants[] = str_replace(str_replace('\\', '/', $racine), '', $chemin);
        }

        sort($composants);
        return $composants;
    }

    public function testChaqueComposantEstCouvert(): void
    {
        $mapping = $this->getMappingComposants();
        $manquants = [];

        foreach ($this->getComposants() as $composant) {
            if (in_array($composant, self::EXCLUS, true)) {
                continue;
            }

            if ($this->estCouvertParForge($composant)) {
                continue;
            }

            $test = $mapping[$composant] ?? null;
            if ($test === null) {
                $manquants[] = "$composant (aucun test déclaré)";
                continue;
            }
            if (!is_file(dirname(__DIR__) . '/tests/' . $test)) {
                $manquants[] = "$composant → $test (fichier absent)";
            }
        }

        $this->assertSame([], $manquants, "Composants non couverts :\n" . implode("\n", $manquants));
    }

    /**
     * Indique si le composant fait partie des déclarations de schéma/données
     * exécutées par le CLI et couvertes globalement par ForgeTest.
     */
    private function estCouvertParForge(string $composant): bool
    {
        foreach (self::PREFIXES_COUVERTS_PAR_FORGE as $prefixe) {
            if (str_starts_with($composant, $prefixe)) {
                return true;
            }
        }

        return false;
    }

    public function testLesFichiersDeTestReferencesExist(): void
    {
        foreach ($this->getMappingComposants() as $composant => $test) {
            $this->assertFileExists(
                dirname(__DIR__) . '/tests/' . $test,
                "Test manquant pour $composant : $test"
            );
        }
    }
}
