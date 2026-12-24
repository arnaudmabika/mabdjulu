<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateImmobilisationsTable extends Migration
{
    protected string $table = "immobilisations";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`    INTEGER,
                `decompte`  INTEGER DEFAULT ('1'),
                `ref`   TEXT NOT NULL,
                `designation`   TEXT NOT NULL,
                `annee` INTEGER NOT NULL,
                `valeur_du_materiel`    INTEGER,
                `amortissements`    INTEGER,
                `cumul_amortissements`  INTEGER DEFAULT ('0'),
                `valeur_net_comptable`  INTEGER DEFAULT ('0'),
                `date_operation`    DATE NOT NULL,
                `date_acquisition`  DATE NOT NULL,
                `mois_operation`    TEXT,
                `validite`  TEXT DEFAULT ('Y'),
                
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