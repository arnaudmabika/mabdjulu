<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateEquipementsTable extends Migration
{
    protected string $table = "equipements";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`    INTEGER NOT NULL,
                `ref`   TEXT NOT NULL,
                `date_operation`    DATE NOT NULL,
                `date_amortissement`    DATE,
                `designation`   TEXT NOT NULL,
                `quantite_entree`   INTEGER NOT NULL,
                `prix_unitaire_entree`  INTEGER,
                `montant_entree`    INTEGER,
                `quantite_sortie`   INTEGER DEFAULT ('0'),
                `prix_unitaire_sortie`  INTEGER DEFAULT ('0'),
                `montant_sortie`    INTEGER DEFAULT ('0'),
                `mois_operation`    TEXT,
                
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