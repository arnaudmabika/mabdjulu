<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateCreationTable extends Migration
{
    protected string $table = "creation";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id_creation`   INTEGER NOT NULL,
                `identifiant_creation`  TEXT NOT NULL,
                `complement_creation`   TEXT NOT NULL,
                `apport_creation`   TEXT NOT NULL,
                `montant_creation`  INTEGER NOT NULL,
                `notification_creation` TEXT NOT NULL,
                `date_creation` DATE NOT NULL,
                `validite`  TEXT NOT NULL DEFAULT ('Y'),
                `details`   TEXT NOT NULL DEFAULT ('N'),
                
                `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY(`id_creation` AUTOINCREMENT)
            )";
            return $forge->query($sql);
        } catch (\Throwable $e) {
            throw new \Exception("Erreur création table {$this->table}: " . $e->getMessage()."\n".$e);
        }
    }

    public function down()
    {
        $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
        $forge = new Forge($db);

        return $forge->dropTable($this->table);
    }
}