<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\CachePerso;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionProperty;

/**
 * Tests P2-2 : optimisations du cache fichier CachePerso.
 *  1. set() ne réécrit plus l'index sur disque à chaque appel (écriture
 *     différée via persistIndex()) ;
 *  2. les valeurs falsy (0, false, '', []) sont des valeurs de cache
 *     valides et restituées telles quelles ;
 *  3. rebuildIndex() récupère la clé ORIGINALE depuis le payload (le nom
 *     de fichier n'est qu'un hash md5 impossible à « dé-hasher »).
 */
final class CachePersoOptimisationsTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/mabcache_opti_' . uniqid();
    }

    protected function tearDown(): void
    {
        foreach (glob($this->tempDir . '/user-cache-*/*') ?: [] as $file) {
            @unlink($file);
        }
        foreach (glob($this->tempDir . '/user-cache-*') ?: [] as $dir) {
            @rmdir($dir);
        }
    }

    private function cache(?int $userId = null, int $ttl = 3600): CachePerso
    {
        return new CachePerso($userId, $this->tempDir, $ttl);
    }

    public function testSetNecritPasLIndexImmediatement(): void
    {
        $cache = $this->cache();
        $cache->set('a', 1, ['articles']);
        $cache->set('b', 2, ['articles']);
        $cache->set('c', 3, ['users']);

        // Aucune écriture disque de l'index tant que rien ne le nécessite.
        $indexFile = $this->tempDir . '/user-cache-guest/cache_index.json';
        $this->assertFileDoesNotExist($indexFile);
    }

    public function testPersistIndexEcritSurDisque(): void
    {
        $cache = $this->cache();
        $cache->set('a', 1, ['articles']);
        $indexFile = $this->tempDir . '/user-cache-guest/cache_index.json';
        $this->assertFileDoesNotExist($indexFile);

        // delete() déclenche la persistance (invalidation réelle requise).
        $cache->delete('a');
        $this->assertFileExists($indexFile);
    }

    public function testRebuildIndexRetrouveLesClesOriginales(): void
    {
        $cache = $this->cache();
        $cache->set('page_accueil', 'x', ['articles', 'users']);
        $cache->set('page_produits', 'y', ['articles']);

        // L'index en mémoire est bon : invalidation directe fonctionne.
        $this->assertSame(2, $cache->invalidateTags(['articles']));

        // Après rebuildIndex (GC), les clés ORIGINALES doivent être retrouvées
        // depuis le payload — sinon l'invalidation par tags échoue.
        $refl = new ReflectionMethod(CachePerso::class, 'rebuildIndex');
        $refl->invoke($cache);

        $cache->set('page_articles', 'z', ['articles']);
        $this->assertSame(1, $cache->invalidateTags(['articles']));
        $this->assertNull($cache->get('page_articles'));
    }

    public function testValeursFalsySontDesCachesValides(): void
    {
        $cache = $this->cache();

        $cache->set('zero', 0);
        $cache->set('faux', false);
        $cache->set('vide', '');
        $cache->set('liste_vide', []);

        $this->assertSame(0, $cache->get('zero'));
        $this->assertFalse($cache->get('faux'));
        $this->assertSame('', $cache->get('vide'));
        $this->assertIsArray($cache->get('liste_vide'));
        $this->assertSame([], $cache->get('liste_vide'));
        // La valeur falsy est restituée, PAS le défaut.
        $this->assertSame(0, $cache->get('zero', 99));
        $this->assertSame('', $cache->get('vide', 'defaut'));
    }

    public function testGarbageCollectorReconstruitUnIndexUtilisable(): void
    {
        $cache = $this->cache();
        $cache->set('k1', 'a', ['sport']);
        $cache->set('expire', 'b', ['sport'], -1);

        $this->assertSame(1, $cache->garbageCollector()); // expire supprimé

        // L'index reconstruit contient toujours la clé k1 → invalidation possible.
        $index = json_decode((string) file_get_contents(
            $this->tempDir . '/user-cache-guest/cache_index.json'
        ), true) ?? [];

        $this->assertSame(['k1'], $index['sport'] ?? null);
        $this->assertSame(1, $cache->invalidateTags(['sport']));
    }
}