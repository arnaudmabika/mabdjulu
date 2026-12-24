<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateComptesInitiauxTable extends Migration
{
    protected string $table = "comptes_initiaux";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            // $sql = "BEGIN TRANSACTION;
            $sql = "CREATE TABLE IF NOT EXISTS {$this->table} (
                `id`                INTEGER,
                `libelle_compte`    TEXT,
                `bouclage`          TEXT DEFAULT 'N',
                `num_compte`        INTEGER,
                `validite`          TEXT DEFAULT 'Y',
            
                `created_at`        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at`        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY(`id` AUTOINCREMENT)
            );
            INSERT INTO {$this->table} (`id`, `libelle_compte`, `bouclage`, `num_compte`, `validite`) 
                VALUES (1,'Fonds_commercial','N',21500,'Y');
            INSERT INTO {$this->table} (`id`, `libelle_compte`, `bouclage`, `num_compte`, `validite`) 
                VALUES (2,'Droit_au_bail','N',21600,'Y');
            INSERT INTO {$this->table} (`id`, `libelle_compte`, `bouclage`, `num_compte`, `validite`) 
                VALUES (3,'Terrains','N',22000,'Y');
            INSERT INTO {$this->table} (`id`, `libelle_compte`, `bouclage`, `num_compte`, `validite`) 
                VALUES (4,'Batiments','N',23000,'Y');
            INSERT INTO {$this->table} (`id`, `libelle_compte`, `bouclage`, `num_compte`, `validite`) 
                VALUES (5,'Materiel_outillage','N',24100,'Y');
            INSERT INTO {$this->table} (`id`, `libelle_compte`, `bouclage`, `num_compte`, `validite`) 
                VALUES (6,'Materiel_mobilier','N',24400,'Y');
            INSERT INTO {$this->table} (`id`, `libelle_compte`, `bouclage`, `num_compte`, `validite`) 
                VALUES (7,'Materiel_transport','N',24500,'Y');
            INSERT INTO {$this->table} (`id`, `libelle_compte`, `bouclage`, `num_compte`, `validite`) 
                VALUES (8,'Marchandises','N',31000,'Y');
            INSERT INTO {$this->table} (`id`, `libelle_compte`, `bouclage`, `num_compte`, `validite`) 
                VALUES (9,'Fournisseurs_debiteurs','N',40900,'Y');
            INSERT INTO {$this->table} (`id`, `libelle_compte`, `bouclage`, `num_compte`, `validite`) 
                VALUES (10,'Clients','N',41100,'Y');
            INSERT INTO {$this->table} (`id`, `libelle_compte`, `bouclage`, `num_compte`, `validite`) 
                VALUES (11,'Debiteurs_divers','N',47110,'Y');
            INSERT INTO {$this->table} (`id`, `libelle_compte`, `bouclage`, `num_compte`, `validite`) 
                VALUES (12,'Crediteurs_divers','N',47120,'Y');
            INSERT INTO {$this->table} (`id`, `libelle_compte`, `bouclage`, `num_compte`, `validite`) 
                VALUES (13,'Emprunts_dettes','N',16000,'Y');
            INSERT INTO {$this->table} (`id`, `libelle_compte`, `bouclage`, `num_compte`, `validite`) 
                VALUES (14,'Fournisseurs_dettes','N',40100,'Y');
            INSERT INTO {$this->table} (`id`, `libelle_compte`, `bouclage`, `num_compte`, `validite`) 
                VALUES (15,'Fournisseurs_effets','N',40200,'Y');
            INSERT INTO {$this->table} (`id`, `libelle_compte`, `bouclage`, `num_compte`, `validite`) 
                VALUES (16,'Clients_crediteur','N',41900,'Y');
            INSERT INTO {$this->table} (`id`, `libelle_compte`, `bouclage`, `num_compte`, `validite`) 
                VALUES (17,'Depreciations_comptes_clients','N',49100,'Y');
            INSERT INTO {$this->table} (`id`, `libelle_compte`, `bouclage`, `num_compte`, `validite`) 
                VALUES (18,'Immobilisations','N',2,'Y');";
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