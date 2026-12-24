<?php

declare(strict_types=1);

namespace Tests;

use App\AppConfigurations;
use App\Perso\Http\MiddlewareInterface;
use PHPUnit\Framework\TestCase;

/**
 * Le pipeline de middlewares est piloté par AppConfigurations.
 */
final class MiddlewareConfigurationTest extends TestCase
{
    public function testLePipelineEstOrdonneEtNeContientQueDesMiddlewares(): void
    {
        $liste = AppConfigurations::MIDDLEWARE_GLOBAUX;

        $this->assertNotEmpty($liste);
        $this->assertSame(\App\Perso\Http\ThrottleMiddleware::class, $liste[0]);
        $this->assertSame(\App\Perso\Http\AuthMiddleware::class, $liste[2]);

        foreach ($liste as $classe) {
            $this->assertTrue(class_exists($classe), $classe . ' doit exister');
            $this->assertTrue(
                is_subclass_of($classe, MiddlewareInterface::class),
                $classe . ' doit implémenter MiddlewareInterface'
            );
        }
    }
}
