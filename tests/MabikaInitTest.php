<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

final class MabikaInitTest extends TestCase
{
    public function testInitPrepareUnProjetVierge(): void
    {
        $racine = dirname(__DIR__);
        $commande = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($racine . '/mabika') . ' init 2>&1';
        exec($commande, $sortie, $code);

        $texte = implode("\n", $sortie);
        $this->assertSame(0, $code, $texte);
        $this->assertStringContainsString('Projet MabDJULU initialisé', $texte);
        $this->assertDirectoryExists($racine . '/app/Database/Migrations');
        $this->assertStringContainsString('php mabika init', $this->aide());
    }

    private function aide(): string
    {
        $racine = dirname(__DIR__);
        $commande = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($racine . '/mabika') . ' help 2>&1';
        exec($commande, $sortie, $code);
        $this->assertSame(0, $code);
        return implode("\n", $sortie);
    }
}
