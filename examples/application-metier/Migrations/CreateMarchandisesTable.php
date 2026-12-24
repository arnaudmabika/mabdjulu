<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateMarchandisesTable extends Migration
{
    protected string $table = "marchandises";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`    INTEGER,
                `id_tiers`  INTEGER DEFAULT ('1'),
                `ref`   TEXT NOT NULL,
                `date_operation`    DATE NOT NULL,
                `date_expiration`   DATE NOT NULL,
                `designation`   TEXT NOT NULL,
                `quantite_entree`   INTEGER NOT NULL,
                `prix_unitaire_entree`  INTEGER,
                `montant_entree`    INTEGER,
                `quantite_sortie`   INTEGER,
                `prix_unitaire_sortie`  INTEGER,
                `montant_sortie`    INTEGER,
                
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