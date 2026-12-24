<?php
require_once dirname(__FILE__, 3) . '/vendor/autoload.php';
require_once dirname(__FILE__) . '/Communs.php';
// Chargement natif du fichier .env (sans bibliothèque externe)
loadEnv();

// ── Environnement, erreurs et sessions ───────────────────────────────────
// Les erreurs ne partent plus à l'écran (fuite de chemins, requêtes SQL,
// secrets) sauf si APP_DEBUG=true. Elles sont toujours écrites dans le log.
$appDebug = filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);
$writableDir = dirname(__FILE__, 3) . '/writable/';
foreach ([$writableDir . 'logs/', $writableDir . 'sessions/', $writableDir . 'cache/'] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

error_reporting(E_ALL);
ini_set('display_errors', $appDebug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', $writableDir . 'logs/php_error.log');

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.save_path', $writableDir . 'sessions');
    ini_set('session.use_strict_mode', 'on');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Strict');
    $httpsActif = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    ini_set('session.cookie_secure', $httpsActif ? '1' : '0');
}

// ── Fuseau horaire applicatif ────────────────────────────────────────────
// Priorité : APP_TIMEZONE (.env) → /etc/timezone (système) → UTC.
// Le framework est neutre : une application fixe son fuseau dans APP_TIMEZONE.
$timezoneApplicative = trim((string) env('APP_TIMEZONE', ''));
if ($timezoneApplicative === '' && is_readable('/etc/timezone')) {
    $timezoneApplicative = trim((string) file_get_contents('/etc/timezone'));
}
if ($timezoneApplicative === '' || !@date_default_timezone_set($timezoneApplicative)) {
    date_default_timezone_set('UTC');
}
$sess = $session = new \App\Perso\SessionManager();
$app = new \App\Controllers\BaseControllers();
require_once dirname(__FILE__) . '/Constantes.php';
require_once dirname(__FILE__, 2) . '/Common.php';

$documentRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? '');
$partiesRacine = array_values(array_filter(explode('/', $documentRoot), static fn(string $s): bool => $s !== ''));
$home = $partiesRacine[0] ?? '';
$user = $partiesRacine[1] ?? '';
if ($home === 'home') { // Linux
  arraySess([
    'USERPROFILE'       => '/' . $home . '/' . $user,
    'USERNAME'          => $user,
    'TEMP'              => dirname(__FILE__, 3) . '/writable/tmp/',
    'TEMP_MABDJULU'     => dirname(__FILE__, 3) . '/writable/tmp/MABDJULU/',
    'PROGRAMDATA'       => '/' . $home . '/' . $user . '/.local/share/programdata',
    'APPDATA'           => '/' . $home . '/' . $user . '/.local/share/appdata',
  ]);
} else { // Windows : les variables TEMP/APPDATA viennent déjà de $_SERVER
  arraySess([
    'TEMP'              => dirname(__FILE__, 3) . '/writable/tmp/',
    'TEMP_MABDJULU'     => dirname(__FILE__, 3) . '/writable/tmp/MabDJULU/',
  ]);
}

defined('CONFIG_FICHIER_LOGS') || define('CONFIG_FICHIER_LOGS', 'MabDJULU_error.log');
defined('CONFIG_PHP_LOGS') || define('CONFIG_PHP_LOGS', 'php_error.log');
defined('CONFIG_ERROR') || define('CONFIG_ERROR', 'error.log');
defined('CONFIG_CACHE_ACTIF') || define('CONFIG_CACHE_ACTIF', false);
defined('CONFIG_SECONDES_CACHE') || define('CONFIG_SECONDES_CACHE', 7200);
defined('CONFIG_ETABLISSEMENT') || define('CONFIG_ETABLISSEMENT', \App\AppConfigurations::NOM_APPLICATION);
defined('CHOIX_COULEUR') || define('CHOIX_COULEUR', (string) env('APP_THEME', ''));

defined('CONFIG_THEME_AFFICHAGE') || define('CONFIG_THEME_AFFICHAGE', (string) env('APP_TABLE_THEME', ''));
$get_fonction = strtolower((string) env('APP_ENV', 'production')) === 'development'
    || filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);
defined('DEVELOPPEMENT') || define('DEVELOPPEMENT', $get_fonction);