<?php

declare(strict_types=1);

// Autoloader Composer (classes App\…)
require_once dirname(__DIR__) . '/vendor/autoload.php';

// Helpers procéduraux du framework (loadEnv, env, vue, session, …)
require_once dirname(__DIR__) . '/app/Perso/Communs.php';

// Utilitaires de test partagés (nettoyage des artefacts temporaires, …)
require_once __DIR__ . '/NettoyageTemporaire.php';

// Cache : répertoire isolé pour les tests, pour ne jamais écrire dans
// writable/cache/ de l'application (les tests qui chargent Configs.php
// trouveraient sinon CACHE_DEFAULT_PATH déjà défini par le bootstrap).
defined('CACHE_DEFAULT_PATH') || define('CACHE_DEFAULT_PATH', sys_get_temp_dir() . '/mabdjulu_test_cache/');
defined('CONFIG_SECONDES_CACHE') || define('CONFIG_SECONDES_CACHE', 7200);

// Base SQLite principale : répertoire isolé pour les tests, pour ne jamais
// dépendre de /tmp/MabDJULU/ (créé par root sur certaines machines — mkdir
// refusé pour l'utilisateur courant) ni ouvrir la vraie base de l'application
// de l'application. Constantes.php respecte une PRIVATE_DB_PATH déjà définie.
if (!defined('PRIVATE_DB_PATH')) {
    define('PRIVATE_DB_PATH', sys_get_temp_dir() . '/mabdjulu_test_db/');
}
if (!defined('TEMP_DB_PATH')) {
    define('TEMP_DB_PATH', sys_get_temp_dir() . '/mabdjulu_test_tmp/');
}