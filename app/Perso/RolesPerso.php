<?php

declare(strict_types=1);

namespace App\Perso;

/**
 * Gestion des rôles et des permissions, pilotée par les données de session.
 *
 * Rôles intégrés (du plus élevé au plus bas) :
 *   programmeur > admin > utilisateur > invite
 *
 * Le rôle courant est lu dans la session (clé 'role_user', avec repli sur
 * 'function_user') puis normalisé : casse insensible, alias ('user' →
 * 'utilisateur', 'admin' → 'admin'…), valeur absente ou inconnue → 'invite'.
 *
 * Les permissions se testent avec peut() contre une matrice configurable
 * ('*' = toutes les permissions). L'application peut surcharger la matrice
 * par défaut avec definirPermissions(). La hiérarchie fait que tout rôle
 * supérieur hérite des rôles et des permissions des rôles inférieurs.
 */
class RolesPerso
{
    /** Rôles intégrés du framework. */
    public const PROGRAMMEUR = 'programmeur';
    public const ADMIN       = 'admin';
    public const UTILISATEUR = 'utilisateur';
    public const INVITE      = 'invite';

    /** Clés de session utilisées. */
    public const SESSION_ROLE       = 'role_user';
    public const SESSION_FONCTION   = 'function_user';
    public const SESSION_CONNEXION  = 'CONNEXION';

    /** Valeur de session signifiant « connecté ». */
    public const CONNEXION_OUI = 'oui';

    /** Hiérarchie des rôles : un rôle supérieur hérite des rôles inférieurs. */
    protected const HIERARCHIE = [
        self::PROGRAMMEUR => 4,
        self::ADMIN       => 3,
        self::UTILISATEUR => 2,
        self::INVITE      => 1,
    ];

    /** Matrice neutre de repli (surchargée par AppConfigurations::ROLES_PERMISSIONS). */
    protected const PERMISSIONS = [
        self::PROGRAMMEUR => ['*'],
        self::ADMIN       => ['*'],
        self::UTILISATEUR => ['lire', 'creer', 'modifier', 'exporter'],
        self::INVITE      => ['lire'],
    ];

    /**
     * Hiérarchie effective : configuration applicative sinon repli neutre.
     *
     * @return array<string, int>
     */
    protected static function hierarchie(): array
    {
        if (class_exists(\App\AppConfigurations::class)) {
            return \App\AppConfigurations::ROLES_HIERARCHIE;
        }
        return self::HIERARCHIE;
    }

    /**
     * Permissions par défaut : configuration applicative sinon repli neutre.
     *
     * @return array<string, array<int, string>>
     */
    protected static function permissionsDefaut(): array
    {
        if (class_exists(\App\AppConfigurations::class)) {
            return \App\AppConfigurations::ROLES_PERMISSIONS;
        }
        return self::PERMISSIONS;
    }

    /** Alias des valeurs stockées (base, formulaire, session…) vers les rôles. */
    protected const ALIAS = [
        'programmeur'    => self::PROGRAMMEUR,
        'developpeur'    => self::PROGRAMMEUR,
        'developeur'     => self::PROGRAMMEUR,
        'admin'          => self::ADMIN,
        'administrateur' => self::ADMIN,
        'utilisateur'    => self::UTILISATEUR,
        'user'           => self::UTILISATEUR,
        'invite'         => self::INVITE,
        'invitee'        => self::INVITE,
        'guest'          => self::INVITE,
        'visiteur'       => self::INVITE,
        'visitor'        => self::INVITE,
    ];

    /**
     * Matrice surchargée par l'application (definirPermissions()).
     *
     * @var array<string, array<int, string>>|null
     */
    protected static ?array $permissionsPersonnalisees = null;

    /**
     * Normalise une valeur de rôle (base, session, formulaire…).
     *
     * @param string|int|null $role Valeur brute (ex. 'user', 'ADMIN', 'programmeur').
     * @return string Rôle normalisé parmi les rôles intégrés ; 'invite' si inconnu.
     */
    public static function normaliser(string|int|null $role): string
    {
        $cle = mb_strtolower(trim((string) ($role ?? '')));
        if ($cle === '') {
            return self::INVITE;
        }
        return self::ALIAS[$cle] ?? self::INVITE;
    }

    /**
     * Liste des rôles connus, du plus élevé au plus bas.
     *
     * @return array<int, string>
     */
    public static function roles(): array
    {
        return array_keys(self::hierarchie());
    }

    /**
     * Niveau hiérarchique d'un rôle (4 = programmeur … 1 = invite).
     */
    public static function niveau(string $role): int
    {
        return self::hierarchie()[self::normaliser($role)] ?? 1;
    }

    /**
     * L'utilisateur est-il connecté (session CONNEXION === 'oui') ?
     */
    public static function estConnecte(): bool
    {
        return getSess(self::SESSION_CONNEXION) === self::CONNEXION_OUI;
    }

    /**
     * Rôle courant, normalisé : clé 'role_user' en session, repli sur 'function_user'.
     */
    public static function role(): string
    {
        $role = getSess(self::SESSION_ROLE);
        if (!is_string($role) || trim($role) === '') {
            $role = getSess(self::SESSION_FONCTION);
        }
        return self::normaliser($role);
    }

    /**
     * L'utilisateur a-t-il l'un des rôles donnés ?
     *
     * La hiérarchie s'applique : un programmeur est aussi admin, utilisateur et invite.
     */
    public static function estRole(string ...$roles): bool
    {
        if (!self::estConnecte()) {
            return false;
        }
        $niveau = self::niveau(self::role());
        foreach ($roles as $role) {
            if ($niveau >= self::niveau($role)) {
                return true;
            }
        }
        return false;
    }

    /** Raccourcis par rôle (hiérarchie incluse). */
    public static function estProgrammeur(): bool
    {
        return self::estRole(self::PROGRAMMEUR);
    }

    public static function estAdmin(): bool
    {
        return self::estRole(self::ADMIN);
    }

    public static function estUtilisateur(): bool
    {
        return self::estRole(self::UTILISATEUR);
    }

    public static function estInvite(): bool
    {
        return self::estRole(self::INVITE);
    }

    /**
     * Matrice de permissions effective (surcharge de l'application sinon défaut),
     * ou liste des permissions d'un rôle précis.
     *
     * @return array<string, array<int, string>>|array<int, string>
     */
    public static function permissions(?string $role = null): array
    {
        $matrice = self::$permissionsPersonnalisees ?? self::permissionsDefaut();
        if ($role === null) {
            return $matrice;
        }
        return $matrice[self::normaliser($role)] ?? [];
    }

    /**
     * Surcharge la matrice de permissions de l'application.
     *
     * @param array<string, array<int, string>>|null $matrice Matrice rôle → permissions ;
     *                                                       null pour revenir à la matrice par défaut.
     */
    public static function definirPermissions(?array $matrice): void
    {
        self::$permissionsPersonnalisees = $matrice;
    }

    /**
     * L'utilisateur a-t-il la permission demandée ?
     *
     * '*' accorde toutes les permissions. Les permissions sont héritées via la
     * hiérarchie : un admin possède aussi celles de l'utilisateur et de l'invite.
     */
    public static function peut(string $permission): bool
    {
        if (!self::estConnecte()) {
            return false;
        }
        $role = self::role();
        if (in_array('*', self::permissions($role), true)) {
            return true;
        }
        $niveau = self::niveau($role);
        foreach (self::roles() as $autre) {
            if (self::niveau($autre) <= $niveau
                && in_array($permission, self::permissions($autre), true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Bloque l'action (message flash + redirection) si l'utilisateur n'a aucun
     * des rôles donnés.
     */
    public static function exigerRole(string ...$roles): void
    {
        if (!self::estRole(...$roles)) {
            self::refuser((new Language())->laLang('refus_role_insuffisant'));
        }
    }

    /**
     * Bloque l'action (message flash + redirection) si la permission est absente.
     */
    public static function exigerPermission(string $permission): void
    {
        if (!self::peut($permission)) {
            self::refuser((new Language())->laLang('refus_permission_requise', null, $permission));
        }
    }

    /**
     * Bloque l'accès (message flash + redirection) si l'utilisateur n'est pas connecté.
     */
    public static function exigerConnecte(): void
    {
        if (!self::estConnecte()) {
            self::refuser((new Language())->laLang('refus_connexion_requise'));
        }
    }

    /**
     * Pose un message flash puis redirige vers l'accueil (repli silencieux en CLI
     * afin de ne pas émettre d'en-têtes HTTP pendant les tests).
     */
    protected static function refuser(string $message): void
    {
        setFlash('erreur', ErreursPerso::danger($message));
        if (PHP_SAPI !== 'cli' && function_exists('redirect')) {
            redirect()->to('accueil');
        }
    }
}
