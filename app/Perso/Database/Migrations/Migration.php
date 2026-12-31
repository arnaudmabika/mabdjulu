<?php

declare(strict_types=1);

namespace App\Perso\Database\Migrations;

use App\Perso\SQLPerso;

abstract class Migration
{
    protected \PDO $db;
    protected Forge $forge;

    /**
     * @param string $dbName Nom de base (ou '' pour la base privée principale).
     * @param \PDO|null $pdo  PDO à injecter (tests sur base en mémoire).
     */
    public function __construct(string $dbName = '', ?\PDO $pdo = null)
    {
        if ($pdo instanceof \PDO) {
            $this->db = $pdo;
            $this->forge = new Forge($pdo);
        } else {
            $this->init($dbName);
        }
    }

    // NB : pas de type de retour natif ici — les fichiers de migration
    // hérités ne déclarent pas de type, ce qui serait fatal en PHP 8.
    /** @return mixed */
    abstract public function up();
    /** @return mixed */
    abstract public function down();

    protected function init(string $dbName = ''): void
    {
        $pdo = SQLPerso::sqlite3($dbName);
        if (!$pdo instanceof \PDO) {
            throw new \RuntimeException('Connexion SQLite indisponible.');
        }
        $this->db = $pdo;
        $this->forge = new Forge($pdo);
    }

    /**
     * Charge le fichier .env si ce n'est pas déjà fait.
     *
     * La CLI `mabika` ne charge pas Communs.php : sans cela, env() serait
     * indéfinie pendant une migration lancée en ligne de commande.
     */
    private static function chargerEnv(): void
    {
        static $fait = false;
        if ($fait) {
            return;
        }
        $fait = true;

        if (!function_exists('loadEnv')) {
            $fichier = dirname(__FILE__, 3) . '/Communs.php';
            if (is_file($fichier)) {
                require_once $fichier;
            }
        }
        if (function_exists('loadEnv')) {
            loadEnv();
        }
    }

    /**
     * Valeur obligatoire lue dans .env (mot de passe, secret…).
     *
     * Aucun secret ne doit être codé en dur dans une migration : si la
     * variable est absente, la migration échoue au lieu d'écrire un
     * secret public en base.
     *
     * @throws \RuntimeException si la variable est absente ou vide.
     */
    protected function valeurEnvRequise(string $cle): string
    {
        self::chargerEnv();
        $valeur = function_exists('env')
            ? trim((string) env($cle, ''))
            : trim((string) ($_ENV[$cle] ?? getenv($cle) ?: ''));
        if ($valeur === '') {
            throw new \RuntimeException(
                "Variable d'environnement $cle manquante : définissez-la dans .env "
                . '(voir .env.example) avant de lancer la migration.'
            );
        }
        return $valeur;
    }

    // ── Helpers de types SQL génériques (selon le driver PDO) ────────────

    /** Driver PDO réel (sqlite, mysql, pgsql) de la connexion de la migration. */
    protected function driver(): string
    {
        return strtolower((string) $this->db->getAttribute(\PDO::ATTR_DRIVER_NAME));
    }

    protected function int(int $constraint = 11, bool $unsigned = false, bool $autoIncrement = false): string
    {
        $driver = $this->driver();
        if ($autoIncrement) {
            return match ($driver) {
                'mysql' => 'INT' . ($constraint !== 11 ? "($constraint)" : '(11)')
                    . ($unsigned ? ' UNSIGNED' : '') . ' NOT NULL AUTO_INCREMENT PRIMARY KEY',
                'pgsql' => 'SERIAL PRIMARY KEY',
                default => 'INTEGER PRIMARY KEY AUTOINCREMENT',
            };
        }

        return match ($driver) {
            'pgsql' => 'INTEGER',
            'mysql' => "INTEGER($constraint)" . ($unsigned ? ' UNSIGNED' : ''),
            default => "INTEGER($constraint)",
        };
    }

    protected function integer(bool $autoIncrement = false): string
    {
        if ($autoIncrement) {
            return match ($this->driver()) {
                'mysql' => 'INT NOT NULL AUTO_INCREMENT PRIMARY KEY',
                'pgsql' => 'SERIAL PRIMARY KEY',
                default => 'INTEGER PRIMARY KEY AUTOINCREMENT',
            };
        }

        return 'INTEGER';
    }

    protected function varchar(int $constraint = 255): string
    {
        return "VARCHAR($constraint)";
    }

    protected function text(): string
    {
        return 'TEXT';
    }

    protected function boolean(): string
    {
        return match ($this->driver()) {
            'mysql' => 'TINYINT(1) DEFAULT 0',
            'pgsql' => 'BOOLEAN DEFAULT FALSE',
            default => 'INTEGER DEFAULT 0',
        };
    }

    protected function decimal(int $precision = 10, int $scale = 2): string
    {
        return "DECIMAL($precision, $scale)";
    }

    protected function date(): string
    {
        return $this->driver() === 'sqlite' ? 'TEXT' : 'DATE';
    }

    protected function datetime(): string
    {
        return match ($this->driver()) {
            'mysql' => 'DATETIME',
            'pgsql' => 'TIMESTAMP',
            default => 'TEXT',
        };
    }

    protected function timestamp(): string
    {
        $type = $this->driver() === 'sqlite' ? 'TEXT' : 'TIMESTAMP';
        return $type . ' DEFAULT CURRENT_TIMESTAMP';
    }

    protected function json(): string
    {
        return $this->driver() === 'sqlite' ? 'TEXT' : 'JSON';
    }

    /**
     * @return array{field: string, referenceTable: string, referenceField: string, onDelete: string, onUpdate: string}
     */
    protected function foreignId(string $table, string $column = 'id'): array
    {
        return [
            'field' => $table . '_id',
            'referenceTable' => $table,
            'referenceField' => $column,
            'onDelete' => 'CASCADE',
            'onUpdate' => 'CASCADE',
        ];
    }
}