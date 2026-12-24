<?php

declare(strict_types=1);

namespace App\Controllers;

/**
 * Page d'accueil et tableau de bord générique.
 *
 * Contrôleur par défaut du framework (AppConfigurations::CONTROLEUR_DEFAUT).
 * Il ne contient aucune logique métier : une application le remplace ou
 * l'étend pour afficher ses propres indicateurs.
 */
class Accueil extends BaseControllers
{
    /**
     * Change la langue d'affichage (FR/EN) puis revient à l'accueil.
     * Ex. : /accueil/langue/fr ou /accueil/langue/en
     */
    public function langue(string $langue = 'fr'): void
    {
        $langue = strtolower(trim((string) ($this->param(1) ?? $langue)));
        if (!in_array($langue, ['fr', 'en', 'us', 'es'], true)) {
            $langue = 'fr';
        }
        setSess('lang', $langue);
        redirect()->to('accueil');
    }

    /**
     * Tableau de bord affiché après connexion.
     */
    public function index(): void
    {
        $titrePage = \App\AppConfigurations::NOM_APPLICATION . ' | ' . laLang('accueil');
        $donnees = [
            'app'          => $this,
            'titre'        => $titrePage,
            'titre_ariane' => \App\AppConfigurations::NOM_APPLICATION . ' / ' . laLang('accueil'),
        ];

        viewsAll('accueil/index', $donnees);
    }
}
