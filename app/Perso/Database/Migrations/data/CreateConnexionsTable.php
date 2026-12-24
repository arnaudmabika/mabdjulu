<?php

declare(strict_types=1);

namespace App\Perso\Database\Migrations;

/**
 * Table de journalisation des connexions réussies.
 * Déplacée ici depuis Login::logSuccessfulLogin() (plus de DDL à l'exécution).
 */
class CreateConnexionsTable extends Migration
{
    public function up(): void
    {
        $this->forge->createTable('connexions', [
            'id'             => $this->integer(true),
            'user_id'        => $this->integer(),
            'email'          => $this->varchar(190),
            'date_connexion' => $this->timestamp(),
            'ip'             => $this->varchar(64),
            'user_agent'     => $this->text(),
            'success'        => $this->boolean() . ' DEFAULT 1',
        ], ['id']);
    }

    public function down(): void
    {
        $this->forge->dropTable('connexions');
    }
}
