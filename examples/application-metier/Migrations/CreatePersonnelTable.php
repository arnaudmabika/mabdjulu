<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreatePersonnelTable extends Migration
{
    protected string $table = "personnel";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`    INTEGER,
                `noms`  TEXT NOT NULL DEFAULT ('Inconnu'),
                `prenoms`   REAL NOT NULL DEFAULT ('Inconnu'),
                `profession`    TEXT NOT NULL DEFAULT ('Inconnu'),
                `categorie` TEXT NOT NULL DEFAULT ('Inconnu'),
                `salaire_base`  INTEGER DEFAULT (0),
                `avance`    INTEGER DEFAULT (0),
                `nature_avance` TEXT NOT NULL DEFAULT ('Inconnu'),
                `avance_echeance`   INTEGER DEFAULT ('0000-00-00'),
                `reste` INTEGER DEFAULT (0),
                `email` TEXT NOT NULL DEFAULT ('Inconnu'),
                `localisation`  TEXT NOT NULL DEFAULT ('Inconnu'),
                `telephone` TEXT NOT NULL DEFAULT ('Inconnu'),
                `date_ajout`    DATE NOT NULL DEFAULT ('0000-00-00'),
                `date_fin_contrat`  DATE NOT NULL DEFAULT ('0000-00-00'),
                `validite`  TEXT NOT NULL DEFAULT ('Y'),
                `commentaire`   TEXT NOT NULL DEFAULT ('Inconnu'),
                `photo` TEXT NOT NULL DEFAULT ('defaut.png'),
                `genre` TEXT NOT NULL DEFAULT ('M'),
                `matrimonial`   TEXT NOT NULL DEFAULT ('Célibataire'),
                `enfant`    INTEGER NOT NULL DEFAULT ('0'),
                `telephone2`    TEXT NOT NULL DEFAULT ('Inconnu'),
                `acompte`   INTEGER NOT NULL DEFAULT (0),
                `jetons_dus`    INTEGER DEFAULT 0,
                `oppositions`   INTEGER DEFAULT (0),
                `etat`  TEXT DEFAULT ('NATIONAL'),
                `naissance` TEXT DEFAULT ('1111-11-11'),
                `matricule` TEXT DEFAULT ('Inconnu'),
                `securite_sociale`  TEXT DEFAULT ('Inconnu'),
                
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