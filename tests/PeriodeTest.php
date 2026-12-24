<?php

declare(strict_types=1);

namespace Tests;

use App\Extras\Services\Periode;
use PHPUnit\Framework\TestCase;

/**
 * La période n'est plus codée en dur dans le CORE : elle vient de
 * APP_PERIODE (.env) ou de la date courante.
 */
final class PeriodeTest extends TestCase
{
    /** @var array<string, string|false> */
    private array $envAvant = [];

    protected function setUp(): void
    {
        foreach (['APP_PERIODE', 'APP_PERIODE_REFERENCE'] as $cle) {
            $this->envAvant[$cle] = getenv($cle);
            putenv($cle);
            unset($_ENV[$cle]);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->envAvant as $cle => $valeur) {
            if ($valeur === false) {
                putenv($cle);
                unset($_ENV[$cle]);
            } else {
                putenv($cle . '=' . $valeur);
                $_ENV[$cle] = $valeur;
            }
        }
    }

    public function testLaPeriodeConfigureeEstUtilisee(): void
    {
        putenv('APP_PERIODE=2024-2025');
        $_ENV['APP_PERIODE'] = '2024-2025';

        $this->assertSame('2024-2025', (new Periode())->courante());
        $this->assertSame('2024-2025', laPeriode());
        $this->assertSame('2024-2025', periode('periode'));
        $this->assertSame('2024-2025', periode()->periode);
    }

    public function testLaPeriodeParDefautSuitLAnneeScolaire(): void
    {
        $this->assertMatchesRegularExpression('/^\d{4}-\d{4}$/', (new Periode())->courante());
        $this->assertSame('2025-2026', (new Periode())->scolaire(2026, 1));
        $this->assertSame('2026-2027', (new Periode())->scolaire(2026, 9));
    }

    public function testLIndiceCompareALaReference(): void
    {
        $this->assertSame(0, (new Periode())->indice());

        putenv('APP_PERIODE=2026-2027');
        $_ENV['APP_PERIODE'] = '2026-2027';
        putenv('APP_PERIODE_REFERENCE=2025-2026');
        $_ENV['APP_PERIODE_REFERENCE'] = '2025-2026';

        $this->assertSame(1, (new Periode())->indice());
        $this->assertSame(1, periode_sco());
    }
}
