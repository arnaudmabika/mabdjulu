<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateTiersTable extends Migration
{
    protected string $table = "tiers";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`    INTEGER,
                `identifiants`  VARCHAR(250) NOT NULL,
                `raison_sociale`    VARCHAR(100) NOT NULL,
                `email` VARCHAR(100) NOT NULL,
                `localisation`  VARCHAR(250) NOT NULL,
                `telephone` VARCHAR(20) NOT NULL,
                `date_ajout`    DATE NOT NULL,
                `validite`  TEXT NOT NULL DEFAULT ('Y'),
                `photo` TEXT NOT NULL DEFAULT ('0.png'),

                `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY(`id` AUTOINCREMENT)
            );
            INSERT INTO {$this->table} (
                `id`,`identifiants`,`raison_sociale`,`email`,`localisation`,`telephone`,`date_ajout`,`validite`,`photo`
            ) VALUES (1,'Inconnu','Inconnu','Inconnu','Inconnu','Inconnu','1980-11-29','Y','0.png');
            ";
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