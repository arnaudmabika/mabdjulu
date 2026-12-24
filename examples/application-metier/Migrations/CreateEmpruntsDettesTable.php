<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateEmpruntsDettesTable extends Migration
{
    protected string $table = "emprunts_dettes";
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
                `identifiants`  TEXT NOT NULL DEFAULT ('Inconnu'),
                `ref`   TEXT NOT NULL,
                `libelle`   TEXT NOT NULL,
                `montant_emprunt`   INTEGER DEFAULT ('0'),
                `dette_totale`  INTEGER DEFAULT ('0'),
                `montant_tranche`   INTEGER DEFAULT ('0'),
                `remboursement` INTEGER DEFAULT ('0'),
                `date_operation`    DATE NOT NULL,
                `date_contrat`  DATE,
                `date_echeance` DATE NOT NULL,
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