<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\CachePerso;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

/**
 * Tests unitaires du cache fichier CachePerso (répertoire temporaire isolé).
 */
final class CachePersoTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/mabcache_test_' . uniqid();
    }

    protected function tearDown(): void
    {
        foreach (glob($this->tempDir . '/user_cache_*/*') ?: [] as $file) {
            @unlink($file);
        }
        foreach (glob($this->tempDir . '/user_cache_*') ?: [] as $dir) {
            @rmdir($dir);
        }
    }

    private function cache(?int $userId = null, int $ttl = 3600): CachePerso
    {
        return new CachePerso($userId, $this->tempDir, $ttl);
    }

    public function testSetEtGet(): void
    {
        $cache = $this->cache();

        $this->assertTrue($cache->set('cle', 'valeur'));
        $this->assertSame('valeur', $cache->get('cle'));
    }

    public function testGetAbsentRetourneDefaut(): void
    {
        $cache = $this->cache();
        $this->assertNull($cache->get('inexistant'));
        $this->assertSame('defaut', $cache->get('inexistant', 'defaut'));
    }

    public function testTypesDeDonnees(): void
    {
        $cache = $this->cache();

        $cache->set('tableau', ['a' => 1, 'b' => 2]);
        $cache->set('objet', (object) ['nom' => 'Dupont']);
        $cache->set('entier', 42);

        $this->assertSame(['a' => 1, 'b' => 2], $cache->get('tableau'));
        $this->assertSame('Dupont', $cache->get('objet')->nom);
        $this->assertSame(42, $cache->get('entier'));
    }

    public function testExpiration(): void
    {
        $cache = $this->cache();
        $cache->set('cle', 'valeur', [], -1); // TTL négatif : expire immédiatement

        $this->assertNull($cache->get('cle'));
    }

    public function testDelete(): void
    {
        $cache = $this->cache();
        $cache->set('cle', 'valeur');
        $this->assertSame('valeur', $cache->get('cle'));

        $this->assertTrue($cache->delete('cle'));
        $this->assertNull($cache->get('cle'));
    }

    public function testRememberCalculePuisReutilise(): void
    {
        $cache = $this->cache();
        $appels = 0;
        $callback = function () use (&$appels): array {
            $appels++;
            return ['generated' => $appels];
        };

        $premier = $cache->remember('lourd', $callback);
        $second = $cache->remember('lourd', $callback);

        $this->assertSame(['generated' => 1], $premier);
        $this->assertSame(['generated' => 1], $second); // valeur en cache
        $this->assertSame(1, $appels);                  // callback exécuté une seule fois
    }

    public function testRememberAvecValeurNullRecalcule(): void
    {
        // NB : remember() ne met pas en cache les valeurs null (get retourne null)
        $cache = $this->cache();
        $appels = 0;
        $cache->remember('nulle', function () use (&$appels): ?string {
            $appels++;
            return null;
        });
        $cache->remember('nulle', function () use (&$appels): ?string {
            $appels++;
            return null;
        });

        $this->assertSame(2, $appels);
    }

    public function testInvalidationParTags(): void
    {
        $cache = $this->cache();

        $cache->set('page_a', 'A', ['users', 'articles']);
        $cache->set('page_b', 'B', ['articles']);
        $cache->set('page_c', 'C', ['comments']);

        $this->assertSame(2, $cache->invalidateTags(['articles']));
        $this->assertNull($cache->get('page_a'));
        $this->assertNull($cache->get('page_b'));
        $this->assertSame('C', $cache->get('page_c'));
    }

    public function testIsolationParUtilisateur(): void
    {
        $cacheUser1 = $this->cache(1);
        $cacheUser2 = $this->cache(2);

        $cacheUser1->set('profil', 'profil_utilisateur_1');
        $this->assertNull($cacheUser2->get('profil'));
        $this->assertSame('profil_utilisateur_1', $cacheUser1->get('profil'));
    }

    public function testGarbageCollectorSupprimeLesExpires(): void
    {
        $cache = $this->cache();

        $cache->set('expire', 'x', [], -1);   // déjà expiré
        $cache->set('valide', 'y', [], 3600); // valide

        $this->assertSame(1, $cache->garbageCollector());
        $this->assertNull($cache->get('expire'));
        $this->assertSame('y', $cache->get('valide'));
    }

    public function testClearAll(): void
    {
        $cache = $this->cache();
        $cache->set('cle1', 'a');
        $cache->set('cle2', 'b');

        $this->assertTrue($cache->clearAll());
        $this->assertNull($cache->get('cle1'));
        $this->assertNull($cache->get('cle2'));
    }

    public function testMemoSertLaValeurSansRelireLeDisque(): void
    {
        $cache = $this->cache();
        $cache->set('cle', 'valeur_memo');

        // Première lecture : charge la valeur (et la mémoïse)
        $this->assertSame('valeur_memo', $cache->get('cle'));

        // Le fichier disparaît (simule un nettoyage externe) : la lecture
        // suivante est servie depuis la mémoire de la requête.
        $refl = new ReflectionProperty(CachePerso::class, 'cacheDir');
        $dir = $refl->getValue($cache);
        foreach (glob($dir . '/cache_*.tmp') ?: [] as $f) {
            @unlink($f);
        }

        $this->assertSame('valeur_memo', $cache->get('cle'));
    }

    public function testMemoEstPurgeeParDelete(): void
    {
        $cache = $this->cache();
        $cache->set('cle', 'valeur');
        $this->assertSame('valeur', $cache->get('cle'));

        $cache->delete('cle');
        $this->assertNull($cache->get('cle'));
    }

    public function testMemoEstPurgeeParInvalidateTags(): void
    {
        $cache = $this->cache();
        $cache->set('page', 'x', ['articles']);
        $this->assertSame('x', $cache->get('page')); // mémoïse

        $cache->invalidateTags(['articles']);
        $this->assertNull($cache->get('page'));
    }
}
