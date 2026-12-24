<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\RolesPerso;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires du moteur de rôles et permissions (piloté par la session).
 */
final class RolesPersoTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
        // Construit le singleton SessionManager (session_start) AVANT toute écriture :
        // session_start() réinitialise $_SESSION au premier démarrage, ce qui
        // effacerait les clés posées manuellement avant sa construction.
        session();
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        RolesPerso::definirPermissions(null); // retour à la matrice par défaut
    }

    /** Connecte un utilisateur avec le rôle donné (session). */
    private function connecter(string $role): void
    {
        $_SESSION['CONNEXION'] = 'oui';
        $_SESSION['role_user'] = $role;
    }

    public function testNormaliser(): void
    {
        $this->assertSame('programmeur', RolesPerso::normaliser('PROGRAMMEUR'));
        $this->assertSame('programmeur', RolesPerso::normaliser('developpeur'));
        $this->assertSame('admin', RolesPerso::normaliser('Administrateur'));
        $this->assertSame('utilisateur', RolesPerso::normaliser('user'));
        $this->assertSame('utilisateur', RolesPerso::normaliser('UTILISATEUR'));
        $this->assertSame('invite', RolesPerso::normaliser('guest'));
        $this->assertSame('invite', RolesPerso::normaliser(''));
        $this->assertSame('invite', RolesPerso::normaliser(null));
        $this->assertSame('invite', RolesPerso::normaliser('inconnu'));
    }

    public function testRolesEtNiveaux(): void
    {
        $this->assertSame(['programmeur', 'admin', 'utilisateur', 'invite'], RolesPerso::roles());
        $this->assertSame(4, RolesPerso::niveau('programmeur'));
        $this->assertSame(3, RolesPerso::niveau('admin'));
        $this->assertSame(2, RolesPerso::niveau('utilisateur'));
        $this->assertSame(1, RolesPerso::niveau('invite'));
        $this->assertSame(1, RolesPerso::niveau('inconnu'));
    }

    public function testRoleDepuisSession(): void
    {
        $this->connecter('admin');
        $this->assertSame('admin', RolesPerso::role());
    }

    public function testRoleRepliSurFunctionUser(): void
    {
        // Ancienne session : pas de 'role_user', repli sur 'function_user' normalisé
        $_SESSION['CONNEXION'] = 'oui';
        $_SESSION['function_user'] = 'user';
        $this->assertSame('utilisateur', RolesPerso::role());
    }

    public function testNonConnecte(): void
    {
        $this->assertFalse(RolesPerso::estConnecte());
        $this->assertSame('invite', RolesPerso::role());
        $this->assertFalse(RolesPerso::estRole('admin'));
        $this->assertFalse(RolesPerso::peut('lire'));
    }

    public function testEstRoleEtHierarchie(): void
    {
        $this->connecter('programmeur');
        $this->assertTrue(RolesPerso::estProgrammeur());
        $this->assertTrue(RolesPerso::estAdmin());
        $this->assertTrue(RolesPerso::estUtilisateur());
        $this->assertTrue(RolesPerso::estInvite());
        $this->assertTrue(RolesPerso::estRole('admin', 'programmeur'));
    }

    public function testHierarchieInferieureRefusee(): void
    {
        $this->connecter('utilisateur');
        $this->assertTrue(RolesPerso::estRole('utilisateur'));
        $this->assertTrue(RolesPerso::estRole('invite'));
        $this->assertFalse(RolesPerso::estRole('admin'));
        $this->assertFalse(RolesPerso::estRole('programmeur'));
        $this->assertFalse(RolesPerso::estAdmin());
        $this->assertFalse(RolesPerso::estProgrammeur());
    }

    public function testPeutMatriceParDefaut(): void
    {
        $this->connecter('utilisateur');
        $this->assertTrue(RolesPerso::peut('lire'));
        $this->assertTrue(RolesPerso::peut('creer'));
        $this->assertTrue(RolesPerso::peut('modifier'));
        $this->assertTrue(RolesPerso::peut('exporter'));
        $this->assertTrue(RolesPerso::peut('demander'));
        $this->assertFalse(RolesPerso::peut('valider'));
        $this->assertFalse(RolesPerso::peut('supprimer'));
        $this->assertFalse(RolesPerso::peut('generer'));
        $this->assertFalse(RolesPerso::peut('attribuer'));

        $this->connecter('invite');
        $this->assertTrue(RolesPerso::peut('lire'));
        $this->assertFalse(RolesPerso::peut('creer'));
        $this->assertFalse(RolesPerso::peut('exporter'));
    }

    public function testPermissionsReserveesAuxResponsables(): void
    {
        // valider / generer / supprimer / attribuer : programmeur et admin uniquement
        foreach (['valider', 'generer', 'supprimer', 'attribuer'] as $permission) {
            $this->connecter('utilisateur');
            $this->assertFalse(RolesPerso::peut($permission), "utilisateur ne doit pas pouvoir {$permission}");

            $this->connecter('admin');
            $this->assertTrue(RolesPerso::peut($permission), "admin doit pouvoir {$permission}");

            $this->connecter('programmeur');
            $this->assertTrue(RolesPerso::peut($permission), "programmeur doit pouvoir {$permission}");
        }
    }

    public function testPeutWildcardPourResponsables(): void
    {
        $this->connecter('admin');
        $this->assertTrue(RolesPerso::peut('nimporte_quelle_permission'));
        $this->connecter('programmeur');
        $this->assertTrue(RolesPerso::peut('nimporte_quelle_permission'));
    }

    public function testDefinirPermissions(): void
    {
        RolesPerso::definirPermissions([
            'programmeur' => ['*'],
            'admin'       => ['*'],
            'utilisateur' => ['lire'],
            'invite'      => [],
        ]);

        $this->connecter('utilisateur');
        $this->assertTrue(RolesPerso::peut('lire'));
        $this->assertFalse(RolesPerso::peut('creer'));

        // Retour à la matrice par défaut
        RolesPerso::definirPermissions(null);
        $this->assertTrue(RolesPerso::peut('creer'));
    }

    public function testExigerRoleAutorise(): void
    {
        $this->connecter('admin');
        RolesPerso::exigerRole('admin'); // aucun blocage
        $this->addToAssertionCount(1);
    }

    public function testExigerRoleRefusePoseFlash(): void
    {
        $this->connecter('utilisateur');
        RolesPerso::exigerRole('programmeur', 'admin');
        $flash = getFlash('erreur');
        $this->assertIsString($flash);
        $this->assertStringContainsString('Accès refusé', (string) $flash);
    }

    public function testExigerPermissionRefusePoseFlash(): void
    {
        $this->connecter('utilisateur');
        RolesPerso::exigerPermission('valider');
        $this->assertStringContainsString('permission', (string) getFlash('erreur'));
    }

    public function testExigerConnecteRefusePoseFlash(): void
    {
        RolesPerso::exigerConnecte();
        $this->assertStringContainsString('connecter', (string) getFlash('erreur'));
    }
}
