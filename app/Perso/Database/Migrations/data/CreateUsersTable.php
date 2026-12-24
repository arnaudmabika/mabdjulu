<?php

namespace App\Perso\Database\Migrations;
use App\Perso\Database\Migrations;

class CreateUsersTable extends \App\Perso\Database\Migrations\Migration
{
    protected string $table = "users";
    protected string $bdd = '';

    public function up(): void
    {
        $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
        if (!$db instanceof \PDO) {
            throw new \RuntimeException('Connexion SQLite indisponible.');
        }
        $forge = new \App\Perso\Database\Migrations\Forge($db);

        // Schéma minimal et générique. Les colonnes propres à une application
        // (profil, thème, devise…) sont ajoutées par ses propres migrations.
        $sql = "CREATE TABLE IF NOT EXISTS {$this->table} (
            `id`        INTEGER,
            `username`  VARCHAR(100) NOT NULL,
            `email`     VARCHAR(255) NOT NULL UNIQUE,
            `password`  VARCHAR(255) NOT NULL,
            `function`  VARCHAR(255) NOT NULL,
            `picture`   VARCHAR(255) NOT NULL DEFAULT 'user.png',
            `validite`  CHAR(1) NOT NULL DEFAULT 'Y',
            `menu_reduit` CHAR(1) NOT NULL DEFAULT 'N',
            `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(`id` AUTOINCREMENT)
        );";
        $forge->query($sql);
        
        // Admin
        $stmt = $db->prepare("
            INSERT INTO {$this->table} (`id`, `username`, `email`, `password`, `function`, `picture`) 
            VALUES (?, ?, ?, ?, ?, ?);
        ");
        
        // Admin : mot de passe lu dans .env (SEED_PROGRAMMEUR_PASSWORD),
        // jamais codé en dur. La migration échoue si la variable est absente.
        $motDePasseAdmin = $this->valeurEnvRequise('SEED_PROGRAMMEUR_PASSWORD');
        $stmt->execute(
            [
                1, 'MABIKA', 'admin@example.com', password_hash($motDePasseAdmin, PASSWORD_DEFAULT), 
                'programmeur', 'mab.png'
            ]
        );
    }

    public function down(): void
    {
        $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
        if (!$db instanceof \PDO) {
            throw new \RuntimeException('Connexion SQLite indisponible.');
        }
        $forge = new \App\Perso\Database\Migrations\Forge($db);

        $forge->dropTable($this->table);
    }
}