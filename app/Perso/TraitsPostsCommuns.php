<?php

declare(strict_types=1);

namespace App\Perso;

/**
 * Traitements POST communs aux contrôleurs.
 *
 * Regroupe les préférences d'affichage de l'utilisateur connecté et la
 * déconnexion. Les écritures passent par le Query Builder.
 */
trait TraitsPostsCommuns
{
    /**
     * Met à jour une préférence de l'utilisateur connecté.
     *
     * @param list<string> $colonnesAutorisees Colonnes modifiables.
     */
    protected function majPreferenceUtilisateur(string $colonne, mixed $valeur, array $colonnesAutorisees): void
    {
        if (!in_array($colonne, $colonnesAutorisees, true)) {
            return;
        }

        $pdo = \App\Perso\SQLPerso::sqlite3();
        if (!$pdo instanceof \PDO) {
            return;
        }

        $id = getSess('id_user');
        if ($id === null || $id === '') {
            return;
        }

        (new \App\Perso\MyQueryPerso3())
            ->update('users', [$colonne => $valeur])
            ->where(['id' => $id])
            ->execute($pdo, 'BOOL');
    }

    /**
     * Traite les formulaires de préférences envoyés en POST.
     */
    public function postsCommuns(): void
    {
        if (post()->has('LogOut') || post()->has('Deconnexion')) {
            logOut();
            return;
        }

        if (post()->has('Theme_affichage')) {
            try {
                $numero = intval($_POST['Theme_affichage']);
                $theme_affichage = match ($numero) {
                    3 => 'table-bordered',
                    2 => 'table-theme table-bordered',
                    default => 'table-theme',
                };

                $this->majPreferenceUtilisateur('tableau', $theme_affichage, ['tableau']);

                setSess('tableau_user', $theme_affichage);
                succesFlash((new \App\Perso\Language())->laLang('flash_tableaux_modifies'));
                recharge();
            } catch (\Throwable $e) {
                \App\Perso\ErreursPerso::catchError($e, true);
            }
        }

        if (post()->has('choix_couleurs')) {
            try {
                $choix_couleurs = valid()->input('choix_couleurs', 'trim|htmlspecialchars');
                $v = valid()->is_valide($choix_couleurs);
                if ($v !== true) {
                    mixFlash($v['erreur'], $v['id_erreur']);
                    return;
                }

                $this->majPreferenceUtilisateur('couleur', $choix_couleurs, ['couleur']);

                setSess('couleur_user', $choix_couleurs);
                succesFlash((new \App\Perso\Language())->laLang('flash_couleur_modifiee'));
                recharge();
            } catch (\Throwable $e) {
                \App\Perso\ErreursPerso::catchError($e, true);
            }
        }

        if (post()->has('Choix_police')) {
            try {
                $police_titre = valid()->input('Police_titre', 'trim|htmlspecialchars');
                $police_taille = valid()->numeric('Police_taille');
                $v = valid()->is_valide([$police_titre, $police_taille]);
                if ($v !== true) {
                    mixFlash($v['erreur'], $v['id_erreur']);
                    return;
                }

                $police = $police_titre . '|' . $police_taille;
                $this->majPreferenceUtilisateur('police', $police, ['police']);

                setSess('police_user', $police);
                setSess('police_titre', $police_titre);
                setSess('police_taille', $police_taille);
                succesFlash((new \App\Perso\Language())->laLang('flash_police_modifiee'));
                recharge();
            } catch (\Throwable $e) {
                \App\Perso\ErreursPerso::catchError($e, true);
            }
        }

        if (post()->has('defaut_parametre_theme')) {
            try {
                $choix_couleurs = 'linkedin-bg';
                $this->majPreferenceUtilisateur('couleur', $choix_couleurs, ['couleur']);

                setSess('couleur_user', $choix_couleurs);
                succesFlash((new \App\Perso\Language())->laLang('flash_couleur_modifiee'));
                recharge();
            } catch (\Throwable $e) {
                \App\Perso\ErreursPerso::catchError($e, true);
            }
        }

        if (!$this->sess->has('bar_fonction')) {
            $this->sess->set('bar_fonction', 'BAS');
        }
        if (post()->has('bar_fonction')) {
            $this->sess->set(
                'bar_fonction',
                ($this->post->get('bar_fonction') === 'BAS') ? 'BAS' : 'HAUT'
            );
        }
    }
}
