<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

/**
 * Tests P1-4 : session_regenerate_id(true) après connexion réussie
 * (protection contre la fixation de session dans Login::index()).
 */
final class LoginSessionRegenerateTest extends TestCase
{
    private string $source;

    protected function setUp(): void
    {
        $this->source = (string) file_get_contents(
            dirname(__DIR__) . '/app/Controllers/Login.php'
        );
    }

    public function testRegenerationApresConnexionReussie(): void
    {
        $this->assertStringContainsString('session_regenerate_id(true)', $this->source);
    }

    public function testRegenerationAvantLEcritureDesDonneesDeSession(): void
    {
        // session_regenerate_id doit être appelé AVANT arraySess([...]) et
        // setSess('CONNEXION', 'oui') pour ne pas fixer l'identité.
        $positionRegenerate = strpos($this->source, 'session_regenerate_id');
        $positionArraySess = strpos($this->source, 'arraySess([');
        $positionConnexion = strpos($this->source, "setSess('CONNEXION', 'oui')");

        $this->assertNotFalse($positionRegenerate);
        $this->assertNotFalse($positionArraySess);
        $this->assertNotFalse($positionConnexion);
        $this->assertLessThan($positionArraySess, $positionRegenerate);
        $this->assertLessThan($positionConnexion, $positionRegenerate);
    }
}