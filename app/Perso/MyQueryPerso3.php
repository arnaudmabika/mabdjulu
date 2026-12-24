<?php

declare(strict_types=1);

namespace App\Perso;

use Throwable;
use PDO;
use PDOStatement;
use PDOException;
use InvalidArgumentException;
use RuntimeException;
use Stringable;
use App\Extras\Database\Identifier;
use App\Extras\Database\JoinBuilder;
use App\Extras\Database\MysqlGrammar;
use App\Extras\Database\OrderBuilder;
use App\Extras\Database\PreparedStatementCache;
use App\Extras\Database\SqlGrammar;
use App\Extras\Database\SqlGrammarFactory;
use App\Extras\Database\WhereBuilder;

/**
 * Constructeur de requêtes SQL fluide et intuitif.
 * 
 * Cette classe reproduit fidèlement la syntaxe SQL naturelle avec une API
 * qui respecte les habitudes des développeurs : WHERE suivi de AND/OR explicites.
 * 
 * @author Arnaud MABIKA
 * @version 3.0.0
 */
class MyQueryPerso3
{
    /** @var string Table par défaut */
    protected string $table = 'users';

    /** @var object|null Logger compatible (contrat interne ou PSR-3) */
    protected ?object $logger = null;

    /** @var array<string, mixed> Parties de la requête SQL */
    protected array $sqlParts = [
        'delete' => null,
        'select' => null,
        'insert' => null,
        'update' => null,
        'from' => null,
        'join' => [],
        'where' => [],      // Conditions WHERE/AND/OR stockées
        'group_by' => null,
        'having' => [],
        'order_by' => null,
        'limit' => null,
        'libre_sql' => null,
    ];

    /** @var list<mixed> Valeurs à lier */
    protected array $bindValues = [];

    /** @var bool Indique si WHERE a déjà été utilisé */
    protected bool $whereUsed = false;

    /** @var bool Tri aléatoire demandé (dialecte choisi à la construction SQL) */
    protected bool $randOrder = false;

    /** @var SqlGrammar|null Grammaire SQL courante */
    protected ?SqlGrammar $grammar = null;

    /** @var array<string> Types de jointures valides */
    protected const VALID_JOIN_TYPES = ['INNER', 'LEFT', 'RIGHT', 'FULL', 'CROSS'];

    /** @var string Algorithme de chiffrement */
    protected const CIPHER = 'AES-256-GCM';

    /**
     * Constructeur.
     */
    public function __construct()
    {
        // Logger créé paresseusement (singleton par canal) : aucun coût quand
        // le debug est inactif et une seule instance partagée.
    }

    // ============================================================
    // TRANSACTIONS
    // ============================================================

    /**
     * Ouvre une transaction sur la connexion fournie.
     */
    public function beginTransaction(PDO $pdo): bool
    {
        return $pdo->beginTransaction();
    }

    /**
     * Valide la transaction en cours.
     */
    public function commit(PDO $pdo): bool
    {
        return $pdo->commit();
    }

    /**
     * Annule la transaction en cours.
     */
    public function rollBack(PDO $pdo): bool
    {
        return $pdo->rollBack();
    }

    /**
     * Exécute un traitement dans une transaction, avec annulation automatique
     * en cas d'exception.
     *
     * @template T
     * @param PDO              $pdo      Connexion cible.
     * @param callable(PDO): T $callback Recevoir le PDO, retourne le résultat à propager.
     * @return T
     */
    public function transaction(PDO $pdo, callable $callback): mixed
    {
        $pdo->beginTransaction();

        try {
            $resultat = $callback($pdo);
            $pdo->commit();
            return $resultat;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Initialise le logger par défaut (LogsPerso, type Monolog).
     */
    protected function initializeLogger(): void
    {
        $this->logger = LogsPerso::getInstance(
            'mabdjulu2026',
            dirname(__FILE__, 3) . '/writable/logs/',
            LogsPerso::WARNING
        );
    }

    protected function logger(): ?object
    {
        if ($this->logger === null) {
            $this->initializeLogger();
        }
        return $this->logger;
    }

    // ============================================================
    // MÉTHODES DML (INSERT, SELECT, UPDATE, DELETE)
    // ============================================================

    /**
     * Prépare une requête INSERT.
     * 
     * @param string $table Nom de la table
     * @param non-empty-array<string, scalar|null> $data Données à insérer
     * 
     * @return self Instance fluide
     * 
     * @throws InvalidArgumentException Si les données sont vides
     * 
     * @example $qb->insert('users', ['nom' => 'Dupont', 'email' => 'dupont@test.com']);
     */
    public function insert(string $table, array $data): self
    {
        if (empty($data)) {
            throw new InvalidArgumentException("Données d'insertion vides");
        }

        $columns = implode(',', array_map(static fn(string $c): string => Identifier::valider($c), array_keys($data)));
        $placeholders = implode(',', array_fill(0, count($data), '?'));
        
        $this->sqlParts['insert'] = sprintf(
            "INSERT INTO %s (%s) VALUES (%s)",
            $this->sanitizeIdentifier($table),
            $columns,
            $placeholders
        );
        
        $this->bindValues = array_values($data);
        
        $this->logDebug("Insert préparé", ['table' => $table, 'columns' => array_keys($data)]);
        
        return $this;
    }

    /**
     * Prépare une requête SELECT.
     * 
     * @param non-empty-string|array<int, non-empty-string> $columns Colonnes à sélectionner
     * 
     * @return self Instance fluide
     * 
     * @example $qb->select('id, nom, email');
     * @example $qb->select(['id', 'nom', 'email']);
     * @example $qb->select(); // SELECT *
     */
    public function select(string|array $columns = '*'): self
    {
        $columnStr = is_array($columns) ? implode(', ', $columns) : $columns;
        $this->sqlParts['select'] = "SELECT {$columnStr}";
        
        return $this;
    }

    /**
     * Prépare une requête UPDATE.
     * 
     * @param string $table Nom de la table
     * @param non-empty-array<string, scalar|null> $data Données à mettre à jour
     * 
     * @return self Instance fluide
     * 
     * @throws InvalidArgumentException Si les données sont vides
     * 
     * @example $qb->update('users', ['nom' => 'Martin'])->where(['id' => 5]);
     */
    public function update(string $table, array $data): self
    {
        if (empty($data)) {
            throw new InvalidArgumentException("Données de mise à jour vides");
        }

        $sets = [];
        foreach ($data as $column => $value) {
            $colonne = Identifier::valider((string) $column);
            $sets[] = "{$colonne} = ?";
            $this->bindValues[] = $value;
        }
        
        $this->sqlParts['update'] = sprintf(
            "UPDATE %s SET %s",
            $this->sanitizeIdentifier($table),
            implode(', ', $sets)
        );
        
        $this->logDebug("Update préparé", ['table' => $table, 'columns' => array_keys($data)]);
        
        return $this;
    }

    /**
     * Prépare une requête DELETE.
     * 
     * @param string $table Nom de la table
     * 
     * @return self Instance fluide
     * 
     * @example $qb->delete('users')->where(['id' => 5]);
     */
    public function delete(string $table): self
    {
        $this->sqlParts['delete'] = "DELETE FROM " . $this->sanitizeIdentifier($table);
        
        $this->logDebug("Delete préparé", ['table' => $table]);
        
        return $this;
    }

    /**
     * Définit la clause FROM.
     * 
     * @param string $table Nom de la table
     * 
     * @return self Instance fluide
     * 
     * @example $qb->from('users');
     * @example $qb->from('users AS u');
     */
    public function from(string $table = ''): self
    {
        $tableName = !empty($table) ? $table : $this->table;
        // Gérer les alias : 'table AS alias' → sanitiser chaque partie
        if (preg_match('/^(\S+)\s+AS\s+(\S+)$/i', $tableName, $m)) {
            $this->sqlParts['from'] = 'FROM ' . $this->sanitizeIdentifier($m[1]) . ' AS ' . $this->sanitizeIdentifier($m[2]);
        } else {
            $this->sqlParts['from'] = 'FROM ' . $this->sanitizeIdentifier($tableName);
        }
        return $this;
    }

    // ============================================================
    // JOINTURES
    // ============================================================

    /**
     * Ajoute une jointure SQL.
     * 
     * @param non-empty-string $table Table à joindre
     * @param non-empty-string $condition Condition de jointure
     * @param 'INNER'|'LEFT'|'RIGHT'|'FULL'|'CROSS' $type Type de jointure
     * 
     * @return self Instance fluide
     * 
     * @throws InvalidArgumentException Si le type est invalide
     * 
     * @example $qb->join('orders', 'users.id = orders.user_id', 'LEFT');
     */
    public function join(string $table, string $condition, string $type = 'INNER'): self
    {
        $type = strtoupper($type);
        
        if (!in_array($type, self::VALID_JOIN_TYPES, true)) {
            throw new InvalidArgumentException(
                sprintf("Type de jointure invalide: %s", $type)
            );
        }

        // Gérer les alias dans la table jointe
        if (preg_match('/^(\S+)\s+AS\s+(\S+)$/i', $table, $m)) {
            $safeTable = $this->sanitizeIdentifier($m[1]) . ' AS ' . $this->sanitizeIdentifier($m[2]);
        } else {
            $safeTable = $this->sanitizeIdentifier($table);
        }
        $this->sqlParts['join'][] = (new JoinBuilder())->construire($type, $safeTable, $condition);
        
        return $this;
    }

    /**
     * Ajoute une jointure LEFT.
     * 
     * @param non-empty-string $table Table à joindre
     * @param non-empty-string $condition Condition de jointure
     * 
     * @example $qb->leftJoin('orders', 'users.id = orders.user_id');
     */
    public function leftJoin(string $table, string $condition): self
    {
        return $this->join($table, $condition, 'LEFT');
    }

    /**
     * Ajoute une jointure RIGHT.
     * 
     * @param non-empty-string $table Table à joindre
     * @param non-empty-string $condition Condition de jointure
     */
    public function rightJoin(string $table, string $condition): self
    {
        return $this->join($table, $condition, 'RIGHT');
    }

    /**
     * Ajoute une jointure INNER.
     * 
     * @param non-empty-string $table Table à joindre
     * @param non-empty-string $condition Condition de jointure
     */
    public function innerJoin(string $table, string $condition): self
    {
        return $this->join($table, $condition, 'INNER');
    }

    // ============================================================
    // CONDITIONS WHERE, AND, OR - SYNTAXE SQL NATURELLE
    // ============================================================

    /**
     * Ajoute la clause WHERE initiale.
     * 
     * C'est la PREMIÈRE condition de la requête.
     * 
     * @param non-empty-array<string, scalar|null> $conditions Conditions (colonne => valeur)
     * @param '='|'!='|'<'|'>'|'<='|'>='|'LIKE'|'NOT LIKE' $operator Opérateur
     * 
     * @return self Instance fluide
     * 
     * @throws RuntimeException Si WHERE est déjà utilisé (utilisez AND ou OR)
     * 
     * @example 
     * $qb->select()->from('users')->where(['statut' => 'actif']);
     * // SQL: SELECT * FROM users WHERE statut = 'actif'
     */
    public function where(array $conditions, string $operator = '='): self
    {
        if ($this->whereUsed) {
            throw new RuntimeException(
                "WHERE est déjà défini. Utilisez and() ou or() pour ajouter des conditions supplémentaires."
            );
        }

        $this->addCondition('WHERE', $conditions, $operator);
        $this->whereUsed = true;
        
        return $this;
    }

    /**
     * Ajoute une condition AND.
     * 
     * Doit être précédé de WHERE.
     * 
     * @param non-empty-array<string, scalar|null> $conditions Conditions (colonne => valeur)
     * @param '='|'!='|'<'|'>'|'<='|'>='|'LIKE'|'NOT LIKE' $operator Opérateur
     * 
     * @return self Instance fluide
     * 
     * @throws RuntimeException Si WHERE n'est pas défini avant
     * 
     * @example
     * $qb->select()->from('users')
     *    ->where(['statut' => 'actif'])
     *    ->and(['age' => 18], '>=');
     * // SQL: SELECT * FROM users WHERE statut = 'actif' AND age >= 18
     */
    public function and(array $conditions, string $operator = '='): self
    {
        if (!$this->whereUsed) {
            throw new RuntimeException(
                "and() doit être précédé de where(). Utilisez where() pour la première condition."
            );
        }

        $this->addCondition('AND', $conditions, $operator);
        
        return $this;
    }

    /**
     * Ajoute une condition OR.
     * 
     * Doit être précédé de WHERE.
     * 
     * @param non-empty-array<string, scalar|null> $conditions Conditions (colonne => valeur)
     * @param '='|'!='|'<'|'>'|'<='|'>='|'LIKE'|'NOT LIKE' $operator Opérateur
     * 
     * @return self Instance fluide
     * 
     * @throws RuntimeException Si WHERE n'est pas défini avant
     * 
     * @example
     * $qb->select()->from('users')
     *    ->where(['role' => 'admin'])
     *    ->or(['role' => 'moderateur']);
     * // SQL: SELECT * FROM users WHERE role = 'admin' OR role = 'moderateur'
     */
    public function or(array $conditions, string $operator = '='): self
    {
        if (!$this->whereUsed) {
            throw new RuntimeException(
                "or() doit être précédé de where(). Utilisez where() pour la première condition."
            );
        }

        $this->addCondition('OR', $conditions, $operator);
        
        return $this;
    }

    /**
     * WHERE IN - Première condition.
     * 
     * @param string $field Nom du champ
     * @param non-empty-list<scalar> $values Valeurs possibles
     * 
     * @return self Instance fluide
     * 
     * @throws RuntimeException Si WHERE est déjà utilisé
     * 
     * @example $qb->whereIn('id', [1, 2, 3, 4, 5]);
     * // SQL: WHERE id IN (1, 2, 3, 4, 5)
     */
    public function whereIn(string $field, array $values): self
    {
        if ($this->whereUsed) {
            throw new RuntimeException("WHERE est déjà défini. Utilisez andIn() ou orIn().");
        }

        $this->addInCondition('WHERE', $field, $values, 'IN');
        $this->whereUsed = true;
        
        return $this;
    }

    /**
     * AND IN - Ajoute une condition IN avec AND.
     * 
     * @param string $field Nom du champ
     * @param non-empty-list<scalar> $values Valeurs possibles
     * 
     * @return self Instance fluide
     * 
     * @throws RuntimeException Si WHERE n'est pas défini
     * 
     * @example
     * $qb->where(['statut' => 'actif'])->andIn('role', ['admin', 'moderateur']);
     * // SQL: WHERE statut = 'actif' AND role IN ('admin', 'moderateur')
     */
    public function andIn(string $field, array $values): self
    {
        if (!$this->whereUsed) {
            throw new RuntimeException("andIn() doit être précédé de where().");
        }

        $this->addInCondition('AND', $field, $values, 'IN');
        
        return $this;
    }

    /**
     * OR IN - Ajoute une condition IN avec OR.
     * 
     * @param string $field Nom du champ
     * @param non-empty-list<scalar> $values Valeurs possibles
     * 
     * @return self Instance fluide
     * 
     * @throws RuntimeException Si WHERE n'est pas défini
     * 
     * @example
     * $qb->where(['statut' => 'actif'])->orIn('role', ['banni', 'suspendu']);
     * // SQL: WHERE statut = 'actif' OR role IN ('banni', 'suspendu')
     */
    public function orIn(string $field, array $values): self
    {
        if (!$this->whereUsed) {
            throw new RuntimeException("orIn() doit être précédé de where().");
        }

        $this->addInCondition('OR', $field, $values, 'IN');
        
        return $this;
    }

    /**
     * WHERE NOT IN - Première condition.
     * 
     * @param string $field Nom du champ
     * @param non-empty-list<scalar> $values Valeurs à exclure
     * 
     * @return self Instance fluide
     * 
     * @throws RuntimeException Si WHERE est déjà utilisé
     */
    public function whereNotIn(string $field, array $values): self
    {
        if ($this->whereUsed) {
            throw new RuntimeException("WHERE est déjà défini. Utilisez andNotIn() ou orNotIn().");
        }

        $this->addInCondition('WHERE', $field, $values, 'NOT IN');
        $this->whereUsed = true;
        
        return $this;
    }

    /**
     * AND NOT IN - Ajoute une condition NOT IN avec AND.
     * 
     * @param string $field Nom du champ
     * @param non-empty-list<scalar> $values Valeurs à exclure
     * 
     * @return self Instance fluide
     * 
     * @throws RuntimeException Si WHERE n'est pas défini
     */
    public function andNotIn(string $field, array $values): self
    {
        if (!$this->whereUsed) {
            throw new RuntimeException("andNotIn() doit être précédé de where().");
        }

        $this->addInCondition('AND', $field, $values, 'NOT IN');
        
        return $this;
    }

    /**
     * OR NOT IN - Ajoute une condition NOT IN avec OR.
     * 
     * @param string $field Nom du champ
     * @param non-empty-list<scalar> $values Valeurs à exclure
     * 
     * @return self Instance fluide
     * 
     * @throws RuntimeException Si WHERE n'est pas défini
     */
    public function orNotIn(string $field, array $values): self
    {
        if (!$this->whereUsed) {
            throw new RuntimeException("orNotIn() doit être précédé de where().");
        }

        $this->addInCondition('OR', $field, $values, 'NOT IN');
        
        return $this;
    }

    /**
     * WHERE NULL - Première condition.
     * 
     * @param string $field Nom du champ
     * 
     * @return self Instance fluide
     * 
     * @throws RuntimeException Si WHERE est déjà utilisé
     * 
     * @example $qb->whereNull('date_suppression');
     * // SQL: WHERE date_suppression IS NULL
     */
    public function whereNull(string $field): self
    {
        if ($this->whereUsed) {
            throw new RuntimeException("WHERE est déjà défini. Utilisez andNull() ou orNull().");
        }

        $this->addNullCondition('WHERE', $field, 'IS NULL');
        $this->whereUsed = true;
        
        return $this;
    }

    /**
     * AND NULL - Ajoute une condition IS NULL avec AND.
     * 
     * @param string $field Nom du champ
     * 
     * @return self Instance fluide
     * 
     * @throws RuntimeException Si WHERE n'est pas défini
     * 
     * @example $qb->where(['statut' => 'actif'])->andNull('date_derniere_connexion');
     * // SQL: WHERE statut = 'actif' AND date_derniere_connexion IS NULL
     */
    public function andNull(string $field): self
    {
        if (!$this->whereUsed) {
            throw new RuntimeException("andNull() doit être précédé de where().");
        }

        $this->addNullCondition('AND', $field, 'IS NULL');
        
        return $this;
    }

    /**
     * OR NULL - Ajoute une condition IS NULL avec OR.
     * 
     * @param string $field Nom du champ
     * 
     * @return self Instance fluide
     * 
     * @throws RuntimeException Si WHERE n'est pas défini
     */
    public function orNull(string $field): self
    {
        if (!$this->whereUsed) {
            throw new RuntimeException("orNull() doit être précédé de where().");
        }

        $this->addNullCondition('OR', $field, 'IS NULL');
        
        return $this;
    }

    /**
     * WHERE NOT NULL - Première condition.
     * 
     * @param string $field Nom du champ
     * 
     * @return self Instance fluide
     * 
     * @throws RuntimeException Si WHERE est déjà utilisé
     * 
     * @example $qb->whereNotNull('email_verifie_at');
     * // SQL: WHERE email_verifie_at IS NOT NULL
     */
    public function whereNotNull(string $field): self
    {
        if ($this->whereUsed) {
            throw new RuntimeException("WHERE est déjà défini. Utilisez andNotNull() ou orNotNull().");
        }

        $this->addNullCondition('WHERE', $field, 'IS NOT NULL');
        $this->whereUsed = true;
        
        return $this;
    }

    /**
     * AND NOT NULL - Ajoute une condition IS NOT NULL avec AND.
     * 
     * @param string $field Nom du champ
     * 
     * @return self Instance fluide
     * 
     * @throws RuntimeException Si WHERE n'est pas défini
     */
    public function andNotNull(string $field): self
    {
        if (!$this->whereUsed) {
            throw new RuntimeException("andNotNull() doit être précédé de where().");
        }

        $this->addNullCondition('AND', $field, 'IS NOT NULL');
        
        return $this;
    }

    /**
     * OR NOT NULL - Ajoute une condition IS NOT NULL avec OR.
     * 
     * @param string $field Nom du champ
     * 
     * @return self Instance fluide
     * 
     * @throws RuntimeException Si WHERE n'est pas défini
     */
    public function orNotNull(string $field): self
    {
        if (!$this->whereUsed) {
            throw new RuntimeException("orNotNull() doit être précédé de where().");
        }

        $this->addNullCondition('OR', $field, 'IS NOT NULL');
        
        return $this;
    }

    // Alias des variantes whereNull / whereNotNull (syntaxe whereIsNull…)

    public function whereIsNull(string $field): self
    {
        return $this->whereNull($field);
    }

    public function whereIsNotNull(string $field): self
    {
        return $this->whereNotNull($field);
    }

    public function andIsNull(string $field): self
    {
        return $this->andNull($field);
    }

    public function orIsNull(string $field): self
    {
        return $this->orNull($field);
    }

    public function andIsNotNull(string $field): self
    {
        return $this->andNotNull($field);
    }

    public function orIsNotNull(string $field): self
    {
        return $this->orNotNull($field);
    }

    /**
     * WHERE BETWEEN - Première condition.
     * 
     * @param string $field Nom du champ
     * @param array{0: scalar, 1: scalar} $range Plage [min, max]
     * 
     * @return self Instance fluide
     * 
     * @throws InvalidArgumentException Si le tableau n'a pas 2 valeurs
     * @throws RuntimeException Si WHERE est déjà utilisé
     * 
     * @example $qb->whereBetween('age', [18, 65]);
     * // SQL: WHERE age BETWEEN 18 AND 65
     */
    public function whereBetween(string $field, array $range): self
    {
        if ($this->whereUsed) {
            throw new RuntimeException("WHERE est déjà défini. Utilisez andBetween() ou orBetween().");
        }

        $this->addBetweenCondition('WHERE', $field, $range, false);
        $this->whereUsed = true;
        
        return $this;
    }

    /**
     * AND BETWEEN - Ajoute une condition BETWEEN avec AND.
     * 
     * @param string $field Nom du champ
     * @param array{0: scalar, 1: scalar} $range Plage [min, max]
     * 
     * @return self Instance fluide
     * 
     * @throws InvalidArgumentException Si le tableau n'a pas 2 valeurs
     * @throws RuntimeException Si WHERE n'est pas défini
     * 
     * @example $qb->where(['statut' => 'actif'])->andBetween('age', [18, 65]);
     * // SQL: WHERE statut = 'actif' AND age BETWEEN 18 AND 65
     */
    public function andBetween(string $field, array $range): self
    {
        if (!$this->whereUsed) {
            throw new RuntimeException("andBetween() doit être précédé de where().");
        }

        $this->addBetweenCondition('AND', $field, $range, false);
        
        return $this;
    }

    /**
     * OR BETWEEN - Ajoute une condition BETWEEN avec OR.
     * 
     * @param string $field Nom du champ
     * @param array{0: scalar, 1: scalar} $range Plage [min, max]
     * 
     * @return self Instance fluide
     * 
     * @throws InvalidArgumentException Si le tableau n'a pas 2 valeurs
     * @throws RuntimeException Si WHERE n'est pas défini
     */
    public function orBetween(string $field, array $range): self
    {
        if (!$this->whereUsed) {
            throw new RuntimeException("orBetween() doit être précédé de where().");
        }

        $this->addBetweenCondition('OR', $field, $range, false);
        
        return $this;
    }

    /**
     * WHERE NOT BETWEEN - Première condition.
     * 
     * @param string $field Nom du champ
     * @param array{0: scalar, 1: scalar} $range Plage [min, max]
     * 
     * @return self Instance fluide
     * 
     * @throws InvalidArgumentException Si le tableau n'a pas 2 valeurs
     * @throws RuntimeException Si WHERE est déjà utilisé
     * 
     * @example $qb->whereNotBetween('age', [0, 18]);
     * // SQL: WHERE age NOT BETWEEN 0 AND 18
     */
    public function whereNotBetween(string $field, array $range): self
    {
        if ($this->whereUsed) {
            throw new RuntimeException("WHERE est déjà défini. Utilisez andNotBetween() ou orNotBetween().");
        }

        $this->addBetweenCondition('WHERE', $field, $range, true);
        $this->whereUsed = true;
        
        return $this;
    }

    /**
     * AND NOT BETWEEN - Ajoute une condition NOT BETWEEN avec AND.
     * 
     * @param string $field Nom du champ
     * @param array{0: scalar, 1: scalar} $range Plage [min, max]
     * 
     * @return self Instance fluide
     * 
     * @throws InvalidArgumentException Si le tableau n'a pas 2 valeurs
     * @throws RuntimeException Si WHERE n'est pas défini
     */
    public function andNotBetween(string $field, array $range): self
    {
        if (!$this->whereUsed) {
            throw new RuntimeException("andNotBetween() doit être précédé de where().");
        }

        $this->addBetweenCondition('AND', $field, $range, true);
        
        return $this;
    }

    /**
     * OR NOT BETWEEN - Ajoute une condition NOT BETWEEN avec OR.
     * 
     * @param string $field Nom du champ
     * @param array{0: scalar, 1: scalar} $range Plage [min, max]
     * 
     * @return self Instance fluide
     * 
     * @throws InvalidArgumentException Si le tableau n'a pas 2 valeurs
     * @throws RuntimeException Si WHERE n'est pas défini
     */
    public function orNotBetween(string $field, array $range): self
    {
        if (!$this->whereUsed) {
            throw new RuntimeException("orNotBetween() doit être précédé de where().");
        }

        $this->addBetweenCondition('OR', $field, $range, true);
        
        return $this;
    }

    /**
     * WHERE COLUMN - Comparaison entre colonnes (première condition).
     * 
     * @param non-empty-string $field1 Première colonne
     * @param non-empty-string $field2 Deuxième colonne
     * @param '='|'!='|'<'|'>'|'<='|'>=' $operator Opérateur
     * 
     * @return self Instance fluide
     * 
     * @throws RuntimeException Si WHERE est déjà utilisé
     * 
     * @example $qb->whereColumn('date_expedition', 'date_prevue', '>');
     * // SQL: WHERE date_expedition > date_prevue
     */
    public function whereColumn(string $field1, string $field2, string $operator = '='): self
    {
        if ($this->whereUsed) {
            throw new RuntimeException("WHERE est déjà défini. Utilisez andColumn() ou orColumn().");
        }

        $this->sqlParts['where'][] = [
            'type' => 'column',
            'logical' => 'WHERE',
            'field1' => $field1,
            'operator' => $operator,
            'field2' => $field2
        ];
        
        $this->whereUsed = true;
        
        return $this;
    }

    /**
     * AND COLUMN - Comparaison entre colonnes avec AND.
     * 
     * @param non-empty-string $field1 Première colonne
     * @param non-empty-string $field2 Deuxième colonne
     * @param '='|'!='|'<'|'>'|'<='|'>=' $operator Opérateur
     * 
     * @return self Instance fluide
     * 
     * @throws RuntimeException Si WHERE n'est pas défini
     * 
     * @example $qb->where(['statut' => 'expedie'])->andColumn('date_expedition', 'date_prevue', '>');
     * // SQL: WHERE statut = 'expedie' AND date_expedition > date_prevue
     */
    public function andColumn(string $field1, string $field2, string $operator = '='): self
    {
        if (!$this->whereUsed) {
            throw new RuntimeException("andColumn() doit être précédé de where().");
        }

        $this->sqlParts['where'][] = [
            'type' => 'column',
            'logical' => 'AND',
            'field1' => $field1,
            'operator' => $operator,
            'field2' => $field2
        ];
        
        return $this;
    }

    /**
     * OR COLUMN - Comparaison entre colonnes avec OR.
     * 
     * @param non-empty-string $field1 Première colonne
     * @param non-empty-string $field2 Deuxième colonne
     * @param '='|'!='|'<'|'>'|'<='|'>=' $operator Opérateur
     * 
     * @return self Instance fluide
     * 
     * @throws RuntimeException Si WHERE n'est pas défini
     */
    public function orColumn(string $field1, string $field2, string $operator = '='): self
    {
        if (!$this->whereUsed) {
            throw new RuntimeException("orColumn() doit être précédé de where().");
        }

        $this->sqlParts['where'][] = [
            'type' => 'column',
            'logical' => 'OR',
            'field1' => $field1,
            'operator' => $operator,
            'field2' => $field2
        ];
        
        return $this;
    }

    // ============================================================
    // CONDITIONS SQL LIBRES
    // ============================================================

    /**
     * WHERE RAW — condition SQL brute (première condition).
     * 
     * @param non-empty-string $sql Fragment SQL (ex: "age > ?")
     * @param list<scalar|null> $params Paramètres à lier
     * 
     * @return self Instance fluide
     * 
     * @example $qb->whereRaw("YEAR(date_creation) = ?", [2026]);
     * // SQL: WHERE YEAR(date_creation) = 2026
     */
    public function whereRaw(string $sql, array $params = []): self
    {
        if ($this->whereUsed) {
            throw new RuntimeException("WHERE est déjà défini. Utilisez andRaw() ou orRaw().");
        }

        $this->sqlParts['where'][] = [
            'type' => 'raw',
            'logical' => 'WHERE',
            'sql' => $sql,
        ];
        $this->bindValues = array_merge($this->bindValues, $params);
        $this->whereUsed = true;

        return $this;
    }

    /**
     * AND RAW — condition SQL brute avec AND.
     * 
     * @param non-empty-string $sql Fragment SQL
     * @param list<scalar|null> $params Paramètres à lier
     * 
     * @return self Instance fluide
     * 
     * @example $qb->where(['statut' => 'Y'])->andRaw("COUNT(*) > ?", [5]);
     */
    public function andRaw(string $sql, array $params = []): self
    {
        if (!$this->whereUsed) {
            throw new RuntimeException("andRaw() doit être précédé de where().");
        }

        $this->sqlParts['where'][] = [
            'type' => 'raw',
            'logical' => 'AND',
            'sql' => $sql,
        ];
        $this->bindValues = array_merge($this->bindValues, $params);

        return $this;
    }

    /**
     * OR RAW — condition SQL brute avec OR.
     * 
     * @param non-empty-string $sql Fragment SQL
     * @param list<scalar|null> $params Paramètres à lier
     * 
     * @return self Instance fluide
     */
    public function orRaw(string $sql, array $params = []): self
    {
        if (!$this->whereUsed) {
            throw new RuntimeException("orRaw() doit être précédé de where().");
        }

        $this->sqlParts['where'][] = [
            'type' => 'raw',
            'logical' => 'OR',
            'sql' => $sql,
        ];
        $this->bindValues = array_merge($this->bindValues, $params);

        return $this;
    }

    // ============================================================
    // OR POUR CONDITIONS BASIQUES
    // ============================================================

    /**
     * OR WHERE — condition basique avec OR (ex: WHERE a OR b).
     * 
     * @param non-empty-array<string, scalar|null> $conditions
     * @param '='|'!='|'<'|'>'|'<='|'>='|'LIKE'|'NOT LIKE' $operator
     * 
     * @return self Instance fluide
     * 
     * @example $qb->where(['role' => 'admin'])->orWhere(['role' => 'superadmin']);
     * // SQL: WHERE role = 'admin' OR role = 'superadmin'
     */
    public function orWhere(array $conditions, string $operator = '='): self
    {
        if (!$this->whereUsed) {
            throw new RuntimeException("orWhere() doit être précédé de where().");
        }

        $this->addCondition('OR', $conditions, $operator);

        return $this;
    }

    /**
     * OR WHERE IN.
     * 
     * @param non-empty-string $field
     * @param non-empty-list<scalar> $values
     * 
     * @return self Instance fluide
     */
    public function orWhereIn(string $field, array $values): self
    {
        if (!$this->whereUsed) {
            throw new RuntimeException("orWhereIn() doit être précédé de where().");
        }

        $this->addInCondition('OR', $field, $values, 'IN');

        return $this;
    }

    // ============================================================
    // INCRÉMENT / DÉCRÉMENT
    // ============================================================

    /**
     * Incrémenter une colonne (UPDATE ... SET col = col + ?).
     * 
     * @param string $column Colonne à incrémenter
     * @param float|int $amount Montant (défaut 1)
     * 
     * @return self Instance fluide
     * 
     * @throws RuntimeException Si ce n'est pas un UPDATE
     * 
     * @example $qb->update('stats', ['vues' => 0])->where(['id' => 1])->increment('vues');
     * // SQL: UPDATE stats SET vues = vues + 1 WHERE id = 1
     */
    public function increment(string $column, float|int $amount = 1): self
    {
        if (empty($this->sqlParts['update'])) {
            throw new RuntimeException("increment() nécessite un update() préalable.");
        }

        $colonne = Identifier::valider($column);
        $this->sqlParts['update'] .= ", {$colonne} = {$colonne} + ?";
        $this->bindValues[] = $amount;

        return $this;
    }

    /**
     * Décrémenter une colonne (UPDATE ... SET col = col - ?).
     * 
     * @param string $column Colonne à décrémenter
     * @param float|int $amount Montant (défaut 1)
     * 
     * @return self Instance fluide
     */
    public function decrement(string $column, float|int $amount = 1): self
    {
        return $this->increment($column, -$amount);
    }

    // ============================================================
    // SÉLECTION AVANCÉE
    // ============================================================

    /**
     * Ajouter des colonnes à la sélection (chaîne additive).
     * 
     * @param non-empty-string|array<non-empty-string> $columns Colonnes supplémentaires
     * 
     * @return self Instance fluide
     * 
     * @example $qb->select('id, nom')->addSelect('email, telephone');
     * // SQL: SELECT id, nom, email, telephone FROM ...
     */
    public function addSelect(string|array $columns): self
    {
        $new = is_array($columns) ? implode(', ', $columns) : $columns;
        if ($this->sqlParts['select'] !== null && $this->sqlParts['select'] !== '') {
            // Retirer le SELECT initial pour le reconstruire
            $existing = preg_replace('/^SELECT\s+/i', '', $this->sqlParts['select']);
            $this->sqlParts['select'] = "SELECT {$existing}, {$new}";
        } else {
            $this->sqlParts['select'] = "SELECT {$new}";
        }
        return $this;
    }

    /**
     * Sélection distinct (élimine les doublons).
     * 
     * @return self Instance fluide
     * 
     * @example $qb->distinct()->select('categorie_id')->from('articles');
     * // SQL: SELECT DISTINCT categorie_id FROM articles
     */
    public function distinct(): self
    {
        if ($this->sqlParts['select'] !== null && $this->sqlParts['select'] !== '') {
            $this->sqlParts['select'] = preg_replace('/^SELECT\s+/i', 'SELECT DISTINCT ', $this->sqlParts['select']);
        } else {
            $this->sqlParts['select'] = 'SELECT DISTINCT *';
        }
        return $this;
    }

    // ============================================================
    // HAVING RAW
    // ============================================================

    /**
     * HAVING avec condition SQL brute.
     * 
     * @param non-empty-string $sql Fragment HAVING (ex: "total > ?")
     * @param list<scalar|null> $params Paramètres à lier
     * 
     * @return self Instance fluide
     * 
     * @example $qb->select('categorie_id, COUNT(*) AS total')
     *     ->from('presences')
     *     ->groupBy('categorie_id')
     *     ->havingRaw('total > ?', [10]);
     */
    public function havingRaw(string $sql, array $params = []): self
    {
        $this->sqlParts['having'][] = [
            'type' => 'raw',
            'sql' => $sql,
        ];
        $this->bindValues = array_merge($this->bindValues, $params);
        return $this;
    }

    // ============================================================
    // CONDITIONS CONDITIONNELLES
    // ============================================================

    /**
     * Applique une condition de façon conditionnelle.
     * 
     * Si $condition est true, la callback est exécutée.
     * 
     * @param mixed $condition Valeur ou callback testant la condition
     * @param \Closure(self, mixed): self $callback Builder callback
     * @param \Closure(self, mixed): self|null $fallback Callback si condition fausse (optionnel)
     * 
     * @return self Instance fluide
     * 
     * @example $qb->select()->from('articles')
     *     ->when($departementId, function($qb, $id) {
     *         return $qb->where(['categorie_id' => $id]);
     *     });
     */
    public function when(mixed $condition, \Closure $callback, ?\Closure $fallback = null): self
    {
        if ($condition) {
            return $callback($this, $condition);
        }
        if ($fallback !== null) {
            return $fallback($this, $condition);
        }
        return $this;
    }

    // ============================================================
    // PAGINATION & EXTRACTION
    // ============================================================

    /**
     * Pagination complète : retourne les données + les métadonnées.
     * 
     * @param PDO $pdo Instance PDO
     * @param int $currentPage Page courante (défaut 1)
     * @param int $perPage Éléments par page (défaut 15)
     * 
     * @return array{data: list<object>, current_page: int, per_page: int, total: int, last_page: int, from: int, to: int}
     * 
     * @example $result = $qb->select()->from('articles')->paginate($pdo, 2, 20);
     * // $result['data']      → les 20 résultats de la page 2
     * // $result['total']     → nombre total d'enregistrements
     * // $result['last_page'] → numéro de la dernière page
     */
    public function paginate(PDO $pdo, int $currentPage = 1, int $perPage = 15): array
    {
        $currentPage = max(1, $currentPage);
        $perPage = max(1, $perPage);

        // Compter le total (sans ORDER BY ni LIMIT)
        $total = $this->countOptimise($pdo);

        $lastPage = max(1, (int) ceil($total / $perPage));
        $currentPage = min($currentPage, $lastPage);

        // Récupérer les données
        $this->limit($perPage, ($currentPage - 1) * $perPage);
        $data = $this->execute($pdo, 'ALLOBJECT');

        $from = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
        $to = min($currentPage * $perPage, $total);

        return [
            'data'         => $data,
            'current_page' => $currentPage,
            'per_page'     => $perPage,
            'total'        => $total,
            'last_page'    => $lastPage,
            'from'         => $from,
            'to'           => $to,
        ];
    }

    /**
     * Extraire une seule colonne en tableau plat.
     * 
     * @param PDO $pdo Instance PDO
     * @param string $column Colonne à extraire
     * 
     * @return list<scalar>
     * 
     * @example $noms = $qb->select('nom')->from('articles')
     *     ->where(['statut' => 'Y'])
     *     ->pluck($pdo, 'nom');
     * // Retourne ['Dupont', 'Martin', ...]
     */
    public function pluck(PDO $pdo, string $column = ''): array
    {
        if ($column !== '') {
            $this->select($column);
        }
        $results = $this->execute($pdo, 'ALL');
        $values = [];
        foreach ($results as $row) {
            $values[] = reset($row);
        }
        return $values;
    }

    /**
     * Extraire une colonne indexée par une autre colonne.
     * 
     * @param PDO $pdo Instance PDO
     * @param non-empty-string $keyColumn Colonne clé
     * @param non-empty-string $valueColumn Colonne valeur
     * 
     * @return array<scalar, scalar>
     * 
     * @example $map = $qb->select('id', 'nom')->from('departements')
     *     ->pluckMap($pdo, 'id', 'nom');
     * // Retourne [1 => 'RH', 2 => 'IT', ...]
     */
    public function pluckMap(PDO $pdo, string $keyColumn, string $valueColumn): array
    {
        $this->select("{$keyColumn}, {$valueColumn}");
        $results = $this->execute($pdo, 'ALL');
        $map = [];
        foreach ($results as $row) {
            $values = array_values($row);
            $map[$values[0]] = $values[1] ?? null;
        }
        return $map;
    }

    /**
     * Traiter les résultats par paquets (chunk) — mémoire optimisée.
     * 
     * @param PDO $pdo Instance PDO
     * @param int $chunkSize Taille du paquet
     * @param \Closure $callback Callback (return false pour arrêter)
     * 
     * @return void
     * 
     * @example $qb->select()->from('articles')->chunk($pdo, 100, function($articles) {
     *     foreach ($articles as $e) { ... }
     * });
     */
    public function chunk(PDO $pdo, int $chunkSize, \Closure $callback): void
    {
        $chunkSize = max(1, $chunkSize);
        $page = 1;
        while (true) {
            $clone = $this->clone()->forPage($page, $chunkSize);
            $results = $clone->execute($pdo, 'ALLOBJECT');

            if (empty($results)) {
                break;
            }

            $result = $callback($results);
            if ($result === false) {
                break;
            }

            $page++;
        }
    }

    // ============================================================
    // PREMIER AVEC EXCEPTION
    // ============================================================

    /**
     * Premier résultat ou exception si introuvable.
     * 
     * @param PDO $pdo Instance PDO
     * @param string $message Message d'erreur (optionnel)
     * 
     * @return object Premier résultat
     * 
     * @throws \RuntimeException Si aucun résultat trouvé
     * 
     * @example $article = $qb->select()->from('articles')->where(['id' => $id])->firstOrFail($pdo);
     */
    public function firstOrFail(PDO $pdo, string $message = ''): object
    {
        $result = $this->first($pdo);
        if ($result === false) {
            throw new \RuntimeException($message ?: 'Résultat introuvable.');
        }
        return $result;
    }

    /**
     * Une seule valeur ou null si introuvable.
     * 
     * @param PDO $pdo Instance PDO
     * @param string $column Colonne
     * 
     * @return scalar|null
     * 
     * @example $nom = $qb->select('nom')->from('articles')->where(['id' => $id])->valueOrNull($pdo, 'nom');
     */
    public function valueOrNull(PDO $pdo, string $column = ''): mixed
    {
        if ($column !== '') {
            $this->select($column);
        }
        $result = $this->execute($pdo, 'ONE');
        return $result !== false ? $result : null;
    }

    /**
     * Extraire une colonne de la première ligne (convenance).
     * 
     * @param PDO $pdo Instance PDO
     * @param string $column Colonne
     * 
     * @return scalar|false
     * 
     * @example $id = $qb->select('id')->from('articles')->where(['nom' => 'Dupont'])->scalar($pdo, 'id');
     */
    public function scalar(PDO $pdo, string $column = ''): mixed
    {
        return $this->value($pdo, $column);
    }

    // ============================================================
    // RÉINITIALISATION
    // ============================================================

    /**
     * Réinitialise complètement le builder (nouvelle requête).
     * 
     * @return self Instance fraîche
     */
    public function fresh(): self
    {
        $this->reset();
        return $this;
    }

    // ============================================================
    // MÉTHODES PRIVÉES DE CONSTRUCTION DES CONDITIONS
    // ============================================================

    /**
     * Ajoute une condition de base (WHERE, AND, OR).
     * 
     * @param 'WHERE'|'AND'|'OR' $logical Opérateur logique
     * @param array<string, scalar|null> $conditions Conditions
     * @param string $operator Opérateur de comparaison
     */
    protected function addCondition(string $logical, array $conditions, string $operator): void
    {
        // Plusieurs clés dans un même appel where()/and()/or() : seule la
        // PREMIÈRE condition porte le connecteur d'appel (WHERE/AND/OR),
        // les suivantes sont chaînées avec l'opérateur de la famille
        // (AND pour where()/and(), OR pour or()) — sinon la requête
        // produirait « WHERE a = ? WHERE b = ? ».
        $connecteurSuivant = strtoupper($logical) === 'OR' ? 'OR' : 'AND';
        $courant = $logical;
        foreach ($conditions as $field => $value) {
            $this->sqlParts['where'][] = [
                'type' => 'basic',
                'logical' => $courant,
                'field' => $field,
                'operator' => $operator,
                'value' => $value
            ];

            $this->bindValues[] = $value;
            $courant = $connecteurSuivant;
        }
    }

    /**
     * Ajoute une condition IN/NOT IN.
     * 
     * @param 'WHERE'|'AND'|'OR' $logical Opérateur logique
     * @param string $field Nom du champ
     * @param list<scalar> $values Valeurs
     * @param 'IN'|'NOT IN' $sqlOp Opérateur SQL
     */
    protected function addInCondition(string $logical, string $field, array $values, string $sqlOp): void
    {
        if (empty($values)) {
            throw new InvalidArgumentException("La condition {$sqlOp} nécessite au moins une valeur");
        }

        $placeholders = implode(',', array_fill(0, count($values), '?'));
        
        $this->sqlParts['where'][] = [
            'type' => 'in',
            'logical' => $logical,
            'field' => $field,
            'operator' => $sqlOp,
            'placeholders' => $placeholders
        ];
        
        $this->bindValues = array_merge($this->bindValues, $values);
    }

    /**
     * Ajoute une condition IS NULL/IS NOT NULL.
     * 
     * @param 'WHERE'|'AND'|'OR' $logical Opérateur logique
     * @param string $field Nom du champ
     * @param 'IS NULL'|'IS NOT NULL' $sqlOp Opérateur SQL
     */
    protected function addNullCondition(string $logical, string $field, string $sqlOp): void
    {
        $this->sqlParts['where'][] = [
            'type' => 'null',
            'logical' => $logical,
            'field' => $field,
            'operator' => $sqlOp
        ];
    }

    /**
     * Ajoute une condition BETWEEN/NOT BETWEEN.
     * 
     * @param 'WHERE'|'AND'|'OR' $logical Opérateur logique
     * @param string $field Nom du champ
     * @param array{0: scalar, 1: scalar} $range Plage
     * @param bool $not Inverser (NOT BETWEEN)
     */
    protected function addBetweenCondition(string $logical, string $field, array $range, bool $not): void
    {
        if (count($range) !== 2) {
            throw new InvalidArgumentException("BETWEEN nécessite exactement 2 valeurs");
        }

        $this->sqlParts['where'][] = [
            'type' => 'between',
            'logical' => $logical,
            'field' => $field,
            'not' => $not
        ];
        
        $this->bindValues[] = $range[0];
        $this->bindValues[] = $range[1];
    }

    // ============================================================
    // GROUP BY, HAVING, ORDER BY, LIMIT
    // ============================================================

    /**
     * Ajoute une clause GROUP BY.
     * 
     * @param non-empty-string|non-empty-list<non-empty-string> $columns Colonne(s)
     * 
     * @return self Instance fluide
     * 
     * @example $qb->groupBy('categorie');
     * @example $qb->groupBy(['categorie', 'sous_categorie']);
     */
    public function groupBy(string|array $columns): self
    {
        $cols = is_array($columns) ? implode(', ', $columns) : $columns;
        $this->sqlParts['group_by'] = "GROUP BY {$cols}";
        
        return $this;
    }

    /**
     * Ajoute une clause HAVING.
     * 
     * @param non-empty-array<string, scalar|null> $conditions Conditions
     * @param '='|'!='|'<'|'>'|'<='|'>='|'LIKE' $operator Opérateur
     * 
     * @return self Instance fluide
     * 
     * @example $qb->having(['nb_commandes' => 5], '>=');
     */
    public function having(array $conditions, string $operator = '='): self
    {
        foreach ($conditions as $field => $value) {
            $this->sqlParts['having'][] = [
                'field' => $field,
                'operator' => $operator,
                'value' => $value
            ];
            $this->bindValues[] = $value;
        }
        
        return $this;
    }

    /**
     * Ajoute une clause ORDER BY.
     * 
     * @param non-empty-array<non-empty-string, 'ASC'|'DESC'> $order Colonne => direction
     * 
     * @return self Instance fluide
     * 
     * @example $qb->orderBy(['nom' => 'ASC', 'date' => 'DESC']);
     */
    public function orderBy(array $order): self
    {
        $this->randOrder = false;
        $this->sqlParts['order_by'] = (new OrderBuilder())->construire($order);
        return $this;
    }

    /**
     * Tri aléatoire (RAND).
     * 
     * @return self Instance fluide
     */
    public function orderByRand(): self
    {
        $this->sqlParts['order_by'] = null;
        $this->randOrder = true;
        return $this;
    }

    /**
     * Ajoute une clause LIMIT.
     * 
     * @param int<1, max> $limit Nombre de résultats
     * @param int<0, max> $offset Décalage (0 par défaut)
     * 
     * @return self Instance fluide
     * 
     * @example $qb->limit(10);        // LIMIT 10
     * @example $qb->limit(10, 20);    // LIMIT 20, 10
     */
    public function limit(int $limit, int $offset = 0): self
    {
        $this->sqlParts['limit'] = ['limit' => $limit, 'offset' => $offset];
        return $this;
    }

    /**
     * Pagination simplifiée.
     * 
     * @param int<1, max> $page Numéro de page (commence à 1)
     * @param int<1, max> $perPage Éléments par page
     * 
     * @return self Instance fluide
     * 
     * @example $qb->forPage(2, 15); // Page 2, 15 éléments (LIMIT 15, 15)
     */
    public function forPage(int $page, int $perPage): self
    {
        $offset = ($page - 1) * $perPage;
        return $this->limit($perPage, $offset);
    }

    // ============================================================
    // EXÉCUTION
    // ============================================================

    /**
     * Exécute la requête construite.
     * 
     * @param PDO $pdo Instance PDO
     * @param string $typeRetour Type de retour
     * @param bool $crypter Chiffrer les paramètres
     * 
     * @return mixed Résultat selon le type demandé
     */
    public function execute(PDO $pdo, string $typeRetour = 'REQUETE', bool $crypter = false): mixed
    {
        $GLOBALS['nb_requetes_sql'] = ($GLOBALS['nb_requetes_sql'] ?? 0) + 1;
        $debut = microtime(true);

        try {
            $typeRetour = strtoupper($typeRetour);
            $grammar = SqlGrammarFactory::pourPdo($pdo);
            $sql = $this->buildQuery($grammar);

            if (in_array($typeRetour, ['SQL', 'SQL_SIMPLE'], true)) {
                return $sql;
            }

            if ($typeRetour === 'SQL_PREPAREE') {
                return PreparedStatementCache::obtenir($pdo, $sql);
            }

            $stmt = PreparedStatementCache::obtenir($pdo, $sql);
            $stmt->closeCursor();

            $params = $crypter 
                ? array_map($this->crypter(...), $this->bindValues)
                : $this->bindValues;

            $success = $stmt->execute($params);

            // Logger la requête du query builder
            $this->logSql($sql, $this->bindValues, $debut, $stmt);

            if ($typeRetour === 'DEBUG') {
                return [
                    'SQL' => $sql,
                    'PARAMETRES' => $this->bindValues,
                    'CRYPTAGE' => $crypter
                ];
            }

            if ($typeRetour === 'BOOL') {
                return $success;
            }

            return $this->fetchResult($stmt, $typeRetour);

        } catch (Throwable $e) {
            $this->logError($e);
            throw $e; // On propage l'exception pour un meilleur contrôle
        } finally {
            $this->reset();
        }
    }

    /**
     * Alias de execute() pour compatibilité.
     */
    public function lancer(PDO $pdo, string $typeRetour = 'REQUETE', bool $crypter = false): mixed
    {
        return $this->execute($pdo, $typeRetour, $crypter);
    }

    /**
     * SQL libre pour cas complexes.
     * 
     * @param PDO $pdo Instance PDO
     * @param non-empty-string $sql Requête SQL
     * @param list<scalar|null>|null $params Paramètres
     * @param bool $boolRetour Retourner booléen uniquement
     * 
     * @return ($boolRetour is true ? bool : PDOStatement|false)
     */
    public function sqlLibre(PDO $pdo, string $sql, ?array $params = null, bool $boolRetour = false): PDOStatement|bool
    {
        if (!defined('NB_REQUETES_SQL')) {
            define('NB_REQUETES_SQL', 0);
        }
        // Incrémenter le compteur global de requêtes
        $GLOBALS['nb_requetes_sql'] = ($GLOBALS['nb_requetes_sql'] ?? 0) + 1;

        $debut = microtime(true);
        try {
            if ($params !== null) {
                $stmt = $pdo->prepare($sql);
                $result = $stmt->execute($params);
                $this->logSql($sql, $params, $debut, $stmt);
                return $boolRetour ? $result : $stmt;
            }

            $result = $pdo->query($sql);
            $this->logSql($sql, [], $debut, $result);
            return $result;

        } catch (Throwable $e) {
            $this->logError($e);
            throw $e;
        }
    }

    /**
     * Journalise une requête SQL dans le canal 'sql'.
     *
     * @param array<int|string, mixed> $params
     */
    private function logSql(string $sql, array $params, float $debut, mixed $stmt): void
    {
        try {
            // Journalisation réservée au mode debug : en production, les
            // paramètres peuvent contenir des noms, montants ou identifiants.
            if (!function_exists('env') || !filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN)) {
                return;
            }

            $duree = round((microtime(true) - $debut) * 1000, 2);
            $lignes = 0;
            if ($stmt instanceof \PDOStatement) {
                $lignes = $stmt->rowCount();
            }
            $log = \App\Perso\LogsPerso::getInstance('sql');
            $log->debug(trim($sql), [
                'params' => $params,
                'duree_ms' => $duree,
                'lignes' => $lignes,
            ]);
        } catch (\Throwable $e) {
            // Ne pas casser le flux si le logging échoue
        }
    }

    /**
     * Fragment SQL libre ajouté en fin de requête (cas complexes).
     *
     * @param non-empty-string $sql Fragment SQL brut
     *
     * @return self Instance fluide
     *
     * @example $qb->select('1 + 1 AS total')->libreSql(''); // SQL libre pur
     */
    public function libreSql(string $sql): self
    {
        $this->sqlParts['libre_sql'] = $sql;
        return $this;
    }

    /**
     * Exécute directement une requête SQL simple (sans passer par le builder).
     *
     * @param PDO                     $pdo        Instance PDO
     * @param non-empty-string        $query      Requête SQL
     * @param list<scalar|null>|null  $params     Paramètres liés (null = query directe)
     * @param bool                    $boolRetour Retourner le booléen d'exécution
     *
     * @return PDOStatement|bool|false Résultat (statement, booléen ou false en cas d'échec)
     */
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

    // ============================================================
    // MÉTHODES DE RÉCUPÉRATION RACCOURCIES
    // ============================================================

    /**
     * Récupère le premier résultat (objet).
     * 
     * @param PDO $pdo Instance PDO
     * @return object|false
     */
    public function first(PDO $pdo): object|false
    {
        return $this->limit(1)->execute($pdo, 'OBJECT');
    }

    /**
     * Récupère le premier résultat (tableau).
     * 
     * @param PDO $pdo Instance PDO
     * @return array<string, mixed>|false
     */
    public function firstArray(PDO $pdo): array|false
    {
        return $this->limit(1)->execute($pdo, 'ROW');
    }

    /**
     * Récupère une valeur unique.
     * 
     * @param PDO $pdo Instance PDO
     * @param string $column Colonne (optionnel)
     * @return scalar|false
     */
    public function value(PDO $pdo, string $column = ''): mixed
    {
        if ($column !== '') {
            $this->select($column);
        }
        return $this->limit(1)->execute($pdo, 'ONE');
    }

    /**
     * Récupère tous les résultats (objets).
     * 
     * @param PDO $pdo Instance PDO
     * @return list<object>
     */
    public function get(PDO $pdo): array
    {
        return $this->execute($pdo, 'ALLOBJECT') ?: [];
    }

    /**
     * Récupère tous les résultats (tableaux).
     * 
     * @param PDO $pdo Instance PDO
     * @return list<array<string, mixed>>
     */
    public function getArray(PDO $pdo): array
    {
        return $this->execute($pdo, 'ALL') ?: [];
    }

    /**
     * Compte les résultats.
     * 
     * @param PDO $pdo Instance PDO
     * @param string $column Colonne à compter
     * @return int
     */
    public function count(PDO $pdo, string $column = '*'): int
    {
        $this->select("COUNT({$column}) as count");
        $result = $this->execute($pdo, 'ROW');
        
        return (int) ($result['count'] ?? 0);
    }

    /**
     * Compte les lignes sans ORDER BY, LIMIT ni tri aléatoire.
     *
     * Utilisé par paginate() : la requête de comptage reste légère et
     * n'altère pas le builder d'origine.
     */
    public function countOptimise(PDO $pdo, string $column = '*'): int
    {
        $countQb = $this->clone();
        $countQb->sqlParts['order_by'] = null;
        $countQb->sqlParts['limit'] = null;
        $countQb->randOrder = false;
        $countQb->select("COUNT({$column}) AS count");
        $resultat = $countQb->execute($pdo, 'ROW');
        if (!is_array($resultat)) {
            return 0;
        }
        return (int) ($resultat['count'] ?? 0);
    }

    /**
     * Vérifie si des résultats existent.
     * 
     * @param PDO $pdo Instance PDO
     * @return bool
     */
    public function exists(PDO $pdo): bool
    {
        return $this->select('1')->limit(1)->execute($pdo, 'ONE') !== false;
    }

    /**
     * Vérifie si aucun résultat n'existe.
     * 
     * @param PDO $pdo Instance PDO
     * @return bool
     */
    public function doesntExist(PDO $pdo): bool
    {
        return !$this->exists($pdo);
    }

    // ============================================================
    // UTILITAIRES
    // ============================================================

    /**
     * Retourne le SQL généré.
     * 
     * @return string
     */
    public function toSql(?string $driver = null): string
    {
        $grammar = $driver !== null ? SqlGrammarFactory::pourDriver($driver) : new MysqlGrammar();
        return $this->buildQuery($grammar);
    }

    /**
     * Retourne les valeurs liées.
     * 
     * @return list<mixed>
     */
    public function getBindings(): array
    {
        return $this->bindValues;
    }

    /**
     * Clone le builder.
     * 
     * @return self
     */
    public function clone(): self
    {
        $clone = new self();
        $clone->sqlParts = $this->sqlParts;
        $clone->bindValues = $this->bindValues;
        $clone->table = $this->table;
        $clone->logger = $this->logger;
        $clone->whereUsed = $this->whereUsed;
        $clone->randOrder = $this->randOrder;
        
        return $clone;
    }

    /**
     * Définit le logger.
     * 
     * Accepte tout objet disposant d'une méthode log() : le contrat interne
     * App\Perso\LoggerInterface et un éventuel logger PSR-3 conviennent.
     *
     * @param object $logger
     * @return self
     */
    public function setLogger(object $logger): self
    {
        if (!is_callable([$logger, 'log'])) {
            throw new InvalidArgumentException('Le logger doit exposer une méthode log().');
        }
        $this->logger = $logger;
        return $this;
    }

    // ============================================================
    // CHIFFREMENT
    // ============================================================

    /**
     * Retourne la clé de chiffrement des colonnes sensibles.
     *
     * La clé provient de la variable d'environnement DB_CRYPT_KEY. En
     * production, son absence lève une exception : mieux vaut refuser de
     * démarrer que de chiffrer avec une clé publique connue. En développement
     * uniquement, l'ancienne clé est conservée pour ne pas casser les bases
     * existantes, avec un avertissement dans le log.
     *
     * @return string Clé binaire de 32 octets (SHA-256).
     */
    protected function cleCryptage(): string
    {
        return \App\Extras\Security\CryptageAes::instance()->cle();
    }

    /**
     * Chiffre une chaîne.
     * 
     * @param Stringable|string $chaine
     * @return string
     */
    public function crypter(Stringable|string $chaine): string
    {
        if (!(defined('CRYPTAGE_BDD') && CRYPTAGE_BDD)) {
            return (string) $chaine;
        }

        return \App\Extras\Security\CryptageAes::instance()->crypter($chaine);
    }

    /**
     * Déchiffre une chaîne.
     * 
     * @param string $chaine
     * @return string
     */
    public function decrypter(string $chaine): string
    {
        if (!(defined('CRYPTAGE_BDD') && CRYPTAGE_BDD)) {
            return $chaine;
        }

        return \App\Extras\Security\CryptageAes::instance()->decrypter($chaine);
    }

    // ============================================================
    // MÉTHODES PROTÉGÉES
    // ============================================================

    /**
     * Construit la requête SQL finale.
     * 
     * @return string
     */
    protected function buildQuery(?SqlGrammar $grammar = null): string
    {
        $grammar ??= new MysqlGrammar();
        $query = [];

        $order = ['delete', 'select', 'insert', 'update', 'from', 'join', 'where', 'group_by', 'having', 'order_by', 'limit', 'libre_sql'];
        
        foreach ($order as $part) {
            $value = $this->sqlParts[$part] ?? null;
            
            if ($part === 'join' && is_array($value) && !empty($value)) {
                $query[] = implode(' ', $value);
            } elseif ($part === 'where' && is_array($value) && !empty($value)) {
                $query[] = $this->buildWhereClause();
            } elseif ($part === 'having' && is_array($value) && !empty($value)) {
                $query[] = $this->buildHavingClause();
            } elseif ($part === 'order_by' && $this->randOrder) {
                $query[] = 'ORDER BY ' . $grammar->random();
            } elseif ($part === 'limit' && is_array($value)) {
                $query[] = $grammar->limit((int) $value['limit'], (int) ($value['offset'] ?? 0));
            } elseif (!empty($value)) {
                $query[] = is_array($value) ? '' : (string) $value;
            }
        }

        return preg_replace('/\s+/', ' ', trim(implode(' ', $query))) ?? trim(implode(' ', $query));
    }

    /**
     * Construit la clause WHERE avec AND/OR.
     * 
     * @return string
     */
    protected function buildWhereClause(): string
    {
        return (new WhereBuilder())->construire($this->sqlParts['where']);
    }

    /**
     * Construit la clause HAVING.
     * 
     * @return string
     */
    protected function buildHavingClause(): string
    {
        $parts = [];
        
        foreach ($this->sqlParts['having'] as $condition) {
            if (($condition['type'] ?? '') === 'raw') {
                $parts[] = $condition['sql'];
            } else {
                $parts[] = sprintf(
                    "%s %s ?",
                    $condition['field'],
                    $condition['operator']
                );
            }
        }

        return 'HAVING ' . implode(' AND ', $parts);
    }

    /**
     * Récupère les résultats selon le type.
     * 
     * @param PDOStatement $stmt
     * @param string $type
     * @return mixed
     */
    protected function fetchResult(PDOStatement $stmt, string $type): mixed
    {
        return match (strtoupper($type)) {
            'OBJECT', 'FETCHOBJECT' => $stmt->fetch(PDO::FETCH_OBJ),
            'ALLOBJECT', 'FETCHALLOBJECT' => $stmt->fetchAll(PDO::FETCH_OBJ),
            'ONE', 'FETCHONE' => $stmt->fetchColumn(),
            'ROW', 'FETCHROW' => $stmt->fetch(PDO::FETCH_ASSOC),
            'ALL', 'FETCHALL' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'ASSOC', 'FETCHASSOC' => $this->fetchAssoc($stmt),
            'REQUETE' => $stmt,
            default => $stmt,
        };
    }

    /**
     * Récupère en tableau associatif indexé.
     * 
     * @param PDOStatement $stmt
     * @return array<string, mixed>
     */
    protected function fetchAssoc(PDOStatement $stmt): array
    {
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $assoc = [];
        
        foreach ($results as $row) {
            $key = array_key_first($row);
            $assoc[$row[$key]] = $row;
        }
        
        return $assoc;
    }

    /**
     * Réinitialise l'état.
     */
    protected function reset(): void
    {
        $this->sqlParts = [
            'delete' => null,
            'select' => null,
            'insert' => null,
            'update' => null,
            'from' => null,
            'join' => [],
            'where' => [],
            'group_by' => null,
            'having' => [],
            'order_by' => null,
            'limit' => null,
            'libre_sql' => null,
        ];
        
        $this->bindValues = [];
        $this->whereUsed = false;
        $this->randOrder = false;
        $this->grammar = null;
    }

    /**
     * Nettoie un identifiant SQL.
     * 
     * @param string $identifier
     * @return string
     */
    protected function sanitizeIdentifier(string $identifier): string
    {
        return Identifier::valider($identifier);
    }

    /**
     * Log debug.
     * 
     * @param string $message
     * @param array<string, mixed> $context
     */
    protected function logDebug(string $message, array $context = []): void
    {
        $logger = $this->logger();
        if ($logger instanceof LoggerInterface) {
            $logger->debug($message, $context);
        }
    }

    /**
     * Log erreur.
     * 
     * @param Throwable $e
     */
    protected function logError(Throwable $e): void
    {
        $logger = $this->logger();
        if ($logger instanceof LoggerInterface) {
            $logger->error($e->getMessage(), [
                'exception' => $e::class,
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
        }
    }
}