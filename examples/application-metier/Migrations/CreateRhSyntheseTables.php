<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

use App\Perso\SQLPerso;

/**
 * Tables de synthèse pour la fiche employé — reporting RH complet.
 *
 * 1. rh_cat_corps_echelon     : Catégorie, corps, échelon, grade, index
 * 2. rh_affectations_annuelles : Postes, fonctions, direction/service par année
 * 3. rh_formations_annuelles   : Promotions, stages, formations, séminaires, bains linguistiques
 * 4. rh_evaluations_annuelles  : Notes détaillées : assiduité, ponctualité, qualité
 * 5. rh_decorations_annuelles  : Médaille du travail / bronze / argent / or
 * 6. rh_decisions_admin        : Licenciement, promotions, mutations, autre
 * 7. rh_sanctions_annuelles    : Avertissements, blâmes, mise à pied, mutation/rétrogradation
 */
class CreateRhSyntheseTables extends Migration
{
    public function up()
    {
        $db = SQLPerso::sqlite3('');
        $forge = new Forge($db);

        // ══════════════════════════════════════════════════════════════
        //  1. CATÉGORIE / CORPS / ÉCHELON / GRADE
        // ══════════════════════════════════════════════════════════════
        $forge->createTable('rh_cat_corps_echelon', [
            'id'              => $this->integer(true),
            'employe_id'      => 'INTEGER NOT NULL',
            'annee'           => 'INTEGER NOT NULL',
            'categorie'       => $this->varchar(100),
            'corps'           => $this->varchar(150),
            'echelon'         => $this->varchar(100),
            'grade'           => $this->varchar(150),
            'indice'          => $this->varchar(50),
            'echelle'         => $this->varchar(50),
            'matricule'       => $this->varchar(50),
            'solde'           => 'REAL DEFAULT 0',
            'date_effet'      => $this->date(),
            'validite'        => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ], [], [
            'unique' => [['employe_id', 'annee']],
        ]);

        // ══════════════════════════════════════════════════════════════
        //  2. AFFECTATIONS ANNUELLES (postes, fonctions, direction/service)
        // ══════════════════════════════════════════════════════════════
        $forge->createTable('rh_affectations_annuelles', [
            'id'              => $this->integer(true),
            'employe_id'      => 'INTEGER NOT NULL',
            'annee'           => 'INTEGER NOT NULL',
            'poste'           => $this->varchar(150),
            'fonction'        => $this->varchar(150),
            'direction'       => $this->varchar(150),
            'service'         => $this->varchar(150),
            'lieu_affectation' => $this->varchar(200),
            'date_effet'      => $this->date(),
            'date_fin'        => $this->date(),
            'motif'           => $this->text(),
            'validite'        => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ]);

        // ══════════════════════════════════════════════════════════════
        //  3. FORMATIONS ANNUELLES
        // ══════════════════════════════════════════════════════════════
        $forge->createTable('rh_formations_annuelles', [
            'id'              => $this->integer(true),
            'employe_id'      => 'INTEGER NOT NULL',
            'annee'           => 'INTEGER NOT NULL',
            'type_formation'  => $this->varchar(50) . " NOT NULL DEFAULT 'formation'",
            'intitule'        => $this->varchar(200) . ' NOT NULL',
            'organisme'       => $this->varchar(200),
            'duree_jours'     => 'INTEGER',
            'duree_heures'    => 'INTEGER',
            'date_debut'      => $this->date(),
            'date_fin'        => $this->date(),
            'lieu'            => $this->varchar(200),
            'resultat'        => $this->varchar(100),
            'certificat'      => "CHAR(1) NOT NULL DEFAULT 'N'",
            'observation'     => $this->text(),
            'validite'        => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ]);

        // ══════════════════════════════════════════════════════════════
        //  4. ÉVALUATIONS ANNUELLES DÉTAILLÉES
        // ══════════════════════════════════════════════════════════════
        $forge->createTable('rh_evaluations_annuelles', [
            'id'              => $this->integer(true),
            'employe_id'      => 'INTEGER NOT NULL',
            'annee'           => 'INTEGER NOT NULL',
            'assiduite'       => 'REAL DEFAULT 0',
            'ponctualite'     => 'REAL DEFAULT 0',
            'qualite_service' => 'REAL DEFAULT 0',
            'quantite_travail' => 'REAL DEFAULT 0',
            'esprit_equipe'   => 'REAL DEFAULT 0',
            'initiative'      => 'REAL DEFAULT 0',
            'note_finale'     => 'REAL DEFAULT 0',
            'apreciation'     => $this->text(),
            'decision'        => $this->varchar(150),
            'evaluateur'      => $this->varchar(200),
            'date_evaluation' => $this->date(),
            'validite'        => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ], [], [
            'unique' => [['employe_id', 'annee']],
        ]);

        // ══════════════════════════════════════════════════════════════
        //  5. DÉCORATIONS ANNUELLES (médaillées)
        // ══════════════════════════════════════════════════════════════
        $forge->createTable('rh_decorations_annuelles', [
            'id'              => $this->integer(true),
            'employe_id'      => 'INTEGER NOT NULL',
            'annee'           => 'INTEGER NOT NULL',
            'type_decoration' => $this->varchar(100),
            'intitule'        => $this->varchar(200),
            'medaille_travail' => "CHAR(1) NOT NULL DEFAULT 'N'",
            'medaille_bronze' => "CHAR(1) NOT NULL DEFAULT 'N'",
            'medaille_argent' => "CHAR(1) NOT NULL DEFAULT 'N'",
            'medaille_or'     => "CHAR(1) NOT NULL DEFAULT 'N'",
            'organisme'       => $this->varchar(200),
            'date_obtention'  => $this->date(),
            'observation'     => $this->text(),
            'validite'        => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ]);

        // ══════════════════════════════════════════════════════════════
        //  6. DÉCISIONS ADMINISTRATIVES
        // ══════════════════════════════════════════════════════════════
        $forge->createTable('rh_decisions_admin', [
            'id'              => $this->integer(true),
            'employe_id'      => 'INTEGER NOT NULL',
            'annee'           => 'INTEGER NOT NULL',
            'type_decision'   => $this->varchar(50) . " NOT NULL DEFAULT 'autre'",
            'intitule'        => $this->varchar(200) . ' NOT NULL',
            'description'     => $this->text(),
            'date_decision'   => $this->date(),
            'decideur'        => $this->varchar(200),
            'reference'       => $this->varchar(100),
            'piece_jointe'    => $this->varchar(255),
            'validite'        => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'      => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ]);

        // ══════════════════════════════════════════════════════════════
        //  7. SANCTIONS ANNUELLES DÉTAILLÉES
        // ══════════════════════════════════════════════════════════════
        $forge->createTable('rh_sanctions_annuelles', [
            'id'                    => $this->integer(true),
            'employe_id'            => 'INTEGER NOT NULL',
            'annee'                 => 'INTEGER NOT NULL',
            'type_sanction'         => $this->varchar(50) . " NOT NULL DEFAULT 'avertissement'",
            'intitule'              => $this->varchar(200),
            'date_fait'             => $this->date(),
            'date_sanction'         => $this->date(),
            'avertissement'         => "CHAR(1) NOT NULL DEFAULT 'N'",
            'blame'                 => "CHAR(1) NOT NULL DEFAULT 'N'",
            'mise_a_pied_disc'      => "CHAR(1) NOT NULL DEFAULT 'N'",
            'mutation_disciplinaire' => "CHAR(1) NOT NULL DEFAULT 'N'",
            'retrogradation'        => "CHAR(1) NOT NULL DEFAULT 'N'",
            'description'           => $this->text(),
            'decideur'              => $this->varchar(200),
            'duree_jours'           => 'INTEGER',
            'validite'              => "CHAR(1) NOT NULL DEFAULT 'Y'",
            'created_at'            => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
            'updated_at'            => $this->datetime() . ' DEFAULT CURRENT_TIMESTAMP',
        ]);

        // ── Index ──────────────────────────────────────────────────
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_cat_corps_employe ON rh_cat_corps_echelon (employe_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_cat_corps_annee ON rh_cat_corps_echelon (annee)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_affect_ann_employe ON rh_affectations_annuelles (employe_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_affect_ann_annee ON rh_affectations_annuelles (annee)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_form_ann_employe ON rh_formations_annuelles (employe_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_form_ann_annee ON rh_formations_annuelles (annee)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_eval_ann_employe ON rh_evaluations_annuelles (employe_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_eval_ann_annee ON rh_evaluations_annuelles (annee)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_dec_ann_employe ON rh_decorations_annuelles (employe_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_dec_ann_annee ON rh_decorations_annuelles (annee)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_dec_admin_employe ON rh_decisions_admin (employe_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_dec_admin_annee ON rh_decisions_admin (annee)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_san_ann_employe ON rh_sanctions_annuelles (employe_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_rh_san_ann_annee ON rh_sanctions_annuelles (annee)');
    }

    public function down()
    {
        $db = SQLPerso::sqlite3('');
        $forge = new Forge($db);

        $forge->dropTable('rh_sanctions_annuelles');
        $forge->dropTable('rh_decisions_admin');
        $forge->dropTable('rh_decorations_annuelles');
        $forge->dropTable('rh_evaluations_annuelles');
        $forge->dropTable('rh_formations_annuelles');
        $forge->dropTable('rh_affectations_annuelles');
        $forge->dropTable('rh_cat_corps_echelon');
    }
}
