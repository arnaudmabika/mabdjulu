<?php

declare(strict_types=1);

namespace MabDJULU\Modules\Messagerie\Models;

use App\Perso\MyQueryPerso3;
use App\Perso\SQLPerso;

/**
 * Accès aux messages du module Messagerie.
 *
 * Query Builder MabDJULU : aucune valeur interpolée dans le SQL.
 */
final class Message
{
    private \PDO $pdo;

    public function __construct()
    {
        $pdo = SQLPerso::sqlite3();
        if (!$pdo instanceof \PDO) {
            throw new \RuntimeException('Connexion SQLite indisponible.');
        }
        $this->pdo = $pdo;
    }

    /**
     * Tous les messages, du plus récent au plus ancien.
     *
     * @return list<array<string, mixed>>
     */
    public function tous(): array
    {
        try {
            $resultat = (new MyQueryPerso3())
                ->select()
                ->from('messages')
                ->orderBy(['id' => 'DESC'])
                ->lancer($this->pdo, 'ALL');
            if (!is_array($resultat)) {
                return [];
            }

            return array_values(array_filter($resultat, 'is_array'));
        } catch (\Throwable) {
            // Table pas encore migrée : la page reste utilisable.
            return [];
        }
    }

    public function ajouter(string $auteur, string $contenu): bool
    {
        try {
            $ok = (new MyQueryPerso3())
                ->insert('messages', [
                    'auteur' => mb_substr($auteur, 0, 120),
                    'contenu' => mb_substr($contenu, 0, 2000),
                ])
                ->lancer($this->pdo, 'BOOL');

            return (bool) $ok;
        } catch (\Throwable) {
            return false;
        }
    }

    public function supprimer(int $id): bool
    {
        try {
            $ok = (new MyQueryPerso3())
                ->delete('messages')
                ->where(['id' => $id])
                ->lancer($this->pdo, 'BOOL');

            return (bool) $ok;
        } catch (\Throwable) {
            return false;
        }
    }
}
