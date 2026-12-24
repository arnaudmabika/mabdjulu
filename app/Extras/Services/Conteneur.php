<?php

declare(strict_types=1);

namespace App\Extras\Services;

use InvalidArgumentException;

/**
 * Conteneur de services minimal (étage « services »).
 *
 * Il fournit des instances uniques et paresseuses aux fonctions globales de
 * la façade (app/Perso/Communs.php, app/Common.php). Aucune dépendance
 * externe : le conteneur reste volontairement petit et sans magie
 * (pas d'injection automatique par réflexion).
 *
 * @example
 *   $echappeur = Conteneur::obtenir(Echappeur::class);
 *   Conteneur::definir(Echappeur::class, new Echappeur());
 */
final class Conteneur
{
    /** @var array<string, object> */
    private static array $instances = [];

    /** @var array<string, callable(): object> */
    private static array $fabriques = [];

    /**
     * Liaisons par défaut interface => implémentation.
     *
     * @var array<class-string, class-string>
     */
    private const LIAISONS = [
        \App\Extras\Cache\CacheInterface::class => \App\Perso\CachePerso::class,
        \App\Extras\Auth\AuthInterface::class => \App\Extras\Auth\AuthService::class,
        \App\Extras\Http\RateLimiterInterface::class => \App\Extras\Http\FileRateLimiter::class,
        \App\Extras\Services\TranslatorInterface::class => \App\Perso\Language::class,
        \App\Extras\Logging\LoggerInterface::class => \App\Extras\Logging\LogsPersoLogger::class,
        \App\Extras\Storage\StorageInterface::class => \App\Extras\Storage\LocalStorage::class,
        \App\Extras\Database\DatabaseInterface::class => \App\Extras\Database\PdoDatabase::class,
    ];

    /**
     * Lie une interface à une implémentation.
     *
     * @param class-string $interface
     * @param class-string $implementation
     */
    public static function lier(string $interface, string $implementation): void
    {
        self::$liaisons[$interface] = $implementation;
    }

    /** @var array<class-string, class-string> */
    private static array $liaisons = self::LIAISONS;

    /**
     * Le service est-il résoluble (instance, liaison, fabrique ou classe) ?
     */
    public static function a(string $classe): bool
    {
        return isset(self::$instances[$classe])
            || isset(self::$liaisons[$classe])
            || isset(self::$fabriques[$classe])
            || class_exists($classe);
    }

    /**
     * Retourne l'instance unique d'un service.
     *
     * @param class-string $classe
     */
    public static function obtenir(string $classe): object
    {
        if (isset(self::$instances[$classe])) {
            return self::$instances[$classe];
        }

        if (isset(self::$liaisons[$classe])) {
            return self::obtenir(self::$liaisons[$classe]);
        }

        if (isset(self::$fabriques[$classe])) {
            $service = (self::$fabriques[$classe])();
            if (!is_object($service)) {
                throw new InvalidArgumentException("La fabrique de $classe ne retourne pas un objet.");
            }
            self::$instances[$classe] = $service;
            return $service;
        }

        if (!class_exists($classe)) {
            throw new InvalidArgumentException("Service inconnu : $classe");
        }

        self::$instances[$classe] = new $classe();
        return self::$instances[$classe];
    }

    /**
     * Remplace l'instance d'un service (tests, surcharge applicative).
     */
    public static function definir(string $classe, object $instance): void
    {
        self::$instances[$classe] = $instance;
    }

    /**
     * Enregistre une fabrique paresseuse.
     *
     * @param callable(): object $fabrique
     */
    public static function fournir(string $classe, callable $fabrique): void
    {
        unset(self::$instances[$classe]);
        self::$fabriques[$classe] = $fabrique;
    }

    /**
     * Vide le conteneur (isolation des tests).
     */
    public static function reinitialiser(): void
    {
        self::$instances = [];
        self::$fabriques = [];
        self::$liaisons = self::LIAISONS;
    }
}
