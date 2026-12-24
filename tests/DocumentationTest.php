<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

/**
 * La documentation livrée est vérifiée : fichiers présents et liens locaux valides.
 */
final class DocumentationTest extends TestCase
{
    public function testLesGuidesExistent(): void
    {
        $racine = dirname(__DIR__);
        foreach (['docs/DEMARRAGE.md', 'docs/ARCHITECTURE.md', 'docs/ADR.md', 'examples/application-metier/README.md'] as $fichier) {
            $this->assertFileExists($racine . '/' . $fichier);
        }
    }

    public function testLesLiensLocauxDeLaDocumentationExistent(): void
    {
        $racine = dirname(__DIR__);
        $fichiers = array_merge(
            [$racine . '/README.md'],
            glob($racine . '/docs/*.md') ?: []
        );

        foreach ($fichiers as $fichier) {
            $contenu = (string) file_get_contents($fichier);
            if (!preg_match_all('/\[[^\]]+\]\(([^)]+)\)/', $contenu, $correspondances)) {
                continue;
            }
            foreach ($correspondances[1] as $lien) {
                if (str_starts_with($lien, 'http://') || str_starts_with($lien, 'https://') || str_starts_with($lien, '#')) {
                    continue;
                }
                $cible = dirname($fichier) . '/' . explode('#', $lien)[0];
                $this->assertFileExists($cible, "Lien cassé dans $fichier : $lien");
            }
        }
    }

    public function testLArchitectureDocumenteLesContratsTransverses(): void
    {
        $architecture = (string) file_get_contents(dirname(__DIR__) . '/docs/ARCHITECTURE.md');

        foreach ([
            'TranslatorInterface', 'CacheInterface', 'AuthInterface',
            'RateLimiterInterface', 'LoggerInterface', 'StorageInterface',
            'DatabaseInterface', 'RuntimeContext',
        ] as $terme) {
            $this->assertStringContainsString($terme, $architecture);
        }
    }
}
