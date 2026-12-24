<?php

declare(strict_types=1);

namespace App\Extras\Database;

use PDO;
use PDOStatement;
use RuntimeException;
use WeakMap;

/**
 * Cache de requêtes préparées par connexion PDO.
 *
 * La clé est la connexion (WeakMap : la libération du PDO libère le cache).
 * Une même requête SQL réutilise le PDOStatement préparé.
 */
final class PreparedStatementCache
{
    /** @var WeakMap<PDO, array<string, PDOStatement>>|null */
    private static ?WeakMap $cache = null;

    public static function obtenir(PDO $pdo, string $sql): PDOStatement
    {
        self::$cache ??= new WeakMap();
        $parConnexion = self::$cache[$pdo] ?? [];
        if (!isset($parConnexion[$sql])) {
            $prepared = $pdo->prepare($sql);
            if ($prepared === false) {
                throw new RuntimeException('Impossible de préparer la requête SQL.');
            }
            $parConnexion[$sql] = $prepared;
            self::$cache[$pdo] = $parConnexion;
        }
        return $parConnexion[$sql];
    }

    public static function vider(?PDO $pdo = null): void
    {
        if (self::$cache === null) {
            return;
        }
        if ($pdo === null) {
            self::$cache = new WeakMap();
            return;
        }
        unset(self::$cache[$pdo]);
    }
}
