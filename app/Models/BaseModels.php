<?php 

namespace App\Models;
use \App\Perso\SQLPerso AS SQLPerso;

class BaseModels extends \App\Perso\SQLPerso 
{
  protected \PDO $pdo_gle;

  /** @var array<string, int> Compteur de requêtes par modèle (pour le debug panel) */
  public static array $queriesParModele = [];

  public function __construct()
  {
  	parent::__construct();
    $pdo = SQLPerso::sqlite3();
    if (!$pdo instanceof \PDO) {
      throw new \RuntimeException('Connexion SQLite indisponible.');
    }
    $this->pdo_gle = $pdo;
    // Tracker le modèle utilisé (compteur simple, pas d'instanciation)
    $nom = static::class;
    self::$queriesParModele[$nom] = (self::$queriesParModele[$nom] ?? 0) + 1;
  }

  /**
   * Invalide les caches tagués après une écriture en base.
   * Par défaut, le tag est le nom de la table du modèle.
   *
   * @param list<string> $tags Tags à invalider (défaut : [$this->table])
   */
  protected function invaliderCache(array $tags = []): void
  {
    if (function_exists('cache')) {
      cache()->invalidateTags($tags !== [] ? $tags : [$this->table]);
    }
  }
}
