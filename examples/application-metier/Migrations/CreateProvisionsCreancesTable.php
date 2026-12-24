<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateProvisionsCreancesTable extends Migration
{
    protected string $table = "provisions_creances";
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
                `compte`    INTEGER DEFAULT (4110),
                `contrepartie`  TEXT DEFAULT ('CLIENTS'),
                `id_tiers`  INTEGER DEFAULT (1),
                `identifiants`  TEXT DEFAULT ('Inconnu'),
                `annee_provision`   TEXT NOT NULL,
                `libelle`   TEXT NOT NULL,
                `montant_initial`   INTEGER NOT NULL,
                `provision` INTEGER DEFAULT (0),
                `date_initiale` DATE NOT NULL,
                `date_echeance` DATE NOT NULL,
                `tva`   INTEGER DEFAULT (0),
                `validite`  TEXT DEFAULT ('Y'),
                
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