<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateBiensServicesFichesTable extends Migration
{
    protected string $table = "biens_services_fiches";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = 'CREATE TABLE '.$this->table.' (
                "id"                    INTEGER,
                "reference"             TEXT,
                "designation"           TEXT,
                "prix_previsionnel"     INTEGER,
                "commentaire"           TEXT,
                "date_enregistrement"   TEXT,
                "date_operation"        TEXT,
                "validite"              TEXT DEFAULT "Y",
                "quantite_sortie"       INTEGER,
                "prix_unitaire_sortie"  INTEGER,
                "montant_sortie"        INTEGER,
                "periode_operation"     TEXT,
                "nom_exercice"          INTEGER NOT NULL DEFAULT (0),
                
                "created_at"            TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                "updated_at"            TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY(`id` AUTOINCREMENT)
            )';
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