<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\PaginationPerso;
use PHPUnit\Framework\TestCase;

final class PaginationVueTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SESSION['lang']);
    }

    public function testToArrayExposeLesDonneesEtLesUrls(): void
    {
        $pagination = new PaginationPerso(2, 50, 10, 5, '/elements/page/%d');
        $donnees = $pagination->toArray();

        $this->assertSame(2, $donnees['current_page']);
        $this->assertSame(5, $donnees['total_pages']);
        $this->assertSame(1, $donnees['prev']);
        $this->assertSame(3, $donnees['next']);
        $this->assertSame('/elements/page/1', $donnees['urls'][1]);
        $this->assertSame('/elements/page/3', $donnees['urls'][3]);
    }

    public function testRenderUtiliseLaVueEtLesLibellesTraduits(): void
    {
        $pagination = new PaginationPerso(2, 50, 10, 5, '/elements/page/%d');

        $_SESSION['lang'] = 'fr';
        $htmlFr = $pagination->render();
        $this->assertStringContainsString('aria-label="Précédent"', $htmlFr);
        $this->assertStringContainsString('aria-label="Suivant"', $htmlFr);
        $this->assertStringContainsString('dataTables_paginate', $htmlFr);
        $this->assertStringContainsString('/elements/page/2', $htmlFr);

        $_SESSION['lang'] = 'en';
        $htmlEn = $pagination->render();
        $this->assertStringContainsString('aria-label="Previous"', $htmlEn);
        $this->assertStringContainsString('aria-label="Next"', $htmlEn);
    }

    public function testRenderUneSeulePageResteCompatible(): void
    {
        $html = (new PaginationPerso(1, 3, 10))->render();
        $this->assertStringContainsString('previous disabled', $html);
        $this->assertStringContainsString('>1</a>', $html);
        $this->assertStringContainsString('ion-chevron-right', $html);
    }
}
