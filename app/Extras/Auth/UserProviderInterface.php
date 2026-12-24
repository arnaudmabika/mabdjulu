<?php

declare(strict_types=1);

namespace App\Extras\Auth;

/**
 * Contrat d'un fournisseur d'utilisateurs pour l'authentification.
 *
 * Le CORE ne connaît que ce contrat : une application peut remplacer la
 * source des comptes (table, annuaire LDAP, API…) sans modifier Login.
 */
interface UserProviderInterface
{
    /**
     * Recherche un utilisateur et vérifie son mot de passe.
     *
     * Retourne [message, champ_erreur, utilisateur|null] :
     * - succès : [true, true, objet utilisateur] ;
     * - échec  : [message traduit, sélecteur du champ, null].
     *
     * @return array{0: mixed, 1: mixed, 2: object|null}
     */
    public function trouver(string $identifiant, string $motDePasse): array;

    /**
     * Champs génériques de l'utilisateur à placer en session.
     *
     * @return array<string, mixed>
     */
    public function presenterSession(object $utilisateur): array;
}
