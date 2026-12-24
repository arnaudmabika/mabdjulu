<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

use App\Perso\SQLPerso;

/**
 * Création de la table produits — module d'exemple CRUD (section 35 de mabdjulu.html).
 */
class CreateProduitsTable extends Migration
{
    public function up()
    {
        $db = SQLPerso::sqlite3('');
        $forge = new Forge($db);

        $forge->createTable('produits', [
            'id'          => $this->integer(true),
            'nom'         => $this->varchar(150) . ' NOT NULL',
            'prix'        => 'REAL NOT NULL DEFAULT 0',
            'description' => $this->text(),
            'validite'    => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'  => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'  => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ]);
    }

    public function down()
    {
        $db = SQLPerso::sqlite3('');
        $forge = new Forge($db);

        $forge->dropTable('produits');
    }
}
