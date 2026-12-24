<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreatePersonnelSupplementairesTable extends Migration
{
    protected string $table = "personnel_supplementaires";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`    INTEGER,
                `num`   INTEGER DEFAULT 1,
                `ref`   TEXT,
                `id_personnel`  INTEGER DEFAULT 1,
                `date_operation`    TEXT DEFAULT '0000-00-00',
                `ad_hoc`    TEXT,
                `jour_travail`  INTEGER DEFAULT 1,
                `heure_jour`    INTEGER DEFAULT 1,
                `avance`    INTEGER DEFAULT 0,
                `acompte`   INTEGER DEFAULT 0,
                `jetons_dus`    INTEGER DEFAULT 0,
                `oppositions`   INTEGER DEFAULT 0,
                `heures_sup`    INTEGER DEFAULT 0,
                `sal_heures_sup`    INTEGER DEFAULT 0,
                `salaire_base`  INTEGER DEFAULT 0,
                `salaire_brut`  INTEGER DEFAULT 0,
                `salaire_brut_presence_imposable`   INTEGER DEFAULT 0,
                `salaire_net`   INTEGER DEFAULT 0,
                `remuneration_due`  INTEGER DEFAULT 0,
                `montant_prime` INTEGER DEFAULT 0,
                `montant_prime_imposable`   INTEGER DEFAULT 0,
                `montant_prime_non_imposable`   INTEGER DEFAULT 0,
                `total_cotisations` INTEGER DEFAULT 0,
                `total_cotisations_employeur`   INTEGER DEFAULT 0,
                `total_cotisations_employe` INTEGER DEFAULT 0,
                `total_retenues_employeur`  INTEGER DEFAULT 0,
                `total_retenues_employe`    INTEGER DEFAULT 0,
                `validite`  TEXT DEFAULT 'Y',
                `exercice`  INTEGER DEFAULT 0,
                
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