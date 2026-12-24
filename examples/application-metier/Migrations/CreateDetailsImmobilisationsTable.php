<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateDetailsImmobilisationsTable extends Migration
{
    protected string $table = "details_immobilisations";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`    INTEGER NOT NULL,
                `duree_vie` INTEGER,
                `ref`   TEXT NOT NULL,
                `designation`   TEXT NOT NULL,
                `valeur_acquisition`    INTEGER,
                `date_acquisition`  DATE NOT NULL,
                `date_cession`  DATE NOT NULL,
                `valeur_cession`    INTEGER,
                `mois_operation`    TEXT,
                `validite`  TEXT DEFAULT ('Y'),
                `photo` TEXT DEFAULT ('0.jpg'),
                `compte`    INTEGER,
                `intitule_compte`   TEXT,
                `taux_tva`  INTEGER DEFAULT (18),
                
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