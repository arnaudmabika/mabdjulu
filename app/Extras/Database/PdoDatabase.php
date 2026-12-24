<?php

declare(strict_types=1);

namespace App\Extras\Database;

use App\Perso\SQLPerso;
use PDO;
use RuntimeException;

/**
 * Implémentation PDO du contrat de base de données.
 *
 * Sans PDO injecté, la connexion SQLite principale de l'application est
 * ouverte paresseusement via SQLPerso.
 */
final class PdoDatabase implements DatabaseInterface
{
    public function __construct(private ?PDO $pdo = null) {}

    public function pdo(): PDO
    {
        if ($this->pdo === null) {
            $pdo = SQLPerso::sqlite3('');
            if (!$pdo instanceof PDO) {
                throw new RuntimeException('Connexion SQLite indisponible.');
            }
            $this->pdo = $pdo;
        }
        return $this->pdo;
    }

    /** @param list<mixed> $parametres */
    public function requete(string $sql, array $parametres = []): array
    {
        $stmt = $this->pdo()->prepare($sql);
        if ($stmt === false) {
            throw new RuntimeException('Impossible de préparer la requête.');
        }
        $stmt->execute($parametres);
        /** @var list<array<string, mixed>> $lignes */
        $lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $lignes;
    }

    /** @param list<mixed> $parametres */
    public function executer(string $sql, array $parametres = []): int
    {
        $stmt = $this->pdo()->prepare($sql);
        if ($stmt === false) {
            throw new RuntimeException('Impossible de préparer la requête.');
        }
        $stmt->execute($parametres);
        return $stmt->rowCount();
    }
}
