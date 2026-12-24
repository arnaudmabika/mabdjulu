<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

use App\Perso\SQLPerso;

/**
 * Tables complémentaires de la GRH (MabDJULU GRH) — 14 tables + indexes.
 *
 * Tables référentielles (déplacées depuis CreateRhTables, améliorées) :
 *   rh_categories, rh_fonctions, rh_services, rh_salaires, rh_carrieres
 *
 * Tables nouvelles (fiche employé) :
 *   rh_civilites, rh_enfants, rh_documents
 *
 * Tables nouvelles (rémunération) :
 *   rh_supplements, rh_primes
 *
 * Tables nouvelles (carrière / discipline) :
 *   rh_decorations, rh_evaluations, rh_sanctions, rh_previsualisations_disciplinaires
 */
class CreateRhTablesComplementaires extends Migration
{
    public function up()
    {
        $db = SQLPerso::sqlite3('');
        $forge = new Forge($db);

        // ══════════════════════════════════════════════════════════════
        //  RÉFÉRENTIELS (déplacés depuis CreateRhTables, améliorés)
        // ══════════════════════════════════════════════════════════════

        // ── Catégories ───────────────────────────────────────────────
        $forge->createTable('rh_categories', [
            'id'           => $this->integer(true),
            'intitule'     => $this->varchar(150) . ' NOT NULL',
            'qualificatif' => $this->varchar(150) . ' NOT NULL',
            'description'  => $this->text(),
            'validite'     => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'   => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'   => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ], [], ['unique' => [['intitule', 'qualificatif']]]);

        // ── Fonctions ────────────────────────────────────────────────
        $forge->createTable('rh_fonctions', [
            'id'           => $this->integer(true),
            'fonction'     => $this->varchar(150) . ' NOT NULL',
            'description'  => $this->text(),
            'validite'     => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'   => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'   => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ], [], ['unique' => [['fonction']]]);

        // ── Services ─────────────────────────────────────────────────
        $forge->createTable('rh_services', [
            'id'           => $this->integer(true),
            'intitule'     => $this->varchar(150) . ' NOT NULL',
            'description'  => $this->text(),
            'validite'     => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'   => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'   => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ], [], ['unique' => [['intitule']]]);

        // ── Grilles salariales ───────────────────────────────────────
        $forge->createTable('rh_salaires', [
            'id'             => $this->integer(true),
            'intitule'       => $this->varchar(150) . ' NOT NULL',
            'description'    => $this->text(),
            'salaire_base'   => 'REAL DEFAULT 0',
            'date_effet'     => $this->date(),
            'validite'       => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'     => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'     => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ], [], ['unique' => [['intitule']]]);

        // ── Carrières ────────────────────────────────────────────────
        $forge->createTable('rh_carrieres', [
            'id'              => $this->integer(true),
            'employe_id'      => 'INTEGER NOT NULL',
            'categorie_id'    => 'INTEGER',
            'poste_id'        => 'INTEGER',
            'fonction_id'     => 'INTEGER',
            'service_id'      => 'INTEGER',
            'intitule'        => $this->varchar(200) . ' NOT NULL',
            'date_nomination' => $this->date(),
            'date_cessation'  => $this->date(),
            'salaire_base'    => 'REAL DEFAULT 0',
            'salaire_baisse'  => 'REAL DEFAULT 0',
            'salaire_hausse'  => 'REAL DEFAULT 0',
            'explication'     => $this->text(),
            'validite'        => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ]);

        // ══════════════════════════════════════════════════════════════
        //  FICHE EMPLOYÉ (enfants, documents, civilités)
        // ══════════════════════════════════════════════════════════════

        // ── Civilités ────────────────────────────────────────────────
        $forge->createTable('rh_civilites', [
            'id'           => $this->integer(true),
            'libelle'      => $this->varchar(50) . ' NOT NULL',
            'abbreviation' => $this->varchar(20) . ' NOT NULL',
            'description'  => $this->text(),
            'ordre'        => 'INTEGER NOT NULL DEFAULT 0',
            'validite'     => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'   => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'   => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ], [], ['unique' => [['libelle']]]);

        // ── Enfants ──────────────────────────────────────────────────
        $forge->createTable('rh_enfants', [
            'id'             => $this->integer(true),
            'employe_id'     => 'INTEGER NOT NULL',
            'nom'            => $this->varchar(100) . ' NOT NULL',
            'prenom'         => $this->varchar(100),
            'genre'          => "VARCHAR(10) NOT NULL DEFAULT 'M'",
            'date_naissance' => $this->date(),
            'lieu_naissance' => $this->varchar(150),
            'est_charge'     => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'etudes'         => $this->varchar(150),
            'handicap'       => "CHAR(1) NOT NULL DEFAULT 'N'",
            'remarque'       => $this->text(),
            'validite'       => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'     => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'     => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ], [], [
            'unique' => [['employe_id', 'nom', 'date_naissance']],
        ]);

        // ── Documents ────────────────────────────────────────────────
        $forge->createTable('rh_documents', [
            'id'              => $this->integer(true),
            'employe_id'      => 'INTEGER NOT NULL',
            'titre'           => $this->varchar(200) . ' NOT NULL',
            'type_document'   => $this->varchar(50) . " NOT NULL DEFAULT 'autre'",
            'description'     => $this->text(),
            'fichier'         => $this->varchar(255),
            'date_depot'      => $this->date(),
            'date_expiration' => $this->date(),
            'remarque'        => $this->text(),
            'validite'        => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ]);

        // ══════════════════════════════════════════════════════════════
        //  RÉMUNÉRATION (suppléments, primes)
        // ══════════════════════════════════════════════════════════════

        // ── Suppléments (heures sup / indemnités) ────────────────────
        $forge->createTable('rh_supplements', [
            'id'              => $this->integer(true),
            'employe_id'      => 'INTEGER NOT NULL',
            'type_supplement' => $this->varchar(50) . " NOT NULL DEFAULT 'heures_sup'",
            'intitule'        => $this->varchar(150) . ' NOT NULL',
            'date_operation'  => $this->date(),
            'mois'            => 'INTEGER',
            'annee'           => 'INTEGER',
            'nombre_heures'   => 'REAL DEFAULT 0',
            'taux_horaire'    => 'REAL DEFAULT 0',
            'montant'         => 'REAL NOT NULL DEFAULT 0',
            'remarque'        => $this->text(),
            'statut'          => "VARCHAR(20) NOT NULL DEFAULT 'en_attente'",
            'valide_par'      => 'INTEGER',
            'date_validation' => $this->datetime(),
            'validite'        => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ], [], [
            'unique' => [['employe_id', 'type_supplement', 'mois', 'annee']],
        ]);

        // ── Primes ───────────────────────────────────────────────────
        $forge->createTable('rh_primes', [
            'id'              => $this->integer(true),
            'employe_id'      => 'INTEGER NOT NULL',
            'type_prime'      => $this->varchar(50) . " NOT NULL DEFAULT 'ad_hoc'",
            'intitule'        => $this->varchar(150) . ' NOT NULL',
            'date_operation'  => $this->date(),
            'mois'            => 'INTEGER',
            'annee'           => 'INTEGER',
            'montant'         => 'REAL NOT NULL DEFAULT 0',
            'est_imposable'   => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'motif'           => $this->text(),
            'statut'          => "VARCHAR(20) NOT NULL DEFAULT 'accordee'",
            'valide_par'      => 'INTEGER',
            'date_validation' => $this->datetime(),
            'validite'        => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ], [], [
            'unique' => [['employe_id', 'type_prime', 'mois', 'annee']],
        ]);

        // ══════════════════════════════════════════════════════════════
        //  CARRIÈRE / DISTINCTIONS
        // ══════════════════════════════════════════════════════════════

        // ── Décorations / Distinctions ───────────────────────────────
        $forge->createTable('rh_decorations', [
            'id'              => $this->integer(true),
            'employe_id'      => 'INTEGER NOT NULL',
            'type_decoration' => $this->varchar(50) . " NOT NULL DEFAULT 'citation'",
            'intitule'        => $this->varchar(200) . ' NOT NULL',
            'organisme'       => $this->varchar(200),
            'date_obtention'  => $this->date(),
            'date_expiration' => $this->date(),
            'niveau'          => $this->varchar(100),
            'description'     => $this->text(),
            'fichier'         => $this->varchar(255),
            'validite'        => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ]);

        // ── Évaluations / Entretiens ─────────────────────────────────
        $forge->createTable('rh_evaluations', [
            'id'               => $this->integer(true),
            'employe_id'       => 'INTEGER NOT NULL',
            'type_evaluation'  => $this->varchar(50) . " NOT NULL DEFAULT 'annuelle'",
            'date_evaluation'  => $this->date(),
            'annee_reference'  => 'INTEGER NOT NULL',
            'evaluateur'       => $this->varchar(200),
            'noteglobale'      => 'REAL',
            'appreciation'     => $this->text(),
            'points_forts'     => $this->text(),
            'points_ameliorer' => $this->text(),
            'objectifs'        => $this->text(),
            'decision'         => $this->varchar(100),
            'remarque'         => $this->text(),
            'validite'         => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'       => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'       => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ], [], [
            'unique' => [['employe_id', 'type_evaluation', 'annee_reference']],
        ]);

        // ══════════════════════════════════════════════════════════════
        //  DISCIPLINE
        // ══════════════════════════════════════════════════════════════

        // ── Sanctions disciplinaires ─────────────────────────────────
        $forge->createTable('rh_sanctions', [
            'id'              => $this->integer(true),
            'employe_id'      => 'INTEGER NOT NULL',
            'type_sanction'   => $this->varchar(50) . " NOT NULL DEFAULT 'avertissement'",
            'intitule'        => $this->varchar(200) . ' NOT NULL',
            'date_fait'       => $this->date(),
            'date_sanction'   => $this->date(),
            'description'     => $this->text(),
            'duree_jours'     => 'INTEGER',
            'decideur'        => $this->varchar(200),
            'piece_jointe'    => $this->varchar(255),
            'statut'          => "VARCHAR(20) NOT NULL DEFAULT 'active'",
            'validite'        => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ]);

        // ── Prévisualisations disciplinaires ──────────────────────────
        $forge->createTable('rh_previsualisations_disciplinaires', [
            'id'                 => $this->integer(true),
            'employe_id'         => 'INTEGER NOT NULL',
            'type_previs'        => $this->varchar(50) . " NOT NULL DEFAULT 'convocation'",
            'intitule'           => $this->varchar(200) . ' NOT NULL',
            'date_envoi'         => $this->date(),
            'date_reponse_prevue' => $this->date(),
            'date_reponse'       => $this->date(),
            'objet'              => $this->text(),
            'contenu'            => $this->text(),
            'reponse_employe'    => $this->text(),
            'decision_prise'     => $this->text(),
            'decision_finale'    => $this->varchar(100),
            'decideur'           => $this->varchar(200),
            'piece_jointe'       => $this->varchar(255),
            'statut'             => "VARCHAR(30) NOT NULL DEFAULT 'en_cours'",
            'validite'           => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'         => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'         => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ]);

        // ══════════════════════════════════════════════════════════════
        //  INDEX (toutes les 14 tables)
        // ══════════════════════════════════════════════════════════════

        // Référentiels
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_categories_validite ON rh_categories (validite)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_fonctions_validite ON rh_fonctions (validite)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_services_validite ON rh_services (validite)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_salaires_validite ON rh_salaires (validite)');

        // Carrières
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_carrieres_employe ON rh_carrieres (employe_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_carrieres_categorie ON rh_carrieres (categorie_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_carrieres_poste ON rh_carrieres (poste_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_carrieres_validite ON rh_carrieres (validite)');

        // Enfants
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_enfants_employe ON rh_enfants (employe_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_enfants_validite ON rh_enfants (validite)');

        // Documents
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_documents_employe ON rh_documents (employe_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_documents_type ON rh_documents (type_document)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_documents_validite ON rh_documents (validite)');

        // Suppléments
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_supplements_employe ON rh_supplements (employe_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_supplements_mois_annee ON rh_supplements (mois, annee)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_supplements_statut ON rh_supplements (statut)');

        // Primes
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_primes_employe ON rh_primes (employe_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_primes_mois_annee ON rh_primes (mois, annee)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_primes_statut ON rh_primes (statut)');

        // Décorations
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_decorations_employe ON rh_decorations (employe_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_decorations_validite ON rh_decorations (validite)');

        // Évaluations
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_evaluations_employe ON rh_evaluations (employe_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_evaluations_annee ON rh_evaluations (annee_reference)');

        // Sanctions
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_sanctions_employe ON rh_sanctions (employe_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_sanctions_statut ON rh_sanctions (statut)');

        // Prévisualisations disciplinaires
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_prevdisc_employe ON rh_previsualisations_disciplinaires (employe_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_prevdisc_statut ON rh_previsualisations_disciplinaires (statut)');
    }

    public function down()
    {
        $db = SQLPerso::sqlite3('');
        $forge = new Forge($db);

        $forge->dropTable('rh_previsualisations_disciplinaires');
        $forge->dropTable('rh_sanctions');
        $forge->dropTable('rh_evaluations');
        $forge->dropTable('rh_decorations');
        $forge->dropTable('rh_primes');
        $forge->dropTable('rh_supplements');
        $forge->dropTable('rh_documents');
        $forge->dropTable('rh_enfants');
        $forge->dropTable('rh_civilites');
        $forge->dropTable('rh_carrieres');
        $forge->dropTable('rh_salaires');
        $forge->dropTable('rh_services');
        $forge->dropTable('rh_fonctions');
        $forge->dropTable('rh_categories');
    }
}
