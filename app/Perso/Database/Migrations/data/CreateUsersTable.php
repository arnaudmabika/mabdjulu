<?php

namespace App\Perso\Database\Migrations;

class CreateUsersTable extends \App\Perso\Database\Migrations\Migration
{
    protected string $table = "users";
    protected string $bdd = '';

    public function up(): void
    {
        $driver = $this->driver();
        $q = static fn (string $nom): string => $driver === 'pgsql' ? '"' . $nom . '"' : '`' . $nom . '`';
        $t = $q($this->table);

        $id = match ($driver) {
            'mysql' => 'INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'pgsql' => 'SERIAL PRIMARY KEY',
            default => 'INTEGER PRIMARY KEY AUTOINCREMENT',
        };
        $horodatage = $driver === 'sqlite' ? 'TEXT DEFAULT CURRENT_TIMESTAMP' : 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP';

        // Schéma minimal et générique. Les colonnes propres à une application
        // (profil, thème, devise…) sont ajoutées par ses propres migrations.
        $sql = "CREATE TABLE IF NOT EXISTS $t (
            {$q('id')}        $id,
            {$q('username')}  VARCHAR(100) NOT NULL,
            {$q('email')}     VARCHAR(255) NOT NULL UNIQUE,
            {$q('password')}  VARCHAR(255) NOT NULL,
            {$q('function')}  VARCHAR(255) NOT NULL,
            {$q('picture')}   VARCHAR(255) NOT NULL DEFAULT 'user.png',
            {$q('validite')}  CHAR(1) NOT NULL DEFAULT 'Y',
            {$q('menu_reduit')} CHAR(1) NOT NULL DEFAULT 'N',
            {$q('created_at')}    $horodatage,
            {$q('updated_at')}    $horodatage
        )";
        $this->forge->query($sql);

        // Compte admin, seulement si la table est vide (migration rejouable).
        $verif = $this->db->prepare("SELECT COUNT(*) FROM $t");
        $verif->execute();
        if ((int) $verif->fetchColumn() > 0) {
            return;
        }

        // Admin : mot de passe lu dans .env (SEED_PROGRAMMEUR_PASSWORD),
        // jamais codé en dur. La migration échoue si la variable est absente.
        $motDePasseAdmin = $this->valeurEnvRequise('SEED_PROGRAMMEUR_PASSWORD');
        $stmt = $this->db->prepare(
            "INSERT INTO $t ({$q('id')}, {$q('username')}, {$q('email')}, {$q('password')}, {$q('function')}, {$q('picture')})
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            1, 'MABIKA', 'admin@example.com', password_hash($motDePasseAdmin, PASSWORD_DEFAULT),
            'programmeur', 'mab.png',
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable($this->table);
    }
}
