<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreatePlanComptableTable extends Migration
{
    protected string $table = "plan_comptable";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`    INTEGER,
                `masses`    varchar(40) NOT NULL,
                `codification`  varchar(4) NOT NULL,
                `postes`    varchar(250) NOT NULL,
                `validite`  text NOT NULL DEFAULT 'Y',
                
                `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY(`id` AUTOINCREMENT)
            );
            INSERT INTO {$this->table} (`id`,`masses`,`codification`,`postes`,`validite`) 
                VALUES (1,'Capitaux durables','1A','Capital','Y'),
                     (2,'Capitaux durables','1B','Résultat','Y'),
                     (3,'Capitaux durables','1C','Emprunts','Y'),
                     (4,'Immobilisations','2A','Equipements, matériel','Y'),
                     (5,'Stocks et en-cours','3A','Marchandises','Y'),
                     (6,'Stocks et en-cours','3B','Produits fabriqués','Y'),
                     (7,'Stocks et en-cours','3C','Produits et travaux en cours','Y'),
                     (8,'Dettes et créances courantes','4A','Fournisseurs et autres dettes','Y'),
                     (9,'Dettes et créances courantes','4B','Clients et autres créances','Y'),
                     (10,'Trésorerie','5A','Chèques postaux','Y'),
                     (11,'Trésorerie','5B','Banques','Y'),
                     (12,'Trésorerie','5C','Caisse','Y'),
                     (13,'Trésorerie','5D','Virement de fonds','Y'),
                     (14,'Charges','6A','Achats','Y'),
                     (15,'Charges','6B','Transports','Y'),
                     (16,'Charges','6C','Variation de stocks','Y'),
                     (17,'Charges','6D','Variation en-cours commercial','Y'),
                     (18,'Charges','6E','Imp&ocirc;ts','Y'),
                     (19,'Charges','6F','Autres charges','Y'),
                     (20,'Charges','6G','Charges de personnel','Y'),
                     (21,'Charges','6H','Charges financières','Y'),
                     (22,'Charges','6I','Charges calculées d amortissements','Y'),
                     (23,'Produits','7A','Ventes','Y'),
                     (24,'Produits','7B','Variation des stocks','Y'),
                     (25,'Produits','7C','Variation en-cours commercial','Y'),
                     (26,'Produits','7D','Autres produits','Y');
            ";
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