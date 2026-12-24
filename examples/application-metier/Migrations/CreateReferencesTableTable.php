<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateReferencesTableTable extends Migration
{
    protected string $table = "references_table";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            // $sql = "BEGIN TRANSACTION;
            $sql = "CREATE TABLE {$this->table} (
                `id`    INTEGER,
                `ref`   TEXT UNIQUE,
                `validite`  TEXT DEFAULT 'Y',
                
                `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY(`id` AUTOINCREMENT)
            );
            INSERT INTO {$this->table} (`id`, `ref`, `validite`) 
                VALUES (1,'Fact. VTE MSES LOT1 01','Y'),
                        (2,'Cf Les statuts de création de la structure','N');
            ";
            // COMMIT;";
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