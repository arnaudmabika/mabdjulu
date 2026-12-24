<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateTresorerieTable extends Migration
{
    protected string $table = "tresorerie";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`    INTEGER,
                `date_operation`    TEXT,
                `libelles`  TEXT,
                `recette`   INTEGER DEFAULT 0,
                `depense`   INTEGER DEFAULT 0,
                `solde` INTEGER DEFAULT 0,
                `ventes`    INTEGER DEFAULT 0,
                `autres_recette`    INTEGER DEFAULT 0,
                `mobilier`  INTEGER DEFAULT 0,
                `marchandises`  INTEGER DEFAULT 0,
                `fournitures`   INTEGER DEFAULT 0,
                `loyers`    INTEGER DEFAULT 0,
                `salaires`  INTEGER DEFAULT 0,
                `taxes` INTEGER DEFAULT 0,
                `exploitant`    INTEGER DEFAULT 0,
                `autres_depense`    INTEGER DEFAULT 0,
                `validite`  TEXT DEFAULT 'Y',
                `exercice`  INTEGER DEFAULT 0,
                `commentaire`   TEXT DEFAULT 'report',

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