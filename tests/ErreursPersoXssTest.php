<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\ErreursPerso;
use PHPUnit\Framework\TestCase;

/**
 * Tests XSS P1-2 : les messages injectés dans le HTML ou le JS par
 * ErreursPerso doivent être échappés (alerte HTML, alert() JS, form_id).
 */
final class ErreursPersoXssTest extends TestCase
{
    protected function setUp(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        unset($_SESSION['lang']);
        unset($_SESSION['choix_bdd']);
    }

    public function testDangerEchappeLeMessage(): void
    {
        $html = ErreursPerso::danger('<script>alert(1)</script>');

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }

    public function testSuccesEchappeLeMessage(): void
    {
        $html = ErreursPerso::succes('<img src=x onerror=alert(1)>');

        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $html);
    }

    public function testDangerEchappeLeFormId(): void
    {
        $html = ErreursPerso::danger('ok', '#id" onmouseover="alert(1)');

        $this->assertStringContainsString('&quot;', $html);
        $this->assertStringNotContainsString(' onmouseover="', $html);
    }

    public function testAlerteJsSafeNePermetPasDeSortirDuScript(): void
    {
        $js = ErreursPerso::Alerte('x</script><script>alert(2)</script>');

        // JSON_HEX_TAG : </script> devient \u003C\/script\u003E
        $this->assertStringContainsString('\u003C\/script\u003E', $js);
        $this->assertStringNotContainsString('</script><script>alert(2)</script>', $js);
    }

    public function testAlerteJsSafeConserveApostropheEtGuillemets(): void
    {
        $js = ErreursPerso::Alerte("L'utilisateur \"admin\" est connecté");

        $this->assertStringContainsString('L\u0027utilisateur', $js);
        $this->assertStringContainsString('\u0022admin\u0022', $js);
        $this->assertStringNotContainsString("'", $js);
    }

    public function testErreurEchappeLeMessageBrut(): void
    {
        $html = ErreursPerso::Erreur('<b onmousemove="alert(1)">boom</b>', false);

        $this->assertStringContainsString('&lt;b onmousemove=&quot;alert(1)&quot;&gt;', $html);
        $this->assertStringNotContainsString('<b onmousemove="alert(1)">', $html);
    }

    public function testErreurEchappeLeParametreAjout(): void
    {
        $html = ErreursPerso::Erreur('message', false, '#Form', '<script>x</script>');

        $this->assertStringNotContainsString('<script>x</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;x&lt;/script&gt;', $html);
    }
}