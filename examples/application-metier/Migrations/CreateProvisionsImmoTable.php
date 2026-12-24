<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateProvisionsImmoTable extends Migration
{
    protected string $table = "provisions_immo";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`    INTEGER,
                `num`   INTEGER DEFAULT ('0'),
                `ref`   TEXT NOT NULL,
                `date_initiale` DATE NOT NULL,
                `annee_provision`   TEXT NOT NULL,
                `libelle`   TEXT NOT NULL,
                `montant_initial`   INTEGER NOT NULL,
                `provision` INTEGER DEFAULT (0),
                `compte`    TEXT,
                `contrepartie`  TEXT,
                `date_operation`    TEXT,
                `validite`  TEXT DEFAULT ('Y'),
                `nom_exercice`  INTEGER DEFAULT (0),
                
                `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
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