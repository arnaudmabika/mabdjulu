<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateClientsTable extends Migration
{
    protected string $table = "clients";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`    INTEGER NOT NULL,
                `num`   INTEGER DEFAULT ('0'),
                `ref`   TEXT NOT NULL,
                `date_operation`    DATE NOT NULL,
                `date_echeance` DATE NOT NULL,
                `id_tiers`  INTEGER,
                `libelle`   TEXT NOT NULL,
                `debit` INTEGER NOT NULL,
                `credit`    INTEGER NOT NULL,
                `validite`  TEXT NOT NULL DEFAULT ('Y'),
                `mois_operation`    TEXT,
                `mois_echeance` TEXT,
                `rabais`    INTEGER DEFAULT (0),
                `remise`    INTEGER DEFAULT (0),
                `ristourne` INTEGER DEFAULT (0),
                `escompte`  INTEGER DEFAULT (0),
                `port`  INTEGER DEFAULT (0),
                `emballages`    INTEGER DEFAULT (0),
                `tva`   INTEGER DEFAULT (0),
                `designation`   TEXT,
                `quantite`  INTEGER DEFAULT (0),
                `prix_unitaire` INTEGER DEFAULT (0),
                `montant`   INTEGER DEFAULT (0),
                `identifiants`  TEXT,
                `debit_ancien`  INTEGER DEFAULT (0),
                `credit_ancien` INTEGER DEFAULT (0),
                `num_annule`    INTEGER DEFAULT (0),
                `effet_commerce`    TEXT DEFAULT ('N'),
                `num_compte`    TEXT,
                `avance`    INTEGER DEFAULT (0),
                `etat`  TEXT DEFAULT ('IMPAYE'),
                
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