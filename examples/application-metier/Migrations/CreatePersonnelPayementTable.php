<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreatePersonnelPayementTable extends Migration
{
    protected string $table = "personnel_payement";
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
                `date_operation`    TEXT DEFAULT '2222-12-31',
                `ad_hoc`    TEXT DEFAULT 'CAISSE',
                `num_compte`    INTEGER,
                `intitule_compte`   TEXT,
                `montant`   INTEGER DEFAULT 0,
                `type`  TEXT DEFAULT 'Salaire',
                `paiement`  TEXT DEFAULT 'N',
                `validite`  TEXT DEFAULT 'Y',
                `periode_operation` TEXT DEFAULT '0000-00',
                `exercice`  INTEGER DEFAULT 0,
                `dette` INTEGER DEFAULT 0,
                `compteur`  INTEGER DEFAULT 0,
                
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