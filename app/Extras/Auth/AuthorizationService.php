<?php

declare(strict_types=1);

namespace App\Extras\Auth;

use App\AppConfigurations;
use App\Perso\RolesPerso;

/**
 * Politique d'autorisation du framework : routes publiques, rôle admin,
 * accès des non-admins. La configuration reste dans AppConfigurations.
 */
final class AuthorizationService
{
    public function estAdmin(): bool
    {
        return RolesPerso::estAdmin();
    }

    public function estRoutePublique(string $classe): bool
    {
        return AppConfigurations::estRoutePublique($classe);
    }

    public function accesNonAdminAutorise(string $classe, string $methode): bool
    {
        return AppConfigurations::accesNonAdminAutorise($classe, $methode);
    }

    public function estDashboard(string $classe): bool
    {
        return $classe === AppConfigurations::DASHBOARD;
    }

    public function estDeconnexion(string $classe, string $methode): bool
    {
        return $classe === 'login' && $methode === 'logout';
    }

    /** Un non-admin peut-il accéder à cette route ? */
    public function peutAccederNonAdmin(string $classe, string $methode): bool
    {
        return $this->estDeconnexion($classe, $methode)
            || $this->accesNonAdminAutorise($classe, $methode)
            || $this->estDashboard($classe)
            || $this->moduleAccessible($classe);
    }

    /** Contrôleur de module ouvert aux comptes non administrateurs (manifeste). */
    private function moduleAccessible(string $classe): bool
    {
        if (!class_exists(\MabDJULU\ModuleKit\Registre::class)) {
            return false;
        }

        return \MabDJULU\ModuleKit\Registre::obtenir()->accesNonAdmin($classe);
    }

    /** Une route publique déjà connectée doit-elle renvoyer au tableau de bord ? */
    public function doitRedirigerRoutePublique(string $methodeDeclaree): bool
    {
        return $methodeDeclaree === ''
            || strtolower($methodeDeclaree) === strtolower(AppConfigurations::METHODE_DEFAUT);
    }
}
