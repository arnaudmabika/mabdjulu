<?php

declare(strict_types=1);

namespace App\Perso;

/**
 * Constantes du framework (chemins, durées, options techniques).
 *
 * Aucun identifiant de connexion ni règle métier ici : la configuration de la
 * base vient de .env, celle de l'application de AppConfigurations.
 */

defined('MABDJULU_VERSION') || define('MABDJULU_VERSION', '1.3.2');
defined('APP_NAMESPACE') || define('APP_NAMESPACE', 'App');
defined('COMPOSER_PATH') || define('COMPOSER_PATH', dirname(__FILE__, 3) . '/vendor/autoload.php');

// Durées en secondes.
defined('SECOND') || define('SECOND', 1);
defined('MINUTE') || define('MINUTE', 60);
defined('HOUR')   || define('HOUR', 3600);
defined('DAY')    || define('DAY', 86400);
defined('WEEK')   || define('WEEK', 604800);

defined('CONTROLLERS_PATH') || define('CONTROLLERS_PATH', dirname(__FILE__, 2) . '/Controllers/');
defined('MODELS_PATH') || define('MODELS_PATH', dirname(__FILE__, 2) . '/Models/');
defined('VIEWS_PATH') || define('VIEWS_PATH', dirname(__FILE__, 2) . '/Views/');
defined('PERSO_PATH') || define('PERSO_PATH', dirname(__FILE__, 2) . '/Perso/');
defined('WRITABLE_PATH') || define('WRITABLE_PATH', dirname(__FILE__, 3) . '/writable/');
defined('CACHE_DEFAULT_PATH') || define('CACHE_DEFAULT_PATH', dirname(__FILE__, 3) . '/writable/cache/');

defined('DB_PATH') || define('DB_PATH', WRITABLE_PATH . 'bdd/');
$sqlitePrivate = env('SQLITE_PRIVATE_PATH');
$sqlitePublic  = env('SQLITE_PUBLIC_PATH');
$racineProjet  = dirname(__FILE__, 3) . '/';
defined('PRIVATE_DB_PATH') || define('PRIVATE_DB_PATH', (string) ($sqlitePrivate !== null && $sqlitePrivate !== '' ? $sqlitePrivate : $racineProjet . 'writable/tmp/MabDJULU/'));
defined('PUBLIC_DB_PATH') || define('PUBLIC_DB_PATH', (string) ($sqlitePublic !== null && $sqlitePublic !== '' ? $sqlitePublic : $racineProjet . 'writable/bdd/'));
defined('TEMP_DB_PATH') || define('TEMP_DB_PATH', WRITABLE_PATH . 'tmp/');
defined('TEMP_EXPORT_PATH') || define('TEMP_EXPORT_PATH', DB_PATH . 'tmp/');

defined('ERREUR_CONTROLEUR') || define('ERREUR_CONTROLEUR', VIEWS_PATH . 'erreurs/controleur_vue.php');
defined('ERREUR_METHODE') || define('ERREUR_METHODE', VIEWS_PATH . 'erreurs/methode_vue.php');
defined('ERREUR_VUE') || define('ERREUR_VUE', VIEWS_PATH . 'erreurs/extension_vue.php');
defined('DEFAUT_FICHIER_LOGS') || define('DEFAUT_FICHIER_LOGS', WRITABLE_PATH . 'logs/logs_error.log');

// Chiffrement applicatif des colonnes sensibles.
$cryptageColonnes = env('DB_ENCRYPT_COLUMNS', 'true');
defined('CRYPTAGE_BDD') || define(
    'CRYPTAGE_BDD',
    filter_var($cryptageColonnes, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true
);

// Pagination générique : surchargeable par AppConfigurations.
$itemsParPage = class_exists(\App\AppConfigurations::class)
    ? \App\AppConfigurations::ITEMS_PAR_PAGE
    : 15;
if (isset($_SESSION['ITEMS_PAR_PAGE']) && is_numeric($_SESSION['ITEMS_PAR_PAGE'])) {
    $itemsParPage = (int) $_SESSION['ITEMS_PAR_PAGE'];
}
defined('ITEMS_PAR_PAGE') || define('ITEMS_PAR_PAGE', $itemsParPage);
