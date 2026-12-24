<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateTypeReglementTable extends Migration
{
    protected string $table = "type_reglement";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`    INTEGER,
                `libelle`   TEXT,
                `comptant`  INTEGER DEFAULT 0,
                `mois_1`    INTEGER DEFAULT 100,
                `mois_2`    INTEGER DEFAULT 0,
                `tva`   INTEGER DEFAULT 18,
                `date_creation` DATE DEFAULT '2026-03-01',
                `validite`  TEXT DEFAULT 'Y',

                `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY(`id` AUTOINCREMENT)
            );
            INSERT INTO {$this->table} (`id`,`libelle`,`comptant`,`mois_1`,`mois_2`,`tva`,`date_creation`,`validite`) 
                VALUES (1,'Clients',0,100,0,18,'2026-03-01','Y'),
                        (2,'Fournisseurs',0,100,0,18,'2026-03-01','Y');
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