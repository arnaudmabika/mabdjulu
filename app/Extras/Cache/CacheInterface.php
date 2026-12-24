<?php

declare(strict_types=1);

namespace App\Extras\Cache;

/** Contrat commun des caches (fichier, Redis). */
interface CacheInterface
{
    public function get(string $key, mixed $default = null): mixed;

    /** @param list<string> $tags */
    public function set(string $key, mixed $data, array $tags = [], ?int $ttl = null): bool;

    public function delete(string $key): bool;

    /** @param list<string> $tags */
    public function invalidateTags(array $tags): int;

    /** @param list<string> $tags */
    public function remember(string $key, callable $callback, array $tags = [], ?int $ttl = null): mixed;

    public function clearAll(): bool;
}
