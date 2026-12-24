<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateDebiteursCrediteursTable extends Migration
{
    protected string $table = "debiteurs_crediteurs";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`    INTEGER,
                `num`   INTEGER NOT NULL,
                `id_tiers`  INTEGER DEFAULT (1),
                `ref`   TEXT NOT NULL,
                `libelle`   TEXT NOT NULL,
                `debit` INTEGER,
                `credit`    INTEGER,
                `date_operation`    DATE NOT NULL,
                `date_echeance` DATE NOT NULL,
                `identifiants`  TEXT NOT NULL DEFAULT ('Inconnu'),
                `validite`  TEXT NOT NULL DEFAULT ('Y'),
                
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