<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Perso\Database\Migrations\Forge;
use App\Perso\Database\Migrations\Migration;

/**
 * Migration : index de performance des tables RH + users.
 *
 * Crée les index couvrant les requêtes chaudes de l'application (listes,
 * pointages, congés, paie). Idempotent : CREATE INDEX IF NOT EXISTS.
 */
class AddRhIndexes extends Migration
{
    /** @var string[] Définitions « nom|table|colonnes » des 18 index. */
    private const INDEXES = [
        'idx_rh_employes_validite_statut|rh_employes|validite, statut',
        'idx_rh_employes_matricule|rh_employes|matricule',
        'idx_rh_employes_nom|rh_employes|nom',
        'idx_rh_employes_departement|rh_employes|departement_id',
        'idx_rh_employes_poste|rh_employes|poste_id',
        'idx_rh_employes_type_contrat|rh_employes|type_contrat',
        'idx_rh_presences_date_jour|rh_presences|date_jour',
        'idx_rh_presences_employe|rh_presences|employe_id',
        'idx_rh_conges_statut_validite|rh_conges|statut, validite',
        'idx_rh_conges_employe|rh_conges|employe_id',
        'idx_rh_paies_mois_annee|rh_paies|mois, annee',
        'idx_rh_paies_employe|rh_paies|employe_id',
        'idx_rh_departements_validite|rh_departements|validite',
        'idx_rh_postes_departement|rh_postes|departement_id',
        'idx_produits_validite|produits|validite',
        'idx_users_function|users|function',
        'idx_users_email|users|email',
        'idx_users_validite|users|validite',
    ];

    public function up()
    {
        foreach (self::INDEXES as $definition) {
            [$nom, $table, $colonnes] = explode('|', $definition);
            try {
                $this->db->exec("CREATE INDEX IF NOT EXISTS {$nom} ON {$table} ({$colonnes})");
            } catch (\PDOException $e) {
                // Table absente (base non-RH, ex. comptabilité seule) :
                // l'index n'a pas de sens, on passe sans bloquer la migration.
                if (!str_contains($e->getMessage(), 'no such table')) {
                    throw $e;
                }
            }
        }
    }

    public function down()
    {
        foreach (self::INDEXES as $definition) {
            [$nom] = explode('|', $definition);
            $this->db->exec("DROP INDEX IF EXISTS {$nom}");
        }
    }
}
