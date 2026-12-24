<?php

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

class CreateLibellesTable extends Migration
{
    protected string $table = "libelles";
    protected string $bdd = ".isuemunu_perso";

    public function up()
    {
        try {
            $db = \App\Perso\SQLPerso::sqlite3($this->bdd);
            $forge = new Forge($db);

            $sql = "CREATE TABLE {$this->table} (
                `id`    INTEGER,
                `libelle`   VARCHAR(250) NOT NULL,
                `date_operation`    DATE NOT NULL,
                `validite`  TEXT NOT NULL DEFAULT ('Y'),
                
                `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY(`id` AUTOINCREMENT)
            );
            INSERT INTO {$this->table} (`id`,`libelle`,`date_operation`,`validite`) 
                VALUES (1,'Virement pour le compte Caisse','03-05-2017','Y'),
                     (2,'Pour nos stocks','03-05-2017','Y'),
                     (3,'Dons venant de ONG MAB','03-05-2017','N'),
                     (4,'Transport du personnel','03-05-2017','Y'),
                     (5,'Transport du DRH (Déplacements du mois)','03-05-2017','Y'),
                     (6,'Paiement de la TVA du mois dernier','03-05-2017','Y'),
                     (7,'Outils de bureau','03-05-2017','Y'),
                     (8,'Vente de marchandises','03-05-2017','Y'),
                     (9,'Retour de marchandises','03-05-2017','Y'),
                     (11,'Provisions de ce mois','03-05-2017','Y'),
                     (12,'Besoins divers','03-05-2017','Y'),
                     (13,'Comptes réseaux téléphoniques (Airtel Money, Flooz, etc.)','03-05-2017','Y'),
                     (14,'Jetons de présence','03-05-2017','Y'),
                     (16,'Apports de fonds','2017-07-14','Y'),
                     (17,'Retraits de fonds','2017-07-14','Y'),
                     (18,'Emprunts','2017-07-14','Y'),
                     (19,'Remboursements','2017-07-14','Y'),
                     (20,'Acquisition d &eacute;quipements','2017-07-14','Y'),
                     (21,'Cession d &eacute;quipements','2017-07-14','Y'),
                     (22,'Achat de marchandises','2017-07-20','Y'),
                     (23,'Vente de biens et services','2017-07-20','Y'),
                     (24,'Avance et Acompte vers&eacute;s au personnel','2018-03-03','Y'),
                     (25,'R&egrave;glement du client','2018-04-06','Y'),
                     (26,'Liquidation de TVA','2018-10-01','Y'),
                     (27,'Paiement de la TVA','2018-10-01','Y'),
                     (28,'R&egrave;glement facture fournisseur','2019-09-11','Y');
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