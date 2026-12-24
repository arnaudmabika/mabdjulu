<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreatePersonnelCotisationsTable extends Migration
{
    protected string $table = "personnel_cotisations";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`    INTEGER,
                `num`   INTEGER DEFAULT 1,
                `ref`   TEXT,
                `id_personnel`  INTEGER DEFAULT 1,
                `date_operation`    TEXT DEFAULT '0000-00-00',
                `ad_hoc`    TEXT,
                `intitule`  TEXT,
                `cible` TEXT,
                `base`  INTEGER DEFAULT 0,
                `taux`  TEXT DEFAULT '0',
                `montant`   INTEGER DEFAULT 0,
                `type`  TEXT,
                `validite`  TEXT DEFAULT 'Y',
                `exercice`  INTEGER DEFAULT 0,
                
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