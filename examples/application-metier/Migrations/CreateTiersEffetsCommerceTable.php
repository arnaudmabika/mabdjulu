<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateTiersEffetsCommerceTable extends Migration
{
    protected string $table = "tiers_effets_commerce";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`    INTEGER,
                `num`   INTEGER NOT NULL,
                `id_identifiant`    INTEGER DEFAULT (1),
                `identifiants`  TEXT NOT NULL DEFAULT ('Inconnu'),
                `ref`   TEXT NOT NULL,
                `libelle`   TEXT NOT NULL,
                `date_operation`    DATE NOT NULL,
                `date_echeance` DATE NOT NULL,
                `validite`  TEXT NOT NULL DEFAULT ('Y'),
                `nature_effet`  TEXT DEFAULT ('CREATION EFFET'),
                `ref_init`  TEXT,
                `debit` INTEGER DEFAULT ('0'),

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