<?php

declare(strict_types=1);

namespace App\Extras\Database;

use PDO;

/** Contrat minimal d'accès à la base de données. */
interface DatabaseInterface
{
    public function pdo(): PDO;

    /**
     * Exécute une requête préparée et retourne toutes les lignes.
     *
     * @param list<mixed> $parametres
     * @return list<array<string, mixed>>
     */
    public function requete(string $sql, array $parametres = []): array;

    /**
     * Exécute une écriture préparée et retourne le nombre de lignes touchées.
     *
     * @param list<mixed> $parametres
     */
    public function executer(string $sql, array $parametres = []): int;
}
