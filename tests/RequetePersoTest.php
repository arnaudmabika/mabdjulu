<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\Http\RequetePerso;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires de la requête HTTP (RequetePerso).
 */
final class RequetePersoTest extends TestCase
{
    private function requete(array $serveur = [], array $get = [], array $post = [], ?string $corps = null): RequetePerso
    {
        return new RequetePerso($serveur, $get, $post, [], [], $corps);
    }

    public function testMethodeParDefautGet(): void
    {
        $this->assertSame('GET', $this->requete()->methode());
        $this->assertTrue($this->requete()->estGet());
    }

    public function testMethodePostMajuscules(): void
    {
        $requete = $this->requete(['REQUEST_METHOD' => 'post']);
        $this->assertSame('POST', $requete->methode());
        $this->assertTrue($requete->estPost());
        $this->assertFalse($requete->estGet());
    }

    public function testAutresMethodesHttp(): void
    {
        $this->assertTrue($this->requete(['REQUEST_METHOD' => 'PUT'])->estPut());
        $this->assertTrue($this->requete(['REQUEST_METHOD' => 'PATCH'])->estPatch());
        $this->assertTrue($this->requete(['REQUEST_METHOD' => 'DELETE'])->estDelete());
        $this->assertTrue($this->requete(['REQUEST_METHOD' => 'HEAD'])->estHead());
        $this->assertTrue($this->requete(['REQUEST_METHOD' => 'OPTIONS'])->estOptions());
    }

    public function testUriEtChemin(): void
    {
        $requete = $this->requete(['REQUEST_URI' => '/employes/page/2?q=jean&tri=nom']);
        $this->assertSame('/employes/page/2?q=jean&tri=nom', $requete->uri());
        $this->assertSame('/employes/page/2', $requete->chemin());
    }

    public function testUrlComplete(): void
    {
        $requete = $this->requete([
            'REQUEST_URI'  => '/accueil',
            'HTTP_HOST'    => 'localhost:8000',
            'HTTPS'        => 'on',
        ]);
        $this->assertSame('https://localhost:8000/accueil', $requete->urlComplete());
    }

    public function testQueryEtPost(): void
    {
        $requete = $this->requete([], ['q' => 'jean', 'page' => '2'], ['le__csrf' => 'abc', 'nom' => 'Mabika']);
        $this->assertSame('jean', $requete->query('q'));
        $this->assertSame('2', $requete->query('page'));
        $this->assertSame('abc', $requete->post('le__csrf'));
        $this->assertNull($requete->query('inconnu'));
        $this->assertSame('defaut', $requete->post('inconnu', 'defaut'));
    }

    public function testInputFusionneQueryPostEtJson(): void
    {
        $requete = $this->requete([], ['q' => '1'], ['nom' => '2'], '{"json":"3"}');
        $this->assertSame('1', $requete->input('q'));
        $this->assertSame('2', $requete->input('nom'));
        $this->assertSame('3', $requete->input('json'));
        $this->assertNull($requete->input('absent'));
        $this->assertSame('x', $requete->input('absent', 'x'));
    }

    public function testEnTeteInsensibleALaCasseEtAuxTirets(): void
    {
        $requete = $this->requete([
            'HTTP_HX_REQUEST'       => 'true',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
            'HTTP_USER_AGENT'       => 'Mozilla/5.0',
        ]);
        $this->assertSame('true', $requete->enTete('HX-Request'));
        $this->assertSame('true', $requete->enTete('hx-request'));
        $this->assertSame('true', $requete->enTete('HX_REQUEST'));
        $this->assertSame('XMLHttpRequest', $requete->enTete('X-Requested-With'));
        $this->assertSame('Mozilla/5.0', $requete->userAgent());
        $this->assertNull($requete->enTete('Absent'));
        $this->assertSame('d', $requete->enTete('Absent', 'd'));
    }

    public function testEstHtmxEtEstAjax(): void
    {
        $this->assertTrue($this->requete(['HTTP_HX_REQUEST' => 'true'])->estHtmx());
        $this->assertFalse($this->requete()->estHtmx());
        $this->assertTrue($this->requete(['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'])->estAjax());
        $this->assertFalse($this->requete()->estAjax());
    }

    public function testToutesEnTetetesRepliDepuisServeur(): void
    {
        $requete = $this->requete(['HTTP_HOST' => 'localhost', 'HTTP_HX_REQUEST' => 'true']);
        $entetes = $requete->toutesEnTetetes();
        $this->assertSame('true', $entetes['Hx-Request']);
        $this->assertArrayHasKey('Host', $entetes);
    }

    public function testIp(): void
    {
        $this->assertSame('192.168.1.10', $this->requete(['REMOTE_ADDR' => '192.168.1.10'])->ip());

        // X-Forwarded-For n'est prise en compte que depuis un proxy déclaré
        // (AppConfigurations::TRUSTED_PROXIES). Par défaut, la liste est vide :
        // un entête forgé par le client ne doit donc jamais changer l'IP retenue.
        $this->assertEmpty(\App\AppConfigurations::TRUSTED_PROXIES, 'Ce test décrit le réglage par défaut : TRUSTED_PROXIES doit rester vide.');
        $this->assertSame(
            '10.0.0.1',
            $this->requete(['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => '203.0.113.5, 10.0.0.1'])->ip()
        );
        $this->assertSame('127.0.0.1', $this->requete()->ip());
    }

    public function testCorpsBrutEtJson(): void
    {
        $requete = $this->requete([], [], [], '{"statut":"present","date":"2026-08-16"}');
        $this->assertSame('{"statut":"present","date":"2026-08-16"}', $requete->corpsBrut());
        $json = $requete->json();
        $this->assertIsArray($json);
        $this->assertSame('present', $json['statut']);
    }

    public function testJsonVideRetourneNull(): void
    {
        $this->assertNull($this->requete()->json());
    }

    public function testProtocoleSelonHttps(): void
    {
        $this->assertSame('http', $this->requete()->protocole());
        $this->assertSame('https', $this->requete(['HTTPS' => 'on'])->protocole());
        $this->assertSame('https', $this->requete(['HTTPS' => '1'])->protocole());
    }
}
