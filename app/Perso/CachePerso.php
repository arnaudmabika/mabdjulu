<?php 
namespace App\Perso;

/**
 * Cache système avec support :
 * - Par utilisateur (session)
 * - Tags pour invalidation liée aux modifications DB
 * - Stockage fichier simple
 * - Gestion TTL, verrous, nettoyage automatique
 */
class CachePerso implements \App\Extras\Cache\CacheInterface
{
    private string $cacheDir;
    private string $indexFile;
    private int $defaultTtl;
    private ?int $userId;
    /** @var array<string, list<string>> */
    private array $index;
    private bool $indexLoaded = false;
    private bool $indexDirty = false;

    /**
     * Index partagé entre instances du même processus (par répertoire) :
     * set() met à jour l'index en mémoire SANS écrire sur disque à chaque
     * appel ; les autres instances (même processus) voient aussitôt les
     * tags. L'écriture disque reste différée via persistIndex().
     *
     * @var array<string, array<string, list<string>>>
     */
    private static array $sharedIndexes = [];

    /**
     * Mémoïsation en mémoire de la requête courante : fichier => données
     * (['data' => …, 'expires_at' => …]). Évite une lecture disque quand la
     * même clé est demandée plusieurs fois dans une même requête HTTP/CLI.
     *
     * @var array<string, array<string, mixed>>
     */
    private array $memo = [];

    /**
     * @param int|null $userId   ID de l'utilisateur connecté (null = utilisateur invité)
     * @param string|null $cacheDir Répertoire de stockage des caches (null = auto dans /tmp)
     * @param int $defaultTtl Durée de vie par défaut en secondes (3600 = 1h)
     */
    public function __construct(?int $userId = null, ?string $cacheDir = null, int $defaultTtl = 3600)
    {
        $this->userId = $userId;
        $this->defaultTtl = $defaultTtl;
        $cacheDir = !is_null($cacheDir) ? $cacheDir : sys_get_temp_dir();
        $this->cacheDir = $cacheDir . '/user-cache-' . ($userId ?? 'guest');
        $this->indexFile = $this->cacheDir . '/cache_index.json';

        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0755, true);
        }
    }

    /**
     * Récupère une valeur du cache
     *
     * @param string $key     Clé unique du cache (sera préfixée par user ID)
     * @param mixed $default  Valeur par défaut si absent/expiré
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $file = $this->getCacheFilePath($key);

        // Mémoïsation : déjà lu (et non expiré) dans cette requête ?
        if (array_key_exists($file, $this->memo)) {
            $m = $this->memo[$file];
            if (time() <= $m['expires_at']) {
                return $m['data'];
            }
            unset($this->memo[$file]);
        }

        if (!file_exists($file)) {
            return $default;
        }

        $content = @file_get_contents($file);
        if ($content === false) {
            return $default;
        }

        $data = unserialize($content, ['allowed_classes' => false]);
        if (!is_array($data) || !isset($data['expires_at'], $data['data'])) {
            $this->delete($key);
            return $default;
        }

        // Expiration ?
        if (time() > $data['expires_at']) {
            $this->delete($key);
            return $default;
        }

        $this->memo[$file] = $data;
        return $data['data'];
    }

    /**
     * Stocke une valeur dans le cache
     *
     * @param string $key     Clé unique
     * @param mixed $data     Données à stocker (sérialisables)
     * @param array<int, string> $tags Tags associés (ex: ['users', 'products'])
     * @param int|null $ttl   Durée de vie en secondes (null = valeur par défaut)
     * @return bool
     */
    public function set(string $key, mixed $data, array $tags = [], ?int $ttl = null): bool
    {
        $file = $this->getCacheFilePath($key);
        $ttl = $ttl ?? $this->defaultTtl;

        $cached = [
            'key'        => $key,
            'data'       => $data,
            'expires_at' => time() + $ttl,
            'tags'       => $tags,
            'user_id'    => $this->userId
        ];

        // Mémoïsation immédiate (lectures suivantes servies sans disque)
        $this->memo[$file] = $cached;

        $success = file_put_contents($file, serialize($cached), LOCK_EX);
        if ($success === false) {
            return false;
        }

        // Index des tags : mise à jour en mémoire seulement (l'écriture est
        // différée — persistIndex() — pour éviter un accès disque à chaque set()).
        $this->loadIndex();
        $this->removeKeyFromIndex($key); // nettoie les anciens tags
        if (!empty($tags)) {
            $this->addTagsToIndex($key, $tags);
        }
        $this->indexDirty = true;

        return true;
    }

    /**
     * Supprime une clé spécifique
     *
     * @param string $key
     * @return bool
     */
    public function delete(string $key): bool
    {
        $file = $this->getCacheFilePath($key);
        unset($this->memo[$file]);
        $deleted = true;
        if (file_exists($file)) {
            $deleted = unlink($file);
        }

        // Mettre à jour l'index
        $this->loadIndex();
        $this->removeKeyFromIndex($key);
        $this->persistIndex();

        return $deleted;
    }

    /**
     * Invalide tous les caches possédant au moins un des tags donnés
     * Utile après une modification en base de données.
     *
     * @param array<int, string> $tags Liste des tags à invalider (ex: ['users', 'products'])
     * @return int Nombre de caches supprimés
     */
    public function invalidateTags(array $tags): int
    {
        $this->loadIndex();
        $keysToDelete = [];

        foreach ($tags as $tag) {
            if (isset($this->index[$tag])) {
                $keysToDelete = array_merge($keysToDelete, $this->index[$tag]);
            }
        }

        $keysToDelete = array_unique($keysToDelete);
        $count = 0;
        foreach ($keysToDelete as $key) {
            if ($this->delete($key)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Récupère ou calcule une valeur (pattern "remember")
     *
     * @param string $key
     * @param callable $callback Fonction qui génère la valeur si absente
     * @param array<int, string> $tags
     * @param int|null $ttl
     * @return mixed
     */
    public function remember(string $key, callable $callback, array $tags = [], ?int $ttl = null): mixed
    {
        $value = $this->get($key);
        if ($value !== null) {
            return $value;
        }

        $value = $callback();
        $this->set($key, $value, $tags, $ttl);
        return $value;
    }

    /**
     * Supprime tous les caches de l'utilisateur courant
     *
     * @return bool
     */
    public function clearAll(): bool
    {
        $this->memo = [];
        $files = glob($this->cacheDir . '/cache_*.tmp') ?: [];
        foreach ($files as $file) {
            @unlink($file);
        }
        // Réinitialiser l'index (version partagée comprise)
        self::$sharedIndexes[$this->indexFile] = [];
        $this->index =& self::$sharedIndexes[$this->indexFile];
        $this->indexDirty = true;
        $this->persistIndex();
        return true;
    }

    /**
     * Nettoie les caches expirés (à appeler périodiquement)
     *
     * @return int Nombre d'entrées supprimées
     */
    public function garbageCollector(): int
    {
        $this->memo = [];
        $files = glob($this->cacheDir . '/cache_*.tmp') ?: [];
        $count = 0;
        foreach ($files as $file) {
            $content = @file_get_contents($file);
            if ($content !== false) {
                $data = unserialize($content, ['allowed_classes' => false]);
                if ($data && isset($data['expires_at']) && time() > $data['expires_at']) {
                    @unlink($file);
                    $count++;
                }
            } else {
                @unlink($file);
                $count++;
            }
        }

        // Reconstruire l'index proprement
        $this->rebuildIndex();
        return $count;
    }

    // ------------------- Méthodes privées -------------------

    private function getCacheFilePath(string $key): string
    {
        // Préfixe par user_id pour isolation entre utilisateurs
        $prefixedKey = 'user_' . ($this->userId ?? 0) . '_' . $key;
        $hashed = md5($prefixedKey);
        return $this->cacheDir . '/cache_' . $hashed . '.tmp';
    }

    private function loadIndex(): void
    {
        if ($this->indexLoaded) {
            return;
        }

        // Base de l'index : version partagée en mémoire si elle existe déjà
        // (une autre instance a déjà chargé ou modifié cet index).
        if (isset(self::$sharedIndexes[$this->indexFile])) {
            $this->index =& self::$sharedIndexes[$this->indexFile];
            $this->indexLoaded = true;
            return;
        }

        if (file_exists($this->indexFile)) {
            $content = @file_get_contents($this->indexFile);
            if ($content !== false) {
                $decoded = json_decode($content, true);
                /** @var array<string, list<string>> $indexDecode */
                $indexDecode = is_array($decoded) ? $decoded : [];
                $this->index = $indexDecode;
            } else {
                $this->index = [];
            }
        } else {
            $this->index = [];
        }
        self::$sharedIndexes[$this->indexFile] = $this->index;
        $this->index =& self::$sharedIndexes[$this->indexFile];
        $this->indexLoaded = true;
    }

    private function saveIndex(): void
    {
        // Écriture atomique avec verrou
        $tempFile = $this->indexFile . '.tmp';
        file_put_contents($tempFile, json_encode($this->index), LOCK_EX);
        rename($tempFile, $this->indexFile);
        self::$sharedIndexes[$this->indexFile] = $this->index;
        $this->indexDirty = false;
    }

    /**
     * Écrit l'index sur disque si des modifications sont en attente.
     * Diffère l'écriture : set() ne déclenche plus d'accès disque index
     * à chaque appel (écriture journalisée en mémoire, persistée par
     * delete/clearAll/garbageCollector/rebuildIndex).
     */
    private function persistIndex(): void
    {
        if (!$this->indexDirty) {
            return;
        }
        $this->saveIndex();
    }

    /**
     * @param array<int, string> $tags
     */
    private function addTagsToIndex(string $key, array $tags): void
    {
        foreach ($tags as $tag) {
            if (!isset($this->index[$tag])) {
                $this->index[$tag] = [];
            }
            if (!in_array($key, $this->index[$tag], true)) {
                $this->index[$tag][] = $key;
            }
        }
    }

    private function removeKeyFromIndex(string $key): void
    {
        foreach ($this->index as $tag => $keys) {
            $pos = array_search($key, $keys, true);
            if ($pos !== false) {
                $reindexe = [];
                foreach ($this->index[$tag] as $index => $valeur) {
                    if ($index !== $pos) {
                        $reindexe[] = $valeur;
                    }
                }
                if ($reindexe === []) {
                    unset($this->index[$tag]);
                } else {
                    $this->index[$tag] = $reindexe;
                }
            }
        }
    }

    private function rebuildIndex(): void
    {
        // Reconstruit l'index à partir des fichiers de cache présents sur
        // disque. La nouvelle version devient aussi l'index partagé.
        self::$sharedIndexes[$this->indexFile] = [];
        $this->index =& self::$sharedIndexes[$this->indexFile];
        $files = glob($this->cacheDir . '/cache_*.tmp') ?: [];
        foreach ($files as $file) {
            $content = @file_get_contents($file);
            if ($content !== false) {
                $data = unserialize($content, ['allowed_classes' => false]);
                if (is_array($data) && isset($data['tags']) && !empty($data['tags']) && (!isset($data['expires_at']) || time() <= $data['expires_at'])) {
                    // La clé originale est conservée dans le payload depuis P2-2
                    // (le nom de fichier n'est qu'un hash md5 irrécupérable).
                    $key = isset($data['key']) && is_string($data['key']) ? $data['key'] : basename($file, '.tmp');
                    if (is_array($data['tags'])) {
                        $tags = [];
                        foreach ($data['tags'] as $tag) {
                            if (is_string($tag)) {
                                $tags[] = $tag;
                            }
                        }
                        $this->addTagsToIndex($key, $tags);
                    }
                }
            }
        }
        $this->saveIndex();
    }
}
