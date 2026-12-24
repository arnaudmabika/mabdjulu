<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\PaginationPerso;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires de la pagination PaginationPerso (calculs + rendu HTML).
 */
final class PaginationPersoTest extends TestCase
{
    public function testGetTotalPages(): void
    {
        $this->assertSame(1, (new PaginationPerso(1, 0, 10))->getTotalPages());  // aucun item
        $this->assertSame(1, (new PaginationPerso(1, 5, 10))->getTotalPages());  // moins d'une page
        $this->assertSame(1, (new PaginationPerso(1, 10, 10))->getTotalPages()); // multiple exact
        $this->assertSame(3, (new PaginationPerso(1, 25, 10))->getTotalPages()); // arrondi supérieur
        $this->assertSame(10, (new PaginationPerso(1, 100, 10))->getTotalPages());
    }

    public function testGetOffset(): void
    {
        $this->assertSame(0, (new PaginationPerso(1, 100, 10))->getOffset());
        $this->assertSame(10, (new PaginationPerso(2, 100, 10))->getOffset());
        $this->assertSame(20, (new PaginationPerso(3, 100, 10))->getOffset());
        $this->assertSame(45, (new PaginationPerso(4, 100, 15))->getOffset());
    }

    public function testGetPrevPage(): void
    {
        $this->assertNull((new PaginationPerso(1, 100, 10))->getPrevPage());
        $this->assertSame(1, (new PaginationPerso(2, 100, 10))->getPrevPage());
        $this->assertSame(4, (new PaginationPerso(5, 100, 10))->getPrevPage());
    }

    public function testGetNextPage(): void
    {
        $this->assertSame(2, (new PaginationPerso(1, 100, 10))->getNextPage());
        $this->assertSame(5, (new PaginationPerso(4, 100, 10))->getNextPage());
        $this->assertNull((new PaginationPerso(10, 100, 10))->getNextPage()); // dernière page
    }

    public function testClampingDesValeurs(): void
    {
        // Page courante minimum 1, items par page minimum 1
        $this->assertSame(0, (new PaginationPerso(0, 100, 10))->getOffset());
        $this->assertSame(100, (new PaginationPerso(1, 100, 0))->getTotalPages());
    }

    public function testRenderUneSeulePage(): void
    {
        $html = (new PaginationPerso(1, 3, 10))->render();

        $this->assertStringContainsString('previous disabled', $html);
        $this->assertStringContainsString('next disabled', $html);
        $this->assertStringContainsString('>1</a>', $html);
        $this->assertStringNotContainsString('>2</a>', $html);
    }

    public function testRenderMultiPages(): void
    {
        $html = (new PaginationPerso(1, 100, 10, 5))->render();

        // Liens 1..5 (fenêtre initiale), pas d'ellipse au début
        $this->assertStringContainsString('>1</a>', $html);
        $this->assertStringContainsString('>5</a>', $html);
        // Boutons précédent (désactivé en page 1) et suivant (actif)
        $this->assertStringContainsString('previous disabled', $html);
        $this->assertStringContainsString('page-item next', $html);
        $this->assertStringContainsString('ion-chevron-right', $html);
        // La page courante est active
        $this->assertStringContainsString('page-item active', $html);
    }

    public function testRenderPageIntermediaireAvecEllipses(): void
    {
        $html = (new PaginationPerso(10, 200, 10, 5))->render();

        // 20 pages au total, page courante 10 : ellipses au début et à la fin
        $this->assertStringContainsString('...', $html);
        $this->assertStringContainsString('>1</a>', $html);   // première page affichée
        $this->assertStringContainsString('>20</a>', $html);  // dernière page affichée
        $this->assertStringContainsString('>10</a>', $html);  // page courante
        $this->assertStringContainsString('page-item active', $html);
    }

    public function testRenderDernierePage(): void
    {
        $html = (new PaginationPerso(20, 200, 10, 5))->render();

        $this->assertStringContainsString('next disabled', $html);
        $this->assertStringContainsString('>20</a>', $html);
    }

    public function testLienPrecedentActif(): void
    {
        $html = (new PaginationPerso(3, 100, 10))->render();
        $this->assertStringContainsString('page-item previous', $html);
        $this->assertStringNotContainsString('previous disabled', $html);
    }
}
