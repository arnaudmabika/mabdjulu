<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateBalanceTable extends Migration
{
    protected string $table = "balance";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`                    INTEGER,
                `num_compte`            INTEGER,
                `intitule_compte`       TEXT,
                `debit_initial`         INTEGER DEFAULT 0,
                `credit_initial`        INTEGER DEFAULT 0,
                `debit_mouvement`       INTEGER DEFAULT 0,
                `credit_mouvement`      INTEGER DEFAULT 0,
                `debit_solde`           INTEGER DEFAULT 0,
                `credit_solde`          INTEGER DEFAULT 0,
                `validite`              TEXT DEFAULT 'Y',
                `exercice`              INTEGER DEFAULT 0,
                `type_compte`           TEXT DEFAULT 'actif',
            
                `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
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