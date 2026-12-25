<?php

declare(strict_types=1);

namespace App\Extras;

/**
 * Dispatcheur d'événements léger.
 *
 * Permet aux modules et à l'application de réagir à des événements sans
 * modifier le CORE. Les écouteurs sont des callables enregistrés par nom
 * d'événement.
 */
class EventDispatcher
{
    /** @var array<string, list<callable>> */
    private static array $ecouteurs = [];

    public static function on(string $evenement, callable $callback): void
    {
        self::$ecouteurs[$evenement][] = $callback;
    }

    public static function off(string $evenement, ?callable $callback = null): void
    {
        if ($callback === null) {
            unset(self::$ecouteurs[$evenement]);
            return;
        }
        if (!isset(self::$ecouteurs[$evenement])) {
            return;
        }
        self::$ecouteurs[$evenement] = array_values(array_filter(
            self::$ecouteurs[$evenement],
            static fn (callable $c): bool => $c !== $callback
        ));
    }

    /**
     * @param mixed $charge Utile transmise aux écouteurs.
     */
    public static function dispatch(string $evenement, mixed $charge = null): void
    {
        foreach (self::$ecouteurs[$evenement] ?? [] as $callback) {
            try {
                $callback($charge, $evenement);
            } catch (\Throwable) {
                // Un écouteur défaillant ne bloque pas les autres.
            }
        }
    }

    /** @return array<string, list<callable>> */
    public static function ecouteurs(): array
    {
        return self::$ecouteurs;
    }

    public static function reinitialiser(): void
    {
        self::$ecouteurs = [];
    }
}
