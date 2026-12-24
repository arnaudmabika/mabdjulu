<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateVirementsTable extends Migration
{
    protected string $table = "virements";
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
                `origine`   TEXT NOT NULL,
                `destination`   TEXT NOT NULL,
                `libelle`   TEXT NOT NULL,
                `montant`   INTEGER NOT NULL,
                `validite`  TEXT NOT NULL DEFAULT ('Y'),
                `mois_operation`    TEXT NOT NULL DEFAULT (01),
                `periode_operation` TEXT NOT NULL,
                `nom_exercice`  INTEGER NOT NULL,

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