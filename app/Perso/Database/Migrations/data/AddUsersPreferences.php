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
 * inclut déjà `menu_reduit`), et vérifie l'existence de la colonne via Forge
 * (générique SQLite / MariaDB / PostgreSQL).
 */
class AddUsersPreferences extends Migration
{
    public function up(): void
    {
        if (!$this->forge->tableExists('users')) {
            return;
        }
        if (!$this->forge->columnExists('users', 'menu_reduit')) {
            $this->db->exec(
                "ALTER TABLE users ADD COLUMN menu_reduit CHAR(1) NOT NULL DEFAULT 'N'"
            );
        }
    }

    public function down(): void
    {
        // no-op maîtrisé : retirer une colonne existante casserait les données.
    }
}
