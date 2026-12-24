<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateStocksTable extends Migration
{
    protected string $table = "stocks";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`    INTEGER,
                `id_tiers`  INTEGER NOT NULL DEFAULT ('1'),
                `ref`   TEXT NOT NULL,
                `date_operation`    DATE NOT NULL,
                `designation`   TEXT NOT NULL,
                `quantite_entree`   INTEGER NOT NULL,
                `prix_unitaire_entree`  INTEGER NOT NULL,
                `montant_entree`    INTEGER NOT NULL,
                `quantite_sortie`   INTEGER NOT NULL,
                `prix_unitaire_sortie`  INTEGER NOT NULL,
                `montant_sortie`    INTEGER NOT NULL,
                `mois_operation`    TEXT,
                `montant_achat_sortie`  INTEGER,
                `periode_operation` TEXT NOT NULL,
                `nom_exercice`  INTEGER NOT NULL,
                `date_expiration`   TEXT NOT NULL DEFAULT ('2222-12-31'),
                `photo` TEXT NOT NULL DEFAULT ('0.jpg'),
                `num_type`  INTEGER DEFAULT ('31'),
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