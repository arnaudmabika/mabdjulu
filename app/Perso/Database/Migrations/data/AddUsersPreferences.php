<?php

declare(strict_types=1);

namespace App\Perso\Database\Migrations;

/**
 * Préférences d'interface propres à chaque utilisateur (table users) : chaque
 * compte connecté conserve ses propres choix d'affichage (menu latéral réduit,
 * thème…) sans influencer les sessions des autres utilisateurs.
 *
 * Le thème reste dans la colonne existante `couleur` ; cette migration ajoute
 * `menu_reduit` (CHAR(1) 'Y'/'N'). Idempotente : elle ne fait rien si la table
 * `users` n'existe pas encore (elle est alors créée par CreateUsersTable, qui
 * inclut déjà `menu_reduit`), et vérifie PRAGMA table_info avant l'ALTER TABLE.
 */
class AddUsersPreferences extends Migration
{
    public function up(): void
    {
        if (!$this->tableExiste('users')) {
            return;
        }
        if (!$this->colonneExiste('menu_reduit')) {
            $this->db->exec(
                "ALTER TABLE users ADD COLUMN menu_reduit CHAR(1) NOT NULL DEFAULT 'N'"
            );
        }
    }

    public function down(): void
    {
        // SQLite < 3.35 ne permet pas de supprimer une colonne : no-op maîtrisé.
    }

    private function tableExiste(string $nom): bool
    {
        $stmt = $this->db->prepare(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name = ?"
        );
        $stmt->execute([$nom]);

        return $stmt->fetch() !== false;
    }

    private function colonneExiste(string $nom): bool
    {
        $requete = $this->db->query('PRAGMA table_info(users)');
        if ($requete === false) {
            return false;
        }
        $colonnes = $requete->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($colonnes as $colonne) {
            if (($colonne['name'] ?? '') === $nom) {
                return true;
            }
        }

        return false;
    }
}
