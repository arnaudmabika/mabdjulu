<?php

/**
 * Point d'entrée du mode worker FrankenPHP.
 *
 * FrankenPHP démarre ce script une seule fois et appelle $traiterRequete()
 * à chaque requête HTTP. L'état de requête (session, routeur, requête,
 * réponse, conteneur, buffers) est réinitialisé entre chaque requête.
 *
 * @see docs/WORKER.md
 * @see docs/en/WORKER.md
 */

declare(strict_types=1);

define('MABDJULU_WORKER', true);

$racine = dirname(__FILE__, 2);

$traiterRequete = static function () use ($racine): void {
    $niveauTampon = ob_get_level();

    // Chaque requête repart avec des en-têtes et un statut propres. Le cookie
    // de session éventuel est posé plus tard par session_start().
    if (function_exists('header_remove')) {
        header_remove();
    }
    http_response_code(200);

    try {
        // Configs.php charge l'autoload, l'environnement, les erreurs, les
        // constantes et crée $app (BaseControllers) pour cette requête.
        require $racine . '/app/Perso/Configs.php';

        /** @var \App\Controllers\BaseControllers $app */
        $app->run();
    } catch (\App\Perso\ArretRequete) {
        // Fin normale de la requête (redirection, 404, etc.) : la réponse a
        // déjà été produite ; le worker reste en vie pour la requête suivante.
    } finally {
        // Libère le verrou de session et oublie l'identifiant courant pour
        // que la requête suivante relise le cookie PHPSESSID.
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        if (session_status() === PHP_SESSION_NONE) {
            session_id('');
        }
        unset($_SESSION, $_REQUEST);

        \App\Perso\ContexteExecution::reinitialiser();
        if (class_exists(\App\Extras\Services\Conteneur::class)) {
            \App\Extras\Services\Conteneur::reinitialiser();
        }
        if (class_exists(\App\Models\BaseModels::class)) {
            \App\Models\BaseModels::$queriesParModele = [];
        }
        if (class_exists(\App\Perso\Http\DebugToolbar::class)) {
            \App\Perso\Http\DebugToolbar::reinitialiser();
        }
        unset($GLOBALS['nb_requetes_sql']);

        while (ob_get_level() > $niveauTampon) {
            ob_end_flush();
        }
    }
};

if (function_exists('frankenphp_handle_request')) {
    while (frankenphp_handle_request($traiterRequete)) {
        gc_collect_cycles();
    }
    return;
}

// Hors FrankenPHP (tests, PHP classique) : traite une seule requête.
$traiterRequete();
