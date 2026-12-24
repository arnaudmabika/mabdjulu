<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\Http\AuthMiddleware;
use App\Perso\Http\RequetePerso;
use App\Perso\Http\ReponsePerso;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires du middleware d'authentification (AuthMiddleware).
 *
 * Utilise un sous-classe testable qui remplace les appels redirect() (qui
 * appellent exit()) par des flags vérifiables.
 */
final class AuthMiddlewareTest extends TestCase
{
    private static string $tmpCtrl = '';
    private RequetePerso $requete;
    private ReponsePerso $reponse;
    private TestableAuthMiddleware $middleware;
    private bool $nextAppele;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->requete = new RequetePerso(
            serveur: ['REQUEST_URI' => '/', 'REQUEST_METHOD' => 'GET']
        );
        $this->reponse = new ReponsePerso();
        $this->nextAppele = false;

        if (self::$tmpCtrl === '') {
            self::$tmpCtrl = sys_get_temp_dir() . '/mabdjulu_ctrl_test.php';
        }
        file_put_contents(self::$tmpCtrl, '<?php // ctrl');
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    private function appFake(array $config = []): object
    {
        $defaults = [
            'fichierControleur' => true,
            'classe' => 'accueil',
            'methode' => 'index',
            'param1' => null,
            'login' => 'login',
            'dashboard' => 'accueil',
        ];
        $config = array_merge($defaults, $config);
        $tmpCtrl = self::$tmpCtrl;

        return new class ($config, $tmpCtrl) {
            public function __construct(private array $cfg, private string $tmpCtrl) {}
            public function fichierControleur(): string
            {
                return $this->cfg['fichierControleur'] ? $this->tmpCtrl : '/x/x.php';
            }
            public function classe(): string { return $this->cfg['classe']; }
            public function methode(): string { return $this->cfg['methode']; }
            public function param(int $i): ?string { return $i === 1 ? $this->cfg['param1'] : null; }
            public function login(): string { return $this->cfg['login']; }
            public function dashboard(): string { return $this->cfg['dashboard']; }
        };
    }

    private function callMiddleware(array $config = []): void
    {
        $app = $this->appFake($config);
        $this->middleware = new TestableAuthMiddleware($app);
        $this->middleware->handle($this->requete, $this->reponse, function (): void {
            $this->nextAppele = true;
        });
    }

    // ── Non connecté ────────────────────────────────────────────────

    public function testNonConnecteRoutePriveeRedirigeVersLogin(): void
    {
        $this->callMiddleware(['classe' => 'accueil']);
        $this->assertFalse($this->nextAppele);
        $this->assertTrue($this->middleware->aRedirigeVersLogin);
    }

    public function testNonConnecteRoutePubliqueAfficheLogin(): void
    {
        $this->callMiddleware(['classe' => 'login', 'methode' => 'index']);
        $this->assertFalse($this->nextAppele);
        $this->assertTrue($this->middleware->aAfficheLogin);
    }

    // ── Connecté + route privée ─────────────────────────────────────

    public function testConnecteRoutePriveeAppelleLeNext(): void
    {
        $_SESSION['CONNEXION'] = 'oui';
        $_SESSION['role_user'] = 'admin';

        $this->callMiddleware(['classe' => 'accueil']);
        $this->assertTrue($this->nextAppele);
    }

    // ── Connecté + route publique ───────────────────────────────────

    public function testConnecteRoutePubliqueRedirigeVersDashboard(): void
    {
        $_SESSION['CONNEXION'] = 'oui';
        $_SESSION['role_user'] = 'admin';

        $this->callMiddleware(['classe' => 'login', 'methode' => '']);
        $this->assertFalse($this->nextAppele);
        $this->assertTrue($this->middleware->aRedirigeVersDashboard);
    }

    // ── Non-admin : tableau de bord uniquement ──────────────────────

    public function testNonAdminTableauDeBordAutorise(): void
    {
        $_SESSION['CONNEXION'] = 'oui';
        $_SESSION['role_user'] = 'utilisateur';

        $this->callMiddleware(['classe' => 'accueil', 'methode' => 'index']);
        $this->assertTrue($this->nextAppele);
    }

    public function testNonAdminRouteMetierRedirigeVersDashboard(): void
    {
        $_SESSION['CONNEXION'] = 'oui';
        $_SESSION['role_user'] = 'utilisateur';

        $this->callMiddleware(['classe' => 'articles', 'methode' => 'index']);
        $this->assertFalse($this->nextAppele);
        $this->assertTrue($this->middleware->aRedirigeVersDashboard);
    }

    public function testNonAdminNotificationsRefusees(): void
    {
        $_SESSION['CONNEXION'] = 'oui';
        $_SESSION['role_user'] = 'utilisateur';

        $this->callMiddleware(['classe' => 'notifications', 'methode' => 'index']);
        $this->assertFalse($this->nextAppele);
        $this->assertTrue($this->middleware->aRedirigeVersDashboard);
    }

    public function testNonAdminDeconnexionAutorisee(): void
    {
        $_SESSION['CONNEXION'] = 'oui';
        $_SESSION['role_user'] = 'utilisateur';

        $this->callMiddleware(['classe' => 'login', 'methode' => 'logout']);
        $this->assertTrue($this->nextAppele);
    }

    // ── Admin ───────────────────────────────────────────────────────

    public function testAdminATousLesAcces(): void
    {
        $_SESSION['CONNEXION'] = 'oui';
        $_SESSION['role_user'] = 'admin';

        $this->callMiddleware(['classe' => 'articles', 'methode' => 'index']);
        $this->assertTrue($this->nextAppele);
    }

    // ── Préférences personnelles : non ouvertes par défaut ──────────

    public function testNonAdminPreferencesPersonnellesRefusees(): void
    {
        $_SESSION['CONNEXION'] = 'oui';
        $_SESSION['role_user'] = 'utilisateur';

        $this->callMiddleware(['classe' => 'utilisateurs', 'methode' => 'theme']);
        $this->assertFalse($this->nextAppele);
        $this->assertTrue($this->middleware->aRedirigeVersDashboard);
    }
}

/**
 * Sous-classe testable : les redirect() sont remplacés par des flags.
 */
class TestableAuthMiddleware extends AuthMiddleware
{
    public bool $aRedirigeVersLogin = false;
    public bool $aAfficheLogin = false;
    public bool $aRedirigeVersDashboard = false;

    protected function afficherLogin(): void
    {
        $this->aAfficheLogin = true;
    }

    protected function redirigerVersLogin(): void
    {
        $this->aRedirigeVersLogin = true;
    }

    protected function redirigerVersDashboard(): void
    {
        $this->aRedirigeVersDashboard = true;
    }
}
