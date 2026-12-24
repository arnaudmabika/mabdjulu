<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateBilanTable extends Migration
{
    protected string $table = "bilan";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`                INTEGER,
                `capital`           INTEGER NOT NULL DEFAULT '0',
                `resultat`          INTEGER NOT NULL DEFAULT '0',
                `emprunts`          INTEGER NOT NULL DEFAULT '0',
                `immobilisations`   INTEGER NOT NULL DEFAULT '0',
                `stocks`            INTEGER NOT NULL DEFAULT '0',
                `clients`           INTEGER NOT NULL DEFAULT '0',
                `fournisseurs`      INTEGER NOT NULL DEFAULT '0',
                `banques`           INTEGER NOT NULL DEFAULT '0',
                `caisse`            INTEGER NOT NULL DEFAULT '0',
                `exercice`          TEXT NOT NULL,
                `validite`          TEXT NOT NULL DEFAULT 'Y',
                
                `created_at`        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at`        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY(`id` AUTOINCREMENT)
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