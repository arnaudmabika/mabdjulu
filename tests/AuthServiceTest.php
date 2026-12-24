<?php

declare(strict_types=1);

namespace Tests;

use App\Extras\Auth\AuthInterface;
use App\Extras\Auth\AuthService;
use App\Extras\Auth\UserProviderInterface;
use App\Extras\Cache\CacheInterface;
use App\Extras\Http\RateLimiterInterface;
use App\Extras\Services\Conteneur;
use App\Extras\Services\TranslatorInterface;
use App\Perso\Language;
use PHPUnit\Framework\TestCase;

final class AuthServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Conteneur::reinitialiser();
    }

    private function provider(): UserProviderInterface
    {
        return new class implements UserProviderInterface {
            public function trouver(string $identifiant, string $motDePasse): array
            {
                $user = (object) ['id' => 7, 'username' => $identifiant, 'email' => $identifiant . '@example.com', 'function' => 'admin'];
                return [true, true, $user];
            }

            public function presenterSession(object $utilisateur): array
            {
                return [
                    'id_user' => $utilisateur->id,
                    'name_user' => $utilisateur->username,
                    'email_user' => $utilisateur->email,
                    'function_user' => $utilisateur->function,
                ];
            }
        };
    }

    public function testAuthentifierDelegueAuFournisseur(): void
    {
        $service = (new AuthService())->definirProvider($this->provider());
        [$message, $champ, $user] = $service->authentifier('ada', 'secret');

        $this->assertTrue($message);
        $this->assertTrue($champ);
        $this->assertIsObject($user);
        $this->assertSame('ada', $user->username);
    }

    public function testDonneesSessionIgnoreLesColonnesAbsentes(): void
    {
        $service = (new AuthService())->definirProvider($this->provider());
        $user = (object) ['id' => 3, 'username' => 'ada', 'email' => 'ada@example.com', 'function' => 'editeur', 'menu_reduit' => 'Y'];

        $donnees = $service->donneesSession($user);

        $this->assertSame(3, $donnees['id_user']);
        $this->assertSame('editeur', $donnees['function_user']);
        $this->assertTrue($donnees['menu_user']);
        $this->assertArrayNotHasKey('categorie_user', $donnees);
        $this->assertArrayNotHasKey('devise_user', $donnees);
        $this->assertArrayNotHasKey('sex_user', $donnees);
    }

    public function testLeConteneurLiaisonsParDefaut(): void
    {
        $this->assertInstanceOf(TranslatorInterface::class, Conteneur::obtenir(TranslatorInterface::class));
        $this->assertInstanceOf(Language::class, Conteneur::obtenir(TranslatorInterface::class));
        $this->assertInstanceOf(CacheInterface::class, Conteneur::obtenir(CacheInterface::class));
        $this->assertInstanceOf(AuthInterface::class, Conteneur::obtenir(AuthInterface::class));
        $this->assertInstanceOf(RateLimiterInterface::class, Conteneur::obtenir(RateLimiterInterface::class));
    }

    public function testLeConteneurPartageLInstanceDeTraduction(): void
    {
        $a = service(TranslatorInterface::class);
        $b = service(TranslatorInterface::class);
        $this->assertSame($a, $b);
    }
}
