<?php

declare(strict_types=1);

namespace App\Extras\Auth;

use App\AppConfigurations;

/**
 * Service d'authentification neutre (étage « services »).
 *
 * Il ne dépend que d'un UserProviderInterface et de préférences optionnelles
 * déclarées dans AppConfigurations. Login reste une façade mince.
 */
final class AuthService implements AuthInterface
{
    public function __construct(
        private ?UserProviderInterface $provider = null
    ) {}

    public function provider(): UserProviderInterface
    {
        return $this->provider ??= new \App\Models\UsersModels();
    }

    public function definirProvider(UserProviderInterface $provider): self
    {
        $this->provider = $provider;
        return $this;
    }

    /**
     * Tente une authentification.
     *
     * @return array{0: mixed, 1: mixed, 2: object|null}
     */
    public function authentifier(string $identifiant, string $motDePasse): array
    {
        $resultat = $this->provider()->trouver($identifiant, $motDePasse);
        if (is_array($resultat) && ($resultat[0] ?? null) === true && isset($resultat[2]) && is_object($resultat[2])) {
            \App\Extras\EventDispatcher::dispatch('auth.login', $resultat[2]);
        } else {
            \App\Extras\EventDispatcher::dispatch('auth.login.failed', $identifiant);
        }
        return $resultat;
    }

    /**
     * Données de session issues de l'utilisateur : champs génériques puis
     * préférences applicatives déclarées dans AppConfigurations.
     *
     * @return array<string, mixed>
     */
    public function donneesSession(object $utilisateur): array
    {
        $donnees = $this->provider()->presenterSession($utilisateur);
        $preferences = $this->preferencesSession($utilisateur);

        return array_merge($donnees, $preferences);
    }

    /**
     * Construit les clés de session des préférences optionnelles.
     *
     * Le mapping `clé_session => colonne_users` vient de
     * AppConfigurations::PREFERENCES_UTILISATEUR. Les colonnes absentes de
     * l'utilisateur sont ignorées : le CORE reste utilisable avec un schéma
     * minimal (id, username, email, password, function, validite).
     *
     * @return array<string, mixed>
     */
    public function preferencesSession(object $utilisateur): array
    {
        return self::extrairePreferences($utilisateur, AppConfigurations::PREFERENCES_UTILISATEUR);
    }

    /**
     * @param array<string, string|array{colonne?: string, type?: string}> $mapping
     * @return array<string, mixed>
     */
    private static function extrairePreferences(object $utilisateur, array $mapping): array
    {
        $valeurs = get_object_vars($utilisateur);
        $session = [];

        foreach ($mapping as $cleSession => $regle) {
            $colonne = is_array($regle) ? (string) ($regle['colonne'] ?? '') : (string) $regle;
            if ($colonne === '' || !array_key_exists($colonne, $valeurs)) {
                continue;
            }
            $valeur = $valeurs[$colonne];
            if (is_array($regle) && ($regle['type'] ?? '') === 'bool_oui') {
                $valeur = $valeur === 'Y' || $valeur === true || $valeur === 1;
            }
            $session[$cleSession] = $valeur;
        }

        return $session;
    }
}
