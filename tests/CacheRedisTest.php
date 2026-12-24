<?php

declare(strict_types=1);

namespace Tests;

use App\Extras\Cache\CacheRedis;
use App\Extras\Cache\RedisClientInterface;
use PHPUnit\Framework\TestCase;

/**
 * Faux client Redis en mémoire : les tests de CacheRedis ne nécessitent ni
 * extension redis, ni serveur, ni téléchargement.
 */
final class FauxRedis implements RedisClientInterface
{
    /** @var array<string, string> */
    public array $valeurs = [];

    /** @var array<string, array<string, true>> */
    public array $ensembles = [];

    public bool $connecte = false;

    public function connect(string $host, int $port, float $timeout = 1.0, ?string $password = null, ?int $db = null): bool
    {
        $this->connecte = true;
        return true;
    }

    public function get(string $key): ?string
    {
        return $this->valeurs[$key] ?? null;
    }

    public function setEx(string $key, string $value, int $ttl): bool
    {
        $this->valeurs[$key] = $value;
        return true;
    }

    public function del(string ...$keys): int
    {
        $supprimes = 0;
        foreach ($keys as $cle) {
            if (isset($this->valeurs[$cle])) {
                unset($this->valeurs[$cle]);
                $supprimes++;
            }
            if (isset($this->ensembles[$cle])) {
                unset($this->ensembles[$cle]);
                $supprimes++;
            }
        }
        return $supprimes;
    }

    public function sadd(string $key, string ...$members): int
    {
        foreach ($members as $membre) {
            $this->ensembles[$key][$membre] = true;
        }
        return count($members);
    }

    public function srem(string $key, string ...$members): int
    {
        $supprimes = 0;
        foreach ($members as $membre) {
            if (isset($this->ensembles[$key][$membre])) {
                unset($this->ensembles[$key][$membre]);
                $supprimes++;
            }
        }
        return $supprimes;
    }

    public function smembers(string $key): array
    {
        return array_keys($this->ensembles[$key] ?? []);
    }

    public function scan(string $pattern, int $count = 100): array
    {
        $motif = '/^' . str_replace('\\*', '.*', preg_quote($pattern, '/')) . '$/';
        $cles = [];

        foreach (array_keys($this->valeurs + $this->ensembles) as $cle) {
            if (preg_match($motif, (string) $cle) === 1) {
                $cles[] = (string) $cle;
            }
        }

        return $cles;
    }

    public function close(): void
    {
        $this->connecte = false;
    }
}

/**
 * Tests de la couche Redis optionnelle du cache (CACHE_DRIVER=redis).
 */
final class CacheRedisTest extends TestCase
{
    private FauxRedis $client;
    private CacheRedis $cache;

    protected function setUp(): void
    {
        $this->client = new FauxRedis();
        $this->cache = new CacheRedis(7, $this->client, 'test:', 60);
    }

    public function testSetGetEtDelete(): void
    {
        $this->assertTrue($this->cache->set('articles', ['id' => 1], ['articles']));
        $this->assertSame(['id' => 1], $this->cache->get('articles'));
        $this->assertSame('defaut', $this->cache->get('absent', 'defaut'));

        $this->assertTrue($this->cache->delete('articles'));
        $this->assertNull($this->cache->get('articles'));
    }

    public function testRememberNeRecalculePas(): void
    {
        $appels = 0;
        $calcul = function () use (&$appels): string {
            $appels++;
            return 'valeur';
        };

        $this->assertSame('valeur', $this->cache->remember('cle', $calcul));
        $this->assertSame('valeur', $this->cache->remember('cle', $calcul));
        $this->assertSame(1, $appels);
    }

    public function testInvalidationParTag(): void
    {
        $this->cache->set('a', 1, ['articles', 'liste']);
        $this->cache->set('b', 2, ['articles']);
        $this->cache->set('c', 3, ['autre']);

        $this->assertSame(2, $this->cache->invalidateTags(['articles']));

        $this->assertNull($this->cache->get('a'));
        $this->assertNull($this->cache->get('b'));
        $this->assertSame(3, $this->cache->get('c'));
    }

    public function testClearAllNeToucheQueLePrefixeCourant(): void
    {
        $this->cache->set('a', 1);
        $this->cache->set('b', 2);

        $autre = new CacheRedis(8, $this->client, 'test:', 60);
        $autre->set('c', 3);

        $this->assertTrue($this->cache->clearAll());

        $this->assertNull($this->cache->get('a'));
        $this->assertNull($this->cache->get('b'));
        $this->assertSame(3, $autre->get('c'));
    }

    public function testIsolationParUtilisateur(): void
    {
        $autre = new CacheRedis(8, $this->client, 'test:', 60);

        $this->cache->set('meme-cle', 'utilisateur-7');
        $autre->set('meme-cle', 'utilisateur-8');

        $this->assertSame('utilisateur-7', $this->cache->get('meme-cle'));
        $this->assertSame('utilisateur-8', $autre->get('meme-cle'));
    }

    public function testGarbageCollectorSansObjetAvecRedis(): void
    {
        $this->assertSame(0, $this->cache->garbageCollector());
    }
}
