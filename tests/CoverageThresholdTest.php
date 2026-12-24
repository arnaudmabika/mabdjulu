<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

final class CoverageThresholdTest extends TestCase
{
    private string $dossier;

    protected function setUp(): void
    {
        $this->dossier = sys_get_temp_dir() . '/mabdjulu_cov_' . bin2hex(random_bytes(4)) . '/';
        mkdir($this->dossier, 0755, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dossier . '*') ?: [] as $fichier) {
            @unlink($fichier);
        }
        @rmdir($this->dossier);
    }

    private function script(): string
    {
        return escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(dirname(__DIR__) . '/tools/coverage-threshold.php');
    }

    private function clover(int $covered, int $total): string
    {
        $fichier = $this->dossier . 'clover.xml';
        file_put_contents(
            $fichier,
            '<?xml version="1.0"?><coverage><project><metrics statements="' . $total
            . '" coveredstatements="' . $covered . '"/></project></coverage>'
        );
        return $fichier;
    }

    public function testSeuilAtteint(): void
    {
        $fichier = $this->clover(60, 100);
        exec($this->script() . ' ' . escapeshellarg($fichier) . ' 50', $sortie, $code);

        $this->assertSame(0, $code);
    }

    public function testSeuilNonAtteint(): void
    {
        $fichier = $this->clover(20, 100);
        exec($this->script() . ' ' . escapeshellarg($fichier) . ' 50 2>&1', $sortie, $code);

        $this->assertNotSame(0, $code);
    }
}
