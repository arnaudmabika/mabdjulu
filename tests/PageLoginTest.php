<?php

declare(strict_types=1);

namespace Tests;

use App\AppConfigurations;
use App\Perso\Http\AuthMiddleware;
use App\Perso\Http\CsrfMiddleware;
use PHPUnit\Framework\TestCase;

/**
 * Réglage PAGE_LOGIN : page /login, AuthMiddleware et CSRF dans les deux états.
 */
final class PageLoginTest extends TestCase
{
    private string $racine;
    private string $overrideFalse = '';

    protected function setUp(): void
    {
        $this->racine = dirname(__DIR__);

        $source = (string) file_get_contents($this->racine . '/app/AppConfigurations.php');
        if (!str_contains($source, 'public const PAGE_LOGIN = true;')) {
            $this->fail('Le réglage PAGE_LOGIN=true est introuvable dans AppConfigurations.php.');
        }

        $this->overrideFalse = sys_get_temp_dir() . '/mabdjulu_page_login_false_' . bin2hex(random_bytes(6)) . '.php';
        file_put_contents(
            $this->overrideFalse,
            str_replace('public const PAGE_LOGIN = true;', 'public const PAGE_LOGIN = false;', $source)
        );
    }

    protected function tearDown(): void
    {
        if ($this->overrideFalse !== '' && is_file($this->overrideFalse)) {
            unlink($this->overrideFalse);
        }
        $_SESSION = [];
    }

    public function testPageLoginActifParDefautEtAuthMiddlewarePresent(): void
    {
        $this->assertTrue(AppConfigurations::PAGE_LOGIN);
        $this->assertSame('login', AppConfigurations::classe('login'));
        $this->assertContains(AuthMiddleware::class, AppConfigurations::MIDDLEWARE_GLOBAUX);
        $this->assertContains(CsrfMiddleware::class, AppConfigurations::MIDDLEWARE_GLOBAUX);
    }

    public function testPageLoginActifRedirigeAfficheLoginEtGardeCsrf(): void
    {
        $serveur = $this->demarrerServeur(null);

        try {
            $racine = $this->requete($serveur['base'], 'GET', '/');
            $this->assertSame(302, $racine['status']);
            $this->assertSame('/login', $racine['location']);

            $login = $this->requete($serveur['base'], 'GET', '/login');
            $this->assertSame(200, $login['status']);
            $this->assertStringContainsString('name="emailUser"', $login['body']);
            $this->assertStringContainsString('name="passwordUser"', $login['body']);
            $this->assertStringContainsString('name="seConnecter"', $login['body']);

            $post = $this->requete($serveur['base'], 'POST', '/accueil', 'action=1');
            $this->assertSame(419, $post['status']);
        } finally {
            $this->arreterServeur($serveur);
        }
    }

    public function testPageLoginInactifSansAuthMiddleware(): void
    {
        $config = $this->inspecterConfiguration($this->overrideFalse);

        $this->assertFalse($config['page_login']);
        $this->assertSame('accueil', $config['classe_login']);
        $this->assertNotContains(AuthMiddleware::class, $config['middlewares']);
        $this->assertContains(CsrfMiddleware::class, $config['middlewares']);
    }

    public function testPageLoginInactifSansRedirectionLoginMasqueEtGardeCsrf(): void
    {
        $serveur = $this->demarrerServeur($this->overrideFalse);

        try {
            $accueil = $this->requete($serveur['base'], 'GET', '/');
            $this->assertSame(200, $accueil['status']);
            $this->assertStringNotContainsString('name="emailUser"', $accueil['body']);
            $this->assertSame(0, preg_match('#href="[^"]*/login"#', $accueil['body']));

            $login = $this->requete($serveur['base'], 'GET', '/login');
            $this->assertSame(200, $login['status']);
            $this->assertStringNotContainsString('name="passwordUser"', $login['body']);
            $this->assertStringContainsString('Accueil', $login['body']);

            $post = $this->requete($serveur['base'], 'POST', '/accueil', 'action=1');
            $this->assertSame(419, $post['status']);
        } finally {
            $this->arreterServeur($serveur);
        }
    }

    /**
     * Charge AppConfigurations avec PAGE_LOGIN=false dans un processus séparé.
     *
     * @return array{page_login: bool, classe_login: string, middlewares: list<string>}
     */
    private function inspecterConfiguration(string $override): array
    {
        $code = 'require ' . var_export($override, true) . ';'
            . ' require ' . var_export($this->racine . '/vendor/autoload.php', true) . ';'
            . ' echo json_encode(['
            . ' "page_login" => \App\AppConfigurations::PAGE_LOGIN,'
            . ' "classe_login" => \App\AppConfigurations::classe("login"),'
            . ' "middlewares" => \App\AppConfigurations::MIDDLEWARE_GLOBAUX'
            . ' ], JSON_THROW_ON_ERROR);';

        $processus = proc_open(
            [PHP_BINARY, '-r', $code],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $tubes,
            $this->racine
        );
        $this->assertIsResource($processus);

        fclose($tubes[0]);
        $sortie = (string) stream_get_contents($tubes[1]);
        $erreurs = (string) stream_get_contents($tubes[2]);
        fclose($tubes[1]);
        fclose($tubes[2]);
        $codeRetour = proc_close($processus);

        $this->assertSame(0, $codeRetour, $erreurs);
        $donnees = json_decode(trim($sortie), true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($donnees);

        /** @var list<string> $middlewares */
        $middlewares = array_values(array_map('strval', (array) ($donnees['middlewares'] ?? [])));

        return [
            'page_login' => (bool) ($donnees['page_login'] ?? false),
            'classe_login' => (string) ($donnees['classe_login'] ?? ''),
            'middlewares' => $middlewares,
        ];
    }

    /**
     * Démarre le serveur PHP intégré, avec une surcouche AppConfigurations optionnelle.
     *
     * @return array{process: resource, base: string, log: string, routeur: string}
     */
    private function demarrerServeur(?string $override): array
    {
        $socket = @stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if (!is_resource($socket)) {
            $this->fail('Port libre introuvable : ' . $errstr);
        }
        $nom = (string) stream_socket_get_name($socket, false);
        fclose($socket);
        $port = (int) substr($nom, strrpos($nom, ':') + 1);

        $log = sys_get_temp_dir() . '/mabdjulu_page_login_srv_' . bin2hex(random_bytes(4)) . '.log';
        $routeur = $this->racine . '/public/index.php';
        if ($override !== null) {
            // Script routeur temporaire : auto_prepend_file n'est pas appliqué
            // au script routeur par toutes les versions de PHP (8.2, 8.3).
            $routeur = sys_get_temp_dir() . '/mabdjulu_page_login_router_' . bin2hex(random_bytes(6)) . '.php';
            file_put_contents(
                $routeur,
                "<?php\n"
                . 'require ' . var_export($override, true) . ";\n"
                . 'return require ' . var_export($this->racine . '/public/index.php', true) . ";\n"
            );
        }
        $commande = [
            PHP_BINARY,
            '-S',
            '127.0.0.1:' . $port,
            '-t',
            $this->racine . '/public',
            $routeur,
        ];

        $processus = proc_open(
            $commande,
            [0 => ['pipe', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']],
            $tubes,
            $this->racine
        );
        if (!is_resource($processus)) {
            @unlink($log);
            $this->fail('Impossible de démarrer le serveur PHP intégré.');
        }
        fclose($tubes[0]);

        $base = 'http://127.0.0.1:' . $port;
        for ($i = 0; $i < 80; $i++) {
            $etat = proc_get_status($processus);
            if (!$etat['running']) {
                $sortie = (string) @file_get_contents($log);
                @unlink($log);
                $this->fail('Le serveur PHP intégré s’est arrêté : ' . $sortie);
            }
            $connexion = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.1);
            if (is_resource($connexion)) {
                fclose($connexion);
                return ['process' => $processus, 'base' => $base, 'log' => $log, 'routeur' => $routeur];
            }
            usleep(100000);
        }

        $sortie = (string) @file_get_contents($log);
        proc_terminate($processus);
        proc_close($processus);
        @unlink($log);
        $this->fail('Le serveur PHP intégré ne répond pas : ' . $sortie);
    }

    /**
     * @param array{process: resource, base: string, log: string, routeur: string} $serveur
     */
    private function arreterServeur(array $serveur): void
    {
        proc_terminate($serveur['process']);
        for ($i = 0; $i < 40; $i++) {
            $etat = proc_get_status($serveur['process']);
            if (!$etat['running']) {
                break;
            }
            usleep(50000);
        }
        proc_close($serveur['process']);
        @unlink($serveur['log']);
        if ($serveur['routeur'] !== $this->racine . '/public/index.php') {
            @unlink($serveur['routeur']);
        }
    }

    /**
     * @return array{status: int, location: ?string, body: string}
     */
    private function requete(string $base, string $methode, string $chemin, ?string $corps = null): array
    {
        $http = [
            'method' => $methode,
            'ignore_errors' => true,
            'follow_location' => 0,
            'max_redirects' => 0,
            'timeout' => 5,
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
        ];
        if ($corps !== null) {
            $http['content'] = $corps;
        }

        $contexte = stream_context_create(['http' => $http]);
        $body = @file_get_contents($base . $chemin, false, $contexte);
        $entetes = $http_response_header ?? [];

        $status = 0;
        $location = null;
        if (isset($entetes[0]) && preg_match('#^HTTP/\S+\s+(\d{3})#', $entetes[0], $correspondance)) {
            $status = (int) $correspondance[1];
        }
        foreach ($entetes as $entete) {
            if (stripos($entete, 'Location:') === 0) {
                $location = trim(substr($entete, 9));
            }
        }

        return ['status' => $status, 'location' => $location, 'body' => (string) $body];
    }
}
