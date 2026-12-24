<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

use App\Perso\SQLPerso;

/**
 * Table des comptabilités OHADA (base générale du projet).
 *
 * Chaque ligne correspond à une comptabilité OHADA créée à partir du
 * gabarit writable/tmp/MABDJULU/isuemunu_fictif.db ; le fichier SQLite
 * effectif vit dans writable/tmp/MABDJULU/{slug}/{slug}.db et la base
 * active est mémorisée en session (choix_bdd) — conventions du framework
 * (SQLPerso::sqlite3($bddName)).
 */
class CreateComptabilitesTable extends Migration
{
    protected string $table = 'comptabilites';
    protected bool $bdd = false;

    public function up(): void
    {
        // Base générale (isuemunu.db) : bddName null
        $db = SQLPerso::sqlite3($this->bdd ? (string) $this->bdd : null);
        $forge = new Forge($db);

        $sql = "CREATE TABLE IF NOT EXISTS {$this->table} (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `nom_compta` VARCHAR(100) NOT NULL UNIQUE,
            `slug_compta` VARCHAR(120) NOT NULL UNIQUE,
            `description_compta` TEXT DEFAULT NULL,
            `proprietaire_compta` VARCHAR(100) DEFAULT NULL,
            `date_creation_compta` DATE NOT NULL,
            `validite` CHAR(1) NOT NULL DEFAULT 'Y',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );";
        $forge->query($sql);

        // Index de recherche rapide sur les comptabilités actives
        $forge->query("CREATE INDEX IF NOT EXISTS idx_comptabilites_validite ON {$this->table} (validite);");
    }

    public function down(): void
    {
        $db = SQLPerso::sqlite3($this->bdd ? (string) $this->bdd : null);
        $db->exec("DROP TABLE IF EXISTS {$this->table};");
    }
}
