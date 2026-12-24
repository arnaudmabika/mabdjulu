<?php

declare(strict_types=1);

namespace App\Perso;

use Stringable;
use Throwable;

/**
 * LogsPerso — Journalisation simple inspirée de Monolog (PSR-3).
 *
 * Une classe légère, sans dépendance Monolog, à utiliser comme CachePerso.
 * Elle implémente App\Perso\LoggerInterface (contrat interne de forme PSR-3) :
 * c'est un remplaçant direct de Monolog (info(), warning(), error()...).
 *
 *   $log = new LogsPerso('mabdjulu');
 *   $log->info('Utilisateur connecté', ['id' => 42]);
 *   $log->error('Échec de sauvegarde', ['exception' => $e]);
 *
 * Fonctionnalités :
 *  - 8 niveaux de gravité identiques à Monolog (DEBUG → EMERGENCY)
 *  - Filtrage par niveau minimum (minLevel)
 *  - Rotation quotidienne automatique : mabdjulu-2026-08-15.log
 *  - Contexte (tableau) sérialisé en JSON, exceptions normalisées
 *  - Singleton par canal via LogsPerso::getInstance() / helper logs()
 *  - Lecture et nettoyage du journal courant
 *
 * @author Arnaud MABIKA MBOUMBA
 * @version 1.1.0
 */
class LogsPerso implements LoggerInterface
{
    // Niveaux RFC 5424 (identiques à Monolog\Level)
    public const EMERGENCY = 600;
    public const ALERT     = 550;
    public const CRITICAL  = 500;
    public const ERROR     = 400;
    public const WARNING   = 300;
    public const NOTICE    = 250;
    public const INFO      = 200;
    public const DEBUG     = 100;

    /** @var array<string, LogsPerso> Instances singleton par canal */
    private static array $instances = [];

    /** @var string Nom du canal (ex: 'mabdjulu', 'login', 'application') */
    private string $channel;

    /** @var string Répertoire de stockage des journaux */
    private string $logDir;

    /** @var int Niveau minimum enregistré (les niveaux inférieurs sont ignorés) */
    private int $minLevel;

    /** @var string Format de la date dans chaque ligne */
    private string $dateFormat;

    /** @var string Préfixe du fichier (rotation quotidienne) */
    private string $filePrefix;

    /**
     * @param string      $channel    Nom du canal de journalisation.
     * @param string|null $logDir     Répertoire des logs (null = writable/logs/).
     * @param int         $minLevel   Niveau minimum (ex: LogsPerso::WARNING).
     * @param string|null $filePrefix Préfixe du fichier (null = nom du canal).
     */
    public function __construct(
        string $channel = 'mabdjulu',
        ?string $logDir = null,
        int $minLevel = self::DEBUG,
        ?string $filePrefix = null
    ) {
        $this->channel    = $channel;
        $this->logDir     = $logDir ?? (defined('WRITABLE_PATH') ? WRITABLE_PATH . 'logs/' : dirname(__FILE__, 3) . '/writable/logs/');
        $this->minLevel   = $minLevel;
        $this->dateFormat = 'Y-m-d H:i:s';
        $this->filePrefix = $filePrefix ?? $channel;

        $this->ensureDirectory();
    }

    // ------------------------------------------------------------------
    // Singleton
    // ------------------------------------------------------------------

    /**
     * Retourne une instance unique par canal (pattern singleton).
     *
     * @param string      $channel  Nom du canal.
     * @param string|null $logDir   Répertoire des logs.
     * @param int         $minLevel Niveau minimum.
     * @return self
     */
    public static function getInstance(
        string $channel = 'mabdjulu',
        ?string $logDir = null,
        int $minLevel = self::DEBUG
    ): self {
        $key = $channel . '|' . ($logDir ?? '') . '|' . $minLevel;
        if (!isset(self::$instances[$key])) {
            self::$instances[$key] = new self($channel, $logDir, $minLevel);
        }
        return self::$instances[$key];
    }

    // ------------------------------------------------------------------
    // Configuration
    // ------------------------------------------------------------------

    /**
     * Modifie le niveau minimum.
     *
     * @param int $level Niveau (LogsPerso::DEBUG … LogsPerso::EMERGENCY).
     * @return self
     */
    public function setMinLevel(int $level): self
    {
        $this->minLevel = $level;
        return $this;
    }

    /**
     * Niveau minimum courant.
     */
    public function getMinLevel(): int
    {
        return $this->minLevel;
    }

    /**
     * Le canal courant.
     */
    public function getChannel(): string
    {
        return $this->channel;
    }

    /**
     * Le répertoire des logs.
     */
    public function getLogDir(): string
    {
        return $this->logDir;
    }

    /**
     * Un niveau est-il pris en charge (>= minLevel) ?
     */
    public function isHandling(int $level): bool
    {
        return $level >= $this->minLevel;
    }

    // ------------------------------------------------------------------
    // Méthodes PSR-3 (compatibles Monolog)
    // ------------------------------------------------------------------

    public function emergency(string|Stringable $message, array $context = []): void
    {
        $this->write(self::EMERGENCY, $message, $context);
    }

    public function alert(string|Stringable $message, array $context = []): void
    {
        $this->write(self::ALERT, $message, $context);
    }

    public function critical(string|Stringable $message, array $context = []): void
    {
        $this->write(self::CRITICAL, $message, $context);
    }

    public function error(string|Stringable $message, array $context = []): void
    {
        $this->write(self::ERROR, $message, $context);
    }

    public function warning(string|Stringable $message, array $context = []): void
    {
        $this->write(self::WARNING, $message, $context);
    }

    public function notice(string|Stringable $message, array $context = []): void
    {
        $this->write(self::NOTICE, $message, $context);
    }

    public function info(string|Stringable $message, array $context = []): void
    {
        $this->write(self::INFO, $message, $context);
    }

    public function debug(string|Stringable $message, array $context = []): void
    {
        $this->write(self::DEBUG, $message, $context);
    }

    /**
     * Méthode principale PSR-3 : écrit une ligne si le niveau est accepté.
     *
     * @param int|string        $level   Niveau (constante LogsPerso, entier RFC 5424 ou nom PSR-3 ex: 'warning').
     * @param string|Stringable $message Message à journaliser.
     * @param array<string, mixed> $context Contexte (JSON, exceptions normalisées).
     */
    public function log($level, string|Stringable $message, array $context = []): void
    {
        $this->write($this->normalizeLevel($level), $message, $context);
    }

    // ------------------------------------------------------------------
    // Fichier journal
    // ------------------------------------------------------------------

    /**
     * Chemin du fichier du jour (rotation quotidienne).
     */
    public function currentFile(): string
    {
        return $this->logDir . $this->filePrefix . '-' . date('Y-m-d') . '.log';
    }

    /**
     * Alias de currentFile().
     */
    public function getFile(): string
    {
        return $this->currentFile();
    }

    /**
     * Contenu brut du journal du jour.
     *
     * @return string|null null si le fichier n'existe pas.
     */
    public function getContents(): ?string
    {
        $file = $this->currentFile();
        if (!is_file($file)) {
            return null;
        }
        return file_get_contents($file) ?: '';
    }

    /**
     * Vide le journal du jour.
     */
    public function clear(): bool
    {
        $file = $this->currentFile();
        if (is_file($file)) {
            return file_put_contents($file, '') !== false;
        }
        return true;
    }

    /**
     * Liste tous les fichiers de logs du canal (glob).
     *
     * @return string[] Chemins absolus des fichiers.
     */
    public function getLogFiles(): array
    {
        return glob($this->logDir . $this->filePrefix . '-*.log') ?: [];
    }

    // ------------------------------------------------------------------
    // Méthodes internes
    // ------------------------------------------------------------------

    /**
     * Écrit une ligne dans le journal si le niveau est accepté.
     *
     * @param array<string, mixed> $context
     * @return bool true si la ligne a été écrite, false sinon.
     */
    protected function write(int $level, string|Stringable $message, array $context = []): bool
    {
        if (!$this->isHandling($level)) {
            return false;
        }

        $line  = $this->formatLine($level, (string) $message, $context);
        $bytes = @file_put_contents($this->currentFile(), $line, FILE_APPEND | LOCK_EX);

        return $bytes !== false;
    }

    /**
     * Formate une ligne à la manière de Monolog :
     *   [2026-08-15 10:30:00] canal.INFO: message {"contexte":{...}} []
     *
     * @param array<string, mixed> $context
     */
    protected function formatLine(int $level, string $message, array $context): string
    {
        // Un message contenant des retours à la ligne pourrait forger une
        // ligne de log supplémentaire : on les neutralise avant écriture.
        $message = str_replace(["\r", "\n"], ['\\r', '\\n'], $message);
        $contextJson = json_encode(
            $this->normalizeContext($context),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR
        );

        return sprintf(
            "[%s] %s.%s: %s %s []\n",
            date($this->dateFormat),
            $this->channel,
            self::levelName($level),
            $message,
            $contextJson === false ? '{}' : $contextJson
        );
    }

    /**
     * Normalise le contexte : les exceptions deviennent des tableaux lisibles.
     *
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    protected function normalizeContext(array $context): array
    {
        foreach ($context as $key => $value) {
            if ($value instanceof Throwable) {
                $context[$key] = [
                    'class'   => $value::class,
                    'message' => $value->getMessage(),
                    'file'    => $value->getFile(),
                    'line'    => $value->getLine(),
                    'trace'   => $value->getTraceAsString(),
                ];
            }
        }
        return $context;
    }

    /**
     * Convertit un niveau PSR-3 (int ou string) en entier RFC 5424.
     *
     * @param mixed $level
     * @return int
     */
    protected function normalizeLevel(mixed $level): int
    {
        if (is_int($level)) {
            return $level;
        }
        if (is_string($level)) {
            return self::levelValue($level) ?? self::ERROR;
        }
        return self::ERROR;
    }

    /**
     * Nom lisible d'un niveau (ex: 400 → 'ERROR').
     */
    public static function levelName(int $level): string
    {
        return match ($level) {
            self::EMERGENCY => 'EMERGENCY',
            self::ALERT     => 'ALERT',
            self::CRITICAL  => 'CRITICAL',
            self::ERROR     => 'ERROR',
            self::WARNING   => 'WARNING',
            self::NOTICE    => 'NOTICE',
            self::INFO      => 'INFO',
            default         => 'DEBUG',
        };
    }

    /**
     * Valeur numérique d'un nom de niveau (ex: 'warning' → 300).
     *
     * @return int|null null si le nom est inconnu.
     */
    public static function levelValue(string $name): ?int
    {
        return match (strtoupper($name)) {
            'EMERGENCY' => self::EMERGENCY,
            'ALERT'     => self::ALERT,
            'CRITICAL'  => self::CRITICAL,
            'ERROR'     => self::ERROR,
            'WARNING'   => self::WARNING,
            'NOTICE'    => self::NOTICE,
            'INFO'      => self::INFO,
            'DEBUG'     => self::DEBUG,
            default     => null,
        };
    }

    /**
     * Crée le répertoire des logs si nécessaire.
     */
    protected function ensureDirectory(): void
    {
        if (!is_dir($this->logDir)) {
            @mkdir($this->logDir, 0755, true);
        }
    }
}

//============================= Exemple d'utilisation
function Exemple_utilisation_de_LogsPerso(): void
{
    /////////////// 1. Initialisation (comme CachePerso)
    $log = new LogsPerso('mabdjulu', WRITABLE_PATH . 'logs/', LogsPerso::DEBUG);
    // ou en singleton :
    $log = LogsPerso::getInstance('mabdjulu');

    /////////////// 2. Écrire dans le journal (méthodes PSR-3)
    $log->info('Connexion réussie', ['user_id' => 42, 'ip' => $_SERVER['REMOTE_ADDR'] ?? 'local']);
    $log->warning('Tentative de connexion échouée', ['email' => 'x@y.com']);
    $log->error('La sauvegarde de la BDD a échoué', ['code' => 500]);

    $log->critical('Erreur critique', ['exception' => new \RuntimeException('Exemple')]); // exception normalisée

    /////////////// 3. Niveau minimum (filtrage)
    $log->setMinLevel(LogsPerso::WARNING); // DEBUG et INFO ne sont plus écrits
    $log->debug('Ceci ne sera PAS écrit'); // ignoré

    /////////////// 4. Lecture / nettoyage
    $contenu = $log->getContents();          // journal du jour
    $fichier = $log->getFile();              // chemin complet
    $logs    = $log->getLogFiles();          // tous les fichiers du canal
    $log->clear();                           // vide le journal du jour

    /////////////// 5. Helper global (défini dans Communs.php)
    $meme_log = logs('mabdjulu');
    logs('application')->info('Action enregistrée', ['id' => 42]);
}
