<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateBouclageEcrituresTable extends Migration
{
    protected string $table = "bouclage_ecritures";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`                INTEGER,
                `exercice`          INTEGER DEFAULT (0),
                `validite`          TEXT DEFAULT ('N'),
                
                `created_at`        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at`        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY(`id` AUTOINCREMENT)
            );
            INSERT INTO {$this->table} (`id`,`exercice`,`validite`) VALUES (1,0,'N');";
            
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