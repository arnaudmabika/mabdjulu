<?php

declare(strict_types=1);

namespace App\Perso;

use ArrayIterator;
use IteratorAggregate;
use ArrayAccess;
use Traversable;

/**
 * Collection générique implémentant ArrayAccess et IteratorAggregate.
 *
 * @implements IteratorAggregate<int|string, mixed>
 * @implements ArrayAccess<int|string, mixed>
 */
class CollectionPerso implements IteratorAggregate, ArrayAccess
{
    /** @var array<int|string, mixed> Données internes */
    private array $items;

    /**
     * Constructeur.
     *
     * @param array<int|string, mixed>|null $items Données initiales ; par défaut $_REQUEST.
     */
    public function __construct(?array $items = null)
    {
        $this->items = $items ?? $_REQUEST;
    }

    /**
     * Retourne une valeur par sa clé.
     *
     * @param string|int $key Clé recherchée.
     * @return mixed La valeur ou false si non trouvée.
     */
    public function get(string|int $key): mixed
    {
        return $this->has($key) ? $this->items[$key] : false;
    }

    /**
     * Accès à une valeur via un chemin pointé.
     *
     * @param string $key Chemin séparé par des points, ex. "user.address.city".
     * @return mixed|null Valeur ou null si inexistante.
     */
    public function getPoint(string $key): mixed
    {
        $indexes = explode('.', $key);
        return $this->getValue($indexes, $this->items);
    }

    /**
     * Récupère une valeur avec une valeur par défaut.
     *
     * @param string|int $key    Clé.
     * @param mixed      $defaut Valeur par défaut.
     * @return mixed
     */
    public function getDefaut(string|int $key, mixed $defaut): mixed
    {
        return $this->has($key) ? $this->items[$key] : $defaut;
    }

    /**
     * Définit une ou plusieurs valeurs.
     *
     * @param string|int|array<string|int,mixed> $key   Clé ou tableau associatif.
     * @param mixed|null                         $value Valeur si $key est une chaîne.
     */
    public function set(string|int|array $key, mixed $value = null): void
    {
        if (is_array($key)) {
            foreach ($key as $k => $v) {
                $this->items[$k] = $v;
            }
        } else {
            $this->items[$key] = $value;
        }
    }

    /**
     * Vérifie l'existence d'une clé.
     *
     * @param string|int $key
     * @return bool
     */
    public function has(string|int $key): bool
    {
        return array_key_exists($key, $this->items);
    }

    /**
     * Crée une nouvelle collection à partir de paires clé/valeur extraites d'éléments.
     *
     * @param string $key   Clé qui devient index.
     * @param string $value Clé qui devient valeur.
     * @return self
     */
    public function liste(string $key, string $value): self
    {
        $results = [];
        foreach ($this->items as $item) {
            $results[$item[$key]] = $item[$value];
        }
        return new self($results);
    }

    /**
     * Extrait les valeurs d'une clé donnée pour chaque élément.
     *
     * @param string $key
     * @return self
     */
    public function extraire(string $key): self
    {
        $results = [];
        foreach ($this->items as $item) {
            $results[] = $item[$key];
        }
        return new self($results);
    }

    /**
     * Implose les éléments avec un séparateur.
     *
     * @param string $separateur
     * @return string
     */
    public function imploder(string $separateur): string
    {
        return implode($separateur, $this->items);
    }

    /**
     * Retourne la valeur minimale (d'un champ optionnel).
     *
     * @param string|false $key Clé ou false pour valeurs directes.
     * @return mixed
     */
    public function minimum(string|false $key = false): mixed
    {
        if ($key !== false) {
            return $this->extraire($key)->minimum();
        }
        return $this->items === [] ? null : min($this->items);
    }

    /**
     * Retourne la valeur maximale.
     *
     * @param string|false $key
     * @return mixed
     */
    public function maximum(string|false $key = false): mixed
    {
        if ($key !== false) {
            return $this->extraire($key)->maximum();
        }
        return $this->items === [] ? null : max($this->items);
    }

    /**
     * Retourne la somme des valeurs.
     *
     * @param string|false $key
     * @return int|float
     */
    public function somme(string|false $key = false): int|float
    {
        if ($key !== false) {
            $values = [];
            foreach ($this->items as $item) {
                $values[] = $item[$key];
            }
            return array_sum($values);
        }
        return array_sum($this->items);
    }

    /**
     * Récupère récursivement une valeur via un tableau d'index.
     *
     * @param array<string> $indexes
     * @param mixed         $value
     * @return mixed
     */
    protected function getValue(array $indexes, mixed $value): mixed
    {
        $key = array_shift($indexes);
        if ($key === null || !is_array($value) || !array_key_exists($key, $value)) {
            return null;
        }
        if (empty($indexes)) {
            return is_array($value[$key]) ? new self($value[$key]) : $value[$key];
        }
        return $this->getValue($indexes, $value[$key]);
    }

    // Implémentation de ArrayAccess

    public function offsetSet(mixed $offset, mixed $value): void
    {
        if (is_array($offset) || is_string($offset) || is_int($offset)) {
            $this->set($offset, $value);
            return;
        }
        $this->set((string) $offset, $value);
    }

    public function offsetExists(mixed $offset): bool
    {
        return (is_string($offset) || is_int($offset)) && $this->has($offset);
    }

    public function offsetUnset(mixed $offset): void
    {
        if ((is_string($offset) || is_int($offset)) && $this->has($offset)) {
            unset($this->items[$offset]);
        }
    }

    public function offsetGet(mixed $offset): mixed
    {
        return (is_string($offset) || is_int($offset)) ? $this->get($offset) : null;
    }

    // Implémentation de IteratorAggregate

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}