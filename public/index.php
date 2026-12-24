<?php 
/**
* @author Arnaud MABIKA MBOUMBA
* @copyright 2026
*/
//================== GESTION GLOBALE ==================//
// respect strict des types des paramètres des fonctions
declare(strict_types=1);

// Serveur de développement PHP (php -S ... public/index.php) : les fichiers
// existants (CSS, JS, images) sont servis directement au lieu de passer par
// le routeur, qui refuserait leur extension (415).
if (PHP_SAPI === 'cli-server') {
    $cheminRequete = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $cheminRequete = is_string($cheminRequete) ? $cheminRequete : '/';
    $fichierStatique = realpath(dirname(__FILE__) . $cheminRequete);
    if ($fichierStatique !== false && str_starts_with($fichierStatique, dirname(__FILE__)) && is_file($fichierStatique)) {
        return false;
    }
    // Asset absent : réponse 404 simple, sans passer par le routeur (qui
    // répondrait 415 pour l'extension .css/.js).
    if (str_starts_with($cheminRequete, '/assets/')) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Not found';
        return true;
    }
}

require (dirname(__FILE__, 2).'/app/Perso/Configs.php');
$app->run();
