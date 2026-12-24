<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateCessionImmoTable extends Migration
{
    protected string $table = "cession_immo";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`                    INTEGER,
                `num`                   INTEGER DEFAULT ('0'),
                `ref`                   TEXT NOT NULL,
                `libelle`               TEXT NOT NULL,
                `designation`           TEXT,
                `cession_ht`            INTEGER NOT NULL,
                `comptes_dotation1`     INTEGER NOT NULL,
                `comptes_dotation2`     INTEGER NOT NULL,
                `montant_dotation`      INTEGER NOT NULL,
                `compte_sortie_debit1`  INTEGER NOT NULL,
                `montant_sortie_debit1` INTEGER NOT NULL,
                `compte_sortie_debit2`  INTEGER NOT NULL,
                `montant_sortie_debit2` INTEGER NOT NULL,
                `compte_sortie_credit`  INTEGER NOT NULL,
                `montant_sortie_credit` INTEGER NOT NULL,
                `date_acquisition`      TEXT,
                `date_operation`        TEXT,
                `annee_cession`         TEXT NOT NULL,
                `validite`              TEXT DEFAULT ('Y'),
                `nom_exercice`          INTEGER DEFAULT (0),
                
                `created_at`            TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at`            TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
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