<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\ContexteExecution;
use App\Perso\Http\ReponsePerso;
use App\Perso\Http\RequetePerso;
use App\Perso\RouteurPerso;
use App\Perso\SessionManager;
use PHPUnit\Framework\TestCase;

final class ContexteExecutionTest extends TestCase
{
    protected function setUp(): void
    {
        ContexteExecution::reinitialiser();
    }

    protected function tearDown(): void
    {
        ContexteExecution::reinitialiser();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }

    public function testLesInstancesSontUniquesParRequete(): void
    {
        $session = ContexteExecution::session();
        $routeur = ContexteExecution::routeur();
        $requete = ContexteExecution::requete();
        $reponse = ContexteExecution::reponse();

        self::assertInstanceOf(SessionManager::class, $session);
        self::assertInstanceOf(RouteurPerso::class, $routeur);
        self::assertInstanceOf(RequetePerso::class, $requete);
        self::assertInstanceOf(ReponsePerso::class, $reponse);

        self::assertSame($session, ContexteExecution::session());
        self::assertSame($routeur, ContexteExecution::routeur());
        self::assertSame($requete, ContexteExecution::requete());
        self::assertSame($reponse, ContexteExecution::reponse());
    }

    public function testArretRequeteEstUneException(): void
    {
        $arret = new \App\Perso\ArretRequete('redirection');
        self::assertSame('redirection', $arret->getMessage());
        self::assertInstanceOf(\RuntimeException::class, $arret);
    }

    public function testReinitialiserOublieLeContexte(): void
    {
        $session = ContexteExecution::session();
        $routeur = ContexteExecution::routeur();
        ContexteExecution::requete();
        ContexteExecution::reponse();

        ContexteExecution::reinitialiser();

        self::assertNotSame($session, ContexteExecution::session());
        self::assertNotSame($routeur, ContexteExecution::routeur());
        self::assertNotSame($routeur->requete(), ContexteExecution::requete());
        self::assertNotSame($routeur->reponse(), ContexteExecution::reponse());
    }
}
