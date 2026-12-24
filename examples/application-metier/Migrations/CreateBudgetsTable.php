<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateBudgetsTable extends Migration
{
    protected string $table = "budgets";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`                    INTEGER,
                `mois`                  TEXT DEFAULT 'janvier',
                `tva_total`             INTEGER DEFAULT 0,
                `encaissement_total`    INTEGER DEFAULT 0,
                `decaissement_total`    INTEGER DEFAULT 0,
                `resultat`              INTEGER DEFAULT 0,
                `validite`              TEXT DEFAULT 'Y',
                `exercice`              INTEGER DEFAULT 0,
                
                `created_at`            TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at`            TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY(`id` AUTOINCREMENT)
            );
            INSERT INTO {$this->table} (
                `id`,`mois`,`tva_total`,`encaissement_total`,`decaissement_total`,`resultat`,`validite`,`exercice`
            ) VALUES (1,'janvier',0,0,0,0,'Y',0),
                     (2,'fevrier',0,0,0,0,'Y',0),
                     (3,'mars',0,0,0,0,'Y',0),
                     (4,'avril',0,0,0,0,'Y',0),
                     (5,'mai',0,0,0,0,'Y',0),
                     (6,'juin',0,0,0,0,'Y',0),
                     (7,'juillet',0,0,0,0,'Y',0),
                     (8,'aout',0,0,0,0,'Y',0),
                     (9,'septembre',0,0,0,0,'Y',0),
                     (10,'octobre',0,0,0,0,'Y',0),
                     (11,'novembre',0,0,0,0,'Y',0),
                     (12,'decembre',0,0,0,0,'Y',0);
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