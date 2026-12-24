<?php

declare(strict_types=1);

namespace App\Perso;

use App\Perso\Http\ReponsePerso;
use App\Perso\Http\RequetePerso;

/**
 * Contexte HTTP persistant d'une requête (session, routeur, requête, réponse).
 *
 * En mode worker (FrankenPHP), les statics PHP survivent d'une requête à
 * l'autre : appeler reinitialiser() à la fin de chaque requête garantit
 * qu'aucune session, requête ou réponse ne fuit vers la suivante.
 */
final class ContexteExecution
{
    private static ?SessionManager $session = null;
    private static ?RouteurPerso $routeur = null;
    private static ?RequetePerso $requete = null;
    private static ?ReponsePerso $reponse = null;

    public static function session(): SessionManager
    {
        return self::$session ??= new SessionManager();
    }

    public static function routeur(): RouteurPerso
    {
        return self::$routeur ??= new RouteurPerso();
    }

    public static function requete(): RequetePerso
    {
        return self::$requete ??= self::routeur()->requete();
    }

    public static function reponse(): ReponsePerso
    {
        return self::$reponse ??= self::routeur()->reponse();
    }

    public static function reinitialiser(): void
    {
        self::$session = null;
        self::$routeur = null;
        self::$requete = null;
        self::$reponse = null;
    }
}
