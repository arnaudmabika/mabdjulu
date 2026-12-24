<?php

declare(strict_types=1);

namespace Tests;

use App\Extras\Auth\AuthorizationService;
use App\Perso\Http\AuthMiddleware;
use PHPUnit\Framework\TestCase;
use stdClass;

final class AuthorizationServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testRoutesPubliquesEtDashboard(): void
    {
        $service = new AuthorizationService();

        $this->assertTrue($service->estRoutePublique('login'));
        $this->assertFalse($service->estRoutePublique('articles'));
        $this->assertTrue($service->estDashboard('accueil'));
        $this->assertFalse($service->estDashboard('articles'));
    }

    public function testAccesNonAdmin(): void
    {
        $_SESSION['role_user'] = 'utilisateur';
        $service = new AuthorizationService();

        $this->assertFalse($service->estAdmin());
        $this->assertTrue($service->peutAccederNonAdmin('accueil', 'index'));
        $this->assertTrue($service->peutAccederNonAdmin('login', 'logout'));
        $this->assertFalse($service->peutAccederNonAdmin('articles', 'index'));
    }

    public function testRedirectionRoutePubliqueConnectee(): void
    {
        $service = new AuthorizationService();

        $this->assertTrue($service->doitRedirigerRoutePublique(''));
        $this->assertTrue($service->doitRedirigerRoutePublique('index'));
        $this->assertFalse($service->doitRedirigerRoutePublique('logout'));
    }

    public function testAuthMiddlewareAccepteUnServiceInjecte(): void
    {
        $middleware = new AuthMiddleware(new stdClass(), new AuthorizationService());
        $this->assertInstanceOf(AuthMiddleware::class, $middleware);
    }
}
