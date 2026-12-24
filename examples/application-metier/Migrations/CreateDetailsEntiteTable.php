<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateDetailsEntiteTable extends Migration
{
    protected string $table = "details_entite";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id` INTEGER NOT NULL,
                `raison_sociale`    TEXT,
                `capital_entite`    INTEGER,
                `localisation`  TEXT,
                `telephone` TEXT,
                `email` TEXT,
                `whatsapp`  TEXT,
                `site_internet` TEXT,
                `logo_entite`   TEXT,
                `complement`    TEXT,
                `date_creation` DATE NOT NULL,
                `identification_fiscale`    TEXT,
                `sigle` TEXT,
                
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