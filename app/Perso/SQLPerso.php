<?php

declare(strict_types=1);

namespace App\Perso;

use Throwable;
use PDO;
use PDOException;
use InvalidArgumentException;
use App\Perso\ErreursPerso;

require_once dirname(__FILE__, 2) . '/Perso/Configs.php';

/**
 * Gestionnaire de connexion PDO (singleton) avec fonctions de cryptage SQLite.
 */
class SQLPerso extends MyQueryPerso3
{
    private static ?PDO $instance = null;
    private static ?string $sgbd = null;

    /**
     * Cache des connexions sqlite3() par chemin de base : une instance PDO par base.
     *
     * @var array<string, PDO>
     */
    private static array $sqlite3Instances = [];

    protected string $key_password = '';

    // Connexions

    public static function getPDOUrl(string $constante = '', string $sgbd = 'mysql', bool $url = false): PDO
    {
        if (!self::$instance) {
            $config = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ];
            $host = env('DB_HOST', '127.0.0.1');
            $user = env('DB_USER', '');
            $pass = env('DB_PASS', '');
            $constante = $constante !== '' ? $constante : (string) env('DB_NAME', '');
            self::$instance = new PDO("$sgbd:host=$host;dbname=$constante", $user, $pass, $config);
            self::$sgbd = $sgbd;
        }
        return self::$instance;
    }

    public static function getPDO(
        string $host = '127.0.0.1',
        string $dbname = '',
        string $user = '',
        string $password = '',
        string $sgbd = 'mysql',
        ?int $port = null
    ): PDO {
        $password = $password ?: env('DB_PASS', '');
        $config = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ];

        $dsn = match (strtolower($sgbd)) {
            'pgsql' => 'pgsql:host=' . $host . ';dbname=' . $dbname . ($port ? ';port=' . $port : ''),
            'mysql', 'mariadb' => 'mysql:host=' . $host . ';dbname=' . $dbname . ($port ? ';port=' . $port : ''),
            default => throw new InvalidArgumentException("SGBD non supporté: $sgbd (mysql|mariadb|pgsql)"),
        };

        $pdo = new PDO($dsn, $user, $password, $config);
        self::$sgbd = strtolower($sgbd);
        return $pdo;
    }

    public static function sqliteGle(bool $urlTemp = false): ?PDO
    {
        try {
            if (!self::$instance) {
                if (!class_exists('SQLite3')) {
                    throw new \Exception('Extension SQLite3 indisponible : activez pdo_sqlite et sqlite3.');
                }

                $cheminBase = $urlTemp ? '1' : \App\Extras\Config\RuntimeContext::fichierBaseTemporaire();
                if ($cheminBase === null || $cheminBase === '') {
                    $cheminBase = dirname(__FILE__, 3) . '/writable/tmp/MABDJULU/' . \App\AppConfigurations::NOM_BASE_PRINCIPALE . '.db';
                }
                $pdo = self::ouvrirSqlite($cheminBase);

                $pdo = self::encodage($pdo);

                self::$instance = $pdo;
                self::$sgbd = 'sqlite3';
            }
            return self::$instance;
        } catch (Throwable $e) {
            $_SESSION['ERREUR'] = ErreursPerso::catchError($e, true);
            return null;
        }
    }

    public static function sqlite(): ?PDO
    {
        try {
            if (!class_exists('SQLite3')) {
                throw new \Exception('Extension SQLite3 indisponible : activez pdo_sqlite et sqlite3.');
            }

            $fichierTemporaire = \App\Extras\Config\RuntimeContext::fichierBaseTemporaire();
            if ($fichierTemporaire !== null && file_exists($fichierTemporaire)) {

                $pdo = self::ouvrirSqlite($fichierTemporaire);

                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_OBJ);
                $pdo->exec('PRAGMA foreign_keys = ON');

                $pdo = self::encodage($pdo);

                self::$instance = $pdo;
                self::$sgbd = 'sqlite3';
                return $pdo;
            }
            return null;
        } catch (Throwable $e) {
            $_SESSION['ERREUR'] = ErreursPerso::catchError($e, true);
            return null;
        }
    }

    public static function sqlite3(?string $bddName = ''): ?PDO
    {
        try {
            if (!class_exists('SQLite3')) {
                throw new \Exception('Extension SQLite3 indisponible : activez pdo_sqlite et sqlite3.');
            }

            // getSess('choix_bdd') peut être null (aucune base choisie) :
            // on retombe alors sur la base principale, comme sqlite3().
            $bddName = (string) ($bddName ?? '');

            if (!empty($bddName)) {
                $dossier = \App\Extras\Config\RuntimeContext::dossierBasesNommees() . $bddName . '/';
                if (!is_dir($dossier)) {
                    mkdir($dossier, 0755, true);
                }
                $dbPath = $dossier . $bddName . '.db';
            } else {
                $dossier = PRIVATE_DB_PATH;
                if (!is_dir($dossier)) {
                    mkdir($dossier, 0755, true);
                }
                $dbPath = $dossier . \App\AppConfigurations::NOM_BASE_PRINCIPALE . '.db';
            }

            if (isset(self::$sqlite3Instances[$dbPath])) {
                return self::$sqlite3Instances[$dbPath];
            }

            $pdo = self::ouvrirSqlite($dbPath);

            $pdo = self::encodage($pdo, $dbPath);
            // preuve([$dbPath, $pdo]);

            self::$sgbd = 'sqlite3';
            self::$sqlite3Instances[$dbPath] = $pdo;
            return $pdo;
        } catch (Throwable $e) {
            debug(ErreursPerso::catchError($e, true));
            return null;
        }
    }

    public static function encodage(PDO $pdo, ?string $dbPath = null): PDO
    {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_OBJ);
        $pdo->exec('PRAGMA foreign_keys = ON');
        // Enregistrement des fonctions de cryptage, comme sqliteGle()/sqlite() :
        // les requêtes en DECODE()/ENCODE() (ex. Marchandises_verif) fonctionnent
        // aussi sur les connexions sqlite3() (pdo(), pdo_gle, CLI).
        // Conditionnel : certains builds PHP n'embarquent pas pdo_sqlite.

        $sqlperso = new self();
        $encode = fn($data) => $sqlperso->crypter($data);
        $decode = fn($data) => $sqlperso->decrypter($data);

        self::enregistrerFonctionSqlite($pdo, 'ENCODE', $encode, 1);
        self::enregistrerFonctionSqlite($pdo, 'DECODE', $decode, 1);
        self::enregistrerFonctionSqlite($pdo, 'SANS_ACCENTS', [self::class, 'sansAccents'], 1);

        return $pdo;
    }

    /**
     * Ouvre une connexion SQLite.
     *
     * PHP 8.4+ : Pdo\Sqlite (sous-classe de PDO).
     * PHP < 8.4 : PDO.
     */
    private static function ouvrirSqlite(string $chemin): PDO
    {
        if (PHP_VERSION_ID >= 80400 && class_exists('Pdo\\Sqlite')) {
            $classe = 'Pdo\\Sqlite';
            return new $classe('sqlite:' . $chemin);
        }

        return new PDO('sqlite:' . $chemin);
    }

    /**
     * Enregistre une fonction SQL sur une connexion SQLite.
     *
     * PHP 8.4+ : Pdo\Sqlite::createFunction().
     * PHP < 8.4 : PDO::sqliteCreateFunction().
     */
    private static function enregistrerFonctionSqlite(PDO $pdo, string $nom, callable $fonction, int $arguments = 1): void
    {
        if (PHP_VERSION_ID >= 80400 && method_exists($pdo, 'createFunction')) {
            \call_user_func([$pdo, 'createFunction'], $nom, $fonction, $arguments);
            return;
        }

        $pdo->sqliteCreateFunction($nom, $fonction, $arguments);
    }

    public static function mysql(string $constante = ''): PDO
    {
        $base = $constante !== '' ? $constante : (string) env('DB_NAME', '');
        $pass = env('DB_PASS', '');
        return self::getPDO(env('DB_HOST', '127.0.0.1'), $base, env('DB_USER', ''), $pass, 'mysql', (int) env('DB_PORT', 3306));
    }

    public static function mariadb(string $constante = ''): PDO
    {
        return self::mysql($constante);
    }

    /**
     * Connexion PostgreSQL (PDO pgsql).
     *
     * Configuration via le fichier .env :
     *   DB_SGBD=pgsql  DB_HOST=127.0.0.1  DB_PORT=5432  DB_NAME=...  DB_USER=...  DB_PASS=...
     */
    public static function pgsql(string $constante = ''): PDO
    {
        $base = $constante !== '' ? $constante : (string) env('DB_NAME', '');
        $pass = env('DB_PASS', '');
        return self::getPDO(env('DB_HOST', '127.0.0.1'), $base, env('DB_USER', 'postgres'), $pass, 'pgsql', (int) env('DB_PORT', 5432));
    }

    /**
     * Connexion générique : choisit le SGBD via la variable d'environnement DB_SGBD
     * (mysql par défaut, pgsql pris en charge).
     */
    public static function connexion(string $constante = ''): PDO
    {
        $sgbd = strtolower((string) env('DB_SGBD', 'mysql'));
        return match ($sgbd) {
            'pgsql', 'postgres', 'postgresql' => self::pgsql($constante),
            default => self::mysql($constante),
        };
    }

    public static function connecter(string $dsn, string $user = '', string $password = ''): PDO
    {
        $pdo = new PDO($dsn, $user, $password);
        $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $pdo->exec('SET NAMES utf8mb4');
        }
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_OBJ);
        return self::$instance = $pdo;
    }

    // Méthodes utilitaires

    /**
     * Normalise une chaîne pour la recherche : minuscules + suppression des
     * accents (é→e, ç→c, œ→oe…). Enregistrée comme fonction SQLite
     * SANS_ACCENTS sur les connexions (sqliteGle/sqlite/sqlite3) : la
     * recherche « à la frappe » devient insensible à la casse ET aux accents
     * (« developpeur » trouve « Développeur »). Aussi utilisable en PHP pur
     * (ex. filtrage en mémoire de PresenceModel::filtrerReleve()).
     */
    public static function sansAccents(?string $chaine): string
    {
        if ($chaine === null) {
            return '';
        }
        $chaine = mb_strtolower($chaine, 'UTF-8');
        return strtr($chaine, [
            'à' => 'a',
            'á' => 'a',
            'â' => 'a',
            'ã' => 'a',
            'ä' => 'a',
            'å' => 'a',
            'ç' => 'c',
            'è' => 'e',
            'é' => 'e',
            'ê' => 'e',
            'ë' => 'e',
            'ì' => 'i',
            'í' => 'i',
            'î' => 'i',
            'ï' => 'i',
            'ñ' => 'n',
            'ò' => 'o',
            'ó' => 'o',
            'ô' => 'o',
            'õ' => 'o',
            'ö' => 'o',
            'ø' => 'o',
            'ù' => 'u',
            'ú' => 'u',
            'û' => 'u',
            'ü' => 'u',
            'ý' => 'y',
            'ÿ' => 'y',
            'œ' => 'oe',
            'æ' => 'ae',
        ]);
    }

    public function keyPassword(): string
    {
        return env('DB_CRYPT_KEY', $this->key_password);
    }

    public function sgbd(): string
    {
        return self::$sgbd ?? '';
    }

    // Cryptage

    public function encrypt(mixed $data): mixed
    {
        if (is_array($data) || is_object($data)) {
            $callback = fn($item) => $this->crypter($item);
            return is_object($data) ? (object)array_map($callback, (array)$data) : array_map($callback, $data);
        }
        return $this->crypter($data);
    }

    public function decrypt(mixed $data): mixed
    {
        if (is_array($data) || is_object($data)) {
            $callback = fn($item) => $this->decrypter($item);
            return is_object($data) ? (object)array_map($callback, (array)$data) : array_map($callback, $data);
        }
        return $this->decrypter($data);
    }

    // public function crypter(string $chaine): string
    // {
    //     return (CRYPTAGE_BDD ?? false) ? openssl_encrypt($chaine, "AES-128-ECB", $this->key_password) : $chaine;
    // }

    // public function decrypter(string $encrypted_chaine): string
    // {
    //     return (CRYPTAGE_BDD ?? false) ? openssl_decrypt($encrypted_chaine, "AES-128-ECB", $this->key_password) : $encrypted_chaine;
    // }

    public function decode2(string $data): string
    {
        $decode = base64_decode($data);
        if ($decode === false) {
            return '';
        }
        $inflate = gzinflate(str_rot13($decode));
        return $inflate === false ? '' : trim($inflate);
    }

    public function encode2(string $data): string
    {
        $deflate = gzdeflate(str_rot13($data));
        return $deflate === false ? '' : trim(base64_encode($deflate));
    }

    // Méthodes statiques utilitaires

    /**
     * @param array<int|string, mixed>|null $params
     */
    public static function run(PDO $pdo, string $query, ?array $params = null): \PDOStatement|false
    {
        if ($params !== null) {
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            return $stmt;
        }
        return $pdo->query($query);
    }

    public function opere(PDO $pdo, string $query, ?array $params = null, bool $boolRetour = false): mixed
    {
        try {
            if ($params !== null) {
                $stmt = $pdo->prepare($query);
                $ret = $stmt->execute($params);
                return $boolRetour ? $ret : $stmt;
            }
            return $pdo->query($query);
        } catch (Throwable $e) {
            $this->logError($e);
            throw $e;
        }
    }

    /**
     * @param array<int|string, mixed>|null $params
     */
    public static function fetchOne(PDO $pdo, string $query, ?array $params = null): mixed
    {
        $stmt = self::run($pdo, $query, $params);
        return $stmt === false ? false : $stmt->fetchColumn();
    }

    /**
     * @param array<int|string, mixed>|null $params
     * @return array<int|string, mixed>|false
     */
    public static function fetchRow(PDO $pdo, string $query, ?array $params = null): array|false
    {
        $stmt = self::run($pdo, $query, $params);
        return $stmt === false ? false : $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<int|string, mixed>|null $params
     * @return array<int, array<int|string, mixed>>
     */
    public static function fetchAll(PDO $pdo, string $query, ?array $params = null): array
    {
        $stmt = self::run($pdo, $query, $params);
        return $stmt === false ? [] : $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<int|string, mixed>|null $params
     */
    public static function fetchObject(PDO $pdo, string $query, ?array $params = null): object|false
    {
        $stmt = self::run($pdo, $query, $params);
        return $stmt === false ? false : $stmt->fetch(PDO::FETCH_OBJ);
    }

    /**
     * @param array<int|string, mixed>|null $params
     * @return array<int, object>
     */
    public static function fetchAllObject(PDO $pdo, string $query, ?array $params = null): array
    {
        $stmt = self::run($pdo, $query, $params);
        return $stmt === false ? [] : $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    /**
     * @param array<int|string, mixed>|null $params
     * @return array<int|string, mixed>
     */
    public static function fetchAssoc2(PDO $pdo, string $query, ?array $params = null): array
    {
        $stmt = self::run($pdo, $query, $params);
        if ($stmt === false) {
            return [];
        }
        $rows = $stmt->fetchAll(PDO::FETCH_NUM);
        $assoc = [];
        foreach ($rows as $row) {
            $assoc[$row[0]] = $row[1] ?? null;
        }
        return $assoc;
    }

    public static function PDO_lastInsertId(PDO $pdo): string
    {
        $id = $pdo->lastInsertId();
        return $id === false ? '' : $id;
    }

    /**
     * @return array<int, mixed>
     */
    public static function PDO_errorInfo(PDO $pdo): array
    {
        return $pdo->errorInfo();
    }
}
