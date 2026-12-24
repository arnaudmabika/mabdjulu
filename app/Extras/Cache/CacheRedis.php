<?php

declare(strict_types=1);

namespace App\Extras\Cache;

use App\Perso\CachePerso;
use Throwable;

/**
 * Couche Redis optionnelle du cache applicatif.
 *
 * Activez-la avec CACHE_DRIVER=redis dans .env. Le stockage fichier
 * (CachePerso) reste le comportement par défaut, et un Redis injoignable
 * provoque un repli silencieux (une seule ligne de log) vers CachePerso :
 * une panne de cache ne doit jamais casser l'application.
 *
 * Hérite de CachePerso uniquement pour rester compatible avec le type de
 * retour de la fonction cache() ; aucun stockage fichier du parent n'est
 * utilisé.
 */
final class CacheRedis extends CachePerso
{
    private RedisClientInterface $client;
    private string $prefix;
    private int $dureeVie;
    private ?int $utilisateur;

    public function __construct(
        ?int $userId = null,
        ?RedisClientInterface $client = null,
        string $prefix = 'mab:',
        int $defaultTtl = 3600
    ) {
        $this->utilisateur = $userId;
        $this->client = $client ?? new RedisClient();
        $this->prefix = rtrim($prefix, ':') . ':u' . ($userId ?? 0) . ':';
        $this->dureeVie = $defaultTtl;
    }

    /**
     * Construit le cache Redis à partir de .env ; retourne null si le
     * serveur est injoignable.
     */
    public static function depuisEnvironnement(?int $userId = null, ?int $ttl = null): ?self
    {
        $env = static fn (string $cle, string $defaut): string => (string) (
            function_exists('env') ? (env($cle, $defaut) ?? $defaut) : $defaut
        );

        $client = new RedisClient();
        $connecte = $client->connect(
            $env('REDIS_HOST', '127.0.0.1'),
            (int) $env('REDIS_PORT', '6379'),
            (float) $env('REDIS_TIMEOUT', '1.0'),
            $env('REDIS_PASSWORD', ''),
            (int) $env('REDIS_DB', '0')
        );

        if (!$connecte) {
            error_log('MabDJULU : Redis injoignable (CACHE_DRIVER=redis), repli sur le cache fichier.');
            return null;
        }

        return new self(
            $userId,
            $client,
            $env('CACHE_PREFIX', 'mab:'),
            $ttl ?? 3600
        );
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->executer(function () use ($key, $default): mixed {
            $brut = $this->client->get($this->cle($key));
            if ($brut === null) {
                return $default;
            }

            $donnees = unserialize($brut, ['allowed_classes' => false]);
            if (!is_array($donnees) || !isset($donnees['expires_at'], $donnees['data'])) {
                $this->client->del($this->cle($key));
                return $default;
            }

            if (time() > (int) $donnees['expires_at']) {
                $this->client->del($this->cle($key));
                return $default;
            }

            return $donnees['data'];
        }, $default);
    }

    /**
     * @param array<int, string> $tags
     */
    public function set(string $key, mixed $data, array $tags = [], ?int $ttl = null): bool
    {
        $ttl = $ttl ?? $this->dureeVie;

        return (bool) $this->executer(function () use ($key, $data, $tags, $ttl): bool {
            try {
                $charge = serialize([
                    'key' => $key,
                    'data' => $data,
                    'expires_at' => time() + $ttl,
                    'tags' => $tags,
                    'user_id' => $this->utilisateur,
                ]);
            } catch (Throwable) {
                return false;
            }

            if (!$this->client->setEx($this->cle($key), $charge, $ttl)) {
                return false;
            }

            foreach (array_unique($tags) as $tag) {
                if (is_string($tag) && $tag !== '') {
                    $this->client->sadd($this->cleTag((string) $tag), $this->cle($key));
                }
            }

            return true;
        }, false);
    }

    public function delete(string $key): bool
    {
        return (bool) $this->executer(function () use ($key): bool {
            $brut = $this->client->get($this->cle($key));
            if ($brut !== null) {
                $donnees = unserialize($brut, ['allowed_classes' => false]);
                $tags = is_array($donnees) ? ($donnees['tags'] ?? []) : [];
                foreach ((array) $tags as $tag) {
                    if (is_string($tag) && $tag !== '') {
                        $this->client->srem($this->cleTag($tag), $this->cle($key));
                    }
                }
            }

            $this->client->del($this->cle($key));
            return true;
        }, false);
    }

    /**
     * @param array<int, string> $tags
     */
    public function invalidateTags(array $tags): int
    {
        $supprimes = 0;

        foreach (array_unique($tags) as $tag) {
            if (!is_string($tag) || $tag === '') {
                continue;
            }

            $cles = $this->executer(
                fn (): array => $this->client->smembers($this->cleTag($tag)),
                []
            );

            if ($cles !== []) {
                $supprimes += (int) $this->executer(
                    fn (): int => $this->client->del(...$cles),
                    0
                );
            }

            $this->executer(fn (): int => $this->client->del($this->cleTag($tag)), 0);
        }

        return $supprimes;
    }

    /**
     * @param callable(): mixed $callback
     * @param array<int, string> $tags
     */
    public function remember(string $key, callable $callback, array $tags = [], ?int $ttl = null): mixed
    {
        $valeur = $this->get($key);
        if ($valeur !== null) {
            return $valeur;
        }

        $valeur = $callback();
        $this->set($key, $valeur, $tags, $ttl);

        return $valeur;
    }

    public function clearAll(): bool
    {
        return (bool) $this->executer(function (): bool {
            $cles = $this->client->scan($this->prefix . '*');
            foreach (array_chunk($cles, 500) as $lot) {
                $this->client->del(...$lot);
            }
            return true;
        }, false);
    }

    public function garbageCollector(): int
    {
        // Les clés expirent côté Redis (SET … EX) : rien à balayer ici.
        return 0;
    }

    private function cle(string $key): string
    {
        return $this->prefix . 'c:' . md5($key);
    }

    private function cleTag(string $tag): string
    {
        return $this->prefix . 'tag:' . $tag;
    }

    /**
     * @template T
     * @param callable(): T $action
     * @param T $defaut
     * @return T
     */
    private function executer(callable $action, mixed $defaut): mixed
    {
        try {
            return $action();
        } catch (Throwable $e) {
            error_log('MabDJULU : cache Redis indisponible — ' . $e->getMessage());
            return $defaut;
        }
    }
}
