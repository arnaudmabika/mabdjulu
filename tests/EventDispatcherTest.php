<?php

declare(strict_types=1);

namespace Tests;

use App\Extras\EventDispatcher;
use PHPUnit\Framework\TestCase;

final class EventDispatcherTest extends TestCase
{
    protected function setUp(): void
    {
        EventDispatcher::reinitialiser();
    }

    protected function tearDown(): void
    {
        EventDispatcher::reinitialiser();
    }

    public function testDispatchAppelleLesEcouteurs(): void
    {
        $recu = [];
        EventDispatcher::on('test.event', static function ($charge) use (&$recu): void {
            $recu[] = $charge;
        });

        EventDispatcher::dispatch('test.event', 'valeur');

        $this->assertSame(['valeur'], $recu);
    }

    public function testOffRetireUnEcouteur(): void
    {
        $compteur = 0;
        $cb = static function () use (&$compteur): void {
            $compteur++;
        };
        EventDispatcher::on('test.event', $cb);
        EventDispatcher::off('test.event', $cb);
        EventDispatcher::dispatch('test.event');

        $this->assertSame(0, $compteur);
    }

    public function testEcouteurDefaillantNeBloquePas(): void
    {
        $appele = false;
        EventDispatcher::on('test.event', static function (): void {
            throw new \RuntimeException('boom');
        });
        EventDispatcher::on('test.event', static function () use (&$appele): void {
            $appele = true;
        });

        EventDispatcher::dispatch('test.event');

        $this->assertTrue($appele);
    }

    public function testDispatchInconnuNeFaitRien(): void
    {
        EventDispatcher::dispatch('inconnu', 'x');
        $this->assertSame([], EventDispatcher::ecouteurs());
    }
}
