<?php 

declare(strict_types=1);

namespace App\Models;

class LeModels extends BaseModels
{
  /** @var non-empty-string */
  protected string $table = 'userstable';

  public function __construct()
  {
  	parent::__construct();
  }
  //===========================
  /**
   * @return array{0: mixed, 1: mixed, 2: object|null}
   */
  public function find(string $emailUser, string $passwordUser): array
  {
    [$message, $id_champ, $object_user] = [
      'MAUVAIS IDENTIFIANTS', '#emailUser, #passwordUser', null
    ];

    $object_user = $this->select()
                        ->from($this->table)
                        ->where(['email' => $emailUser])
                        ->and(['validite' => 'Y'])
                        ->lancer($this->pdo_gle, 'object');

    // preuve([$object_user, $this->pdo_gle], true);
    if (is_object($object_user)) {
      if (password_verify($passwordUser, (string) ($object_user->password ?? ''))) {
        [$message, $id_champ, $object_user] = [true, true, $object_user];
      } else {
        [$message, $id_champ, $object_user] = [
          'MAUVAIS MOT DE PASSE', '#passwordUser', null
        ];
      }      
    } else {
      [$message, $id_champ, $object_user] = ['MAUVAIS IDENTIFIANT', '#emailUser', null];
    }
    return [$message, $id_champ, $object_user];
  }
  //===========================
  public function findById(int|string $idUser): mixed
  {
    return $this->select()
                ->from()
                ->where(['id' => $idUser])
                ->and(['validite' => 'Y'])
                ->lancer($this->pdo_gle, 'object');
  }
  //===========================
  public function getAll(int|false $limit = false): mixed
  {
    $limite = $limit === false ? 1000 : (int) $limit;
    if ($limite < 1 || $limite > 1000) {
      $limite = 1000;
    }
    return $this->select()
                ->from()
                ->where(['validite' => 'Y'])
                ->limit($limite, 0)
                ->lancer($this->pdo_gle, 'requete');
  }
  //===========================
  public function getAllforPage(int $page = 1, int $perPage = 5): mixed
  {
    $page = max(1, $page);
    $perPage = max(1, $perPage);
    $resultats = $this->select()
                      ->from('users')
                      ->where(['validite' => 'Y'])
                      ->orderBy(['username' => 'ASC'])
                      ->forPage($page, $perPage)
                      ->get($this->pdo_gle);

    return $resultats;
  }
  //===========================
  public function countAll(): mixed
  {
    $total = $this
        ->select()
        ->from('users')
        ->where(['validite' => 'Y'])
        ->count($this->pdo_gle);
    return $total;
  }
}
