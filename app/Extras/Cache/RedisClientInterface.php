<?php

declare(strict_types=1);

namespace App\Extras\Cache;

/**
 * Contrat minimal d'un client Redis (RESP).
 *
 * L'interface permet de tester CacheRedis sans extension redis et sans
 * serveur : les tests injectent un faux client en mémoire.
 */
interface RedisClientInterface
{
    public function connect(
        string $host,
        int $port,
        float $timeout = 1.0,
        ?string $password = null,
        ?int $db = null
    ): bool;

    public function get(string $key): ?string;

    public function setEx(string $key, string $value, int $ttl): bool;

    public function del(string ...$keys): int;

    public function sadd(string $key, string ...$members): int;

    public function srem(string $key, string ...$members): int;

    /** @return list<string> */
    public function smembers(string $key): array;

    /** @return list<string> Toutes les clés correspondant au motif. */
    public function scan(string $pattern, int $count = 100): array;

    public function close(): void;
}
