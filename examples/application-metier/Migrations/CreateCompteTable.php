<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateCompteTable extends Migration
{
    protected string $table = "compte";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`    INTEGER,
                `num`   INTEGER NOT NULL DEFAULT ('0'),
                `ref`   TEXT NOT NULL,
                `date_operation`    DATE NOT NULL,
                `ad_hoc`    TEXT NOT NULL,
                `compte`    INTEGER NOT NULL,
                `contrepartie`  TEXT NOT NULL,
                `libelle`   TEXT NOT NULL,
                `recette`   INTEGER NOT NULL,
                `depense`   INTEGER NOT NULL,
                `validite`  TEXT NOT NULL DEFAULT ('Y'),
                `mois_operation`    TEXT NOT NULL DEFAULT (01),
                `periode_operation` TEXT NOT NULL,
                `nom_exercice`  INTEGER NOT NULL,
                `type_compte`   TEXT DEFAULT ('actif'),
                `temp`  TEXT DEFAULT ('09-2025'),
                `echeance`  TEXT,
                `compte2`    INTEGER NOT NULL,
                `compte3`    INTEGER NOT NULL,
                `compte4`    INTEGER NOT NULL,
                `compte5`    INTEGER NOT NULL,
                
                `created_at`            TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at`            TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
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