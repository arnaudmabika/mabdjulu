<?php

declare(strict_types=1);

namespace App\Models;

use App\Extras\Auth\UserProviderInterface;

class UsersModels extends BaseModels implements UserProviderInterface
{
  /** @var non-empty-string */
  protected string $table = 'users';

  public function __construct()
  {
    parent::__construct();
  }

  /**
   * Recherche un utilisateur et vérifie son mot de passe.
   *
   * @return array{0: mixed, 1: mixed, 2: object|null}
   */
  public function trouver(string $identifiant, string $motDePasse): array
  {
    return $this->find($identifiant, $motDePasse);
  }

  /**
   * Champs génériques de l'utilisateur pour la session.
   *
   * @return array<string, mixed>
   */
  public function presenterSession(object $utilisateur): array
  {
    return [
      'id_user'       => $utilisateur->id ?? null,
      'name_user'     => $utilisateur->username ?? null,
      'email_user'    => $utilisateur->email ?? null,
      'function_user' => $utilisateur->function ?? null,
      'role_user'     => \App\Perso\RolesPerso::normaliser($utilisateur->function ?? null),
    ];
  }

  //===========================
  /**
   * @return array{0: mixed, 1: mixed, 2: object|null}
   */
  public function find(string $emailUser, string $passwordUser): array
  {
    $langue = new \App\Perso\Language();
    [$message, $id_champ, $object_user] = [
      $langue->laLang('connexion_mauvais_identifiants'), '#emailUser, #passwordUser', null
    ];

    $object_user = $this->select()
                        ->from($this->table)
                        ->where(['email' => $emailUser])
                        ->and(['validite' => 'Y'])
                        ->lancer($this->pdo_gle, 'object');

    if (is_object($object_user)) {
      if (password_verify($passwordUser, (string) ($object_user->password ?? ''))) {
        [$message, $id_champ, $object_user] = [true, true, $object_user];
      } else {
        [$message, $id_champ, $object_user] = [
          $langue->laLang('connexion_mauvais_mot_de_passe'), '#passwordUser', null
        ];
      }
    } else {
      [$message, $id_champ, $object_user] = [$langue->laLang('connexion_mauvais_identifiant_email'), '#emailUser', null];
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

    return $this->select()
                      ->from('users')
                      ->where(['validite' => 'Y'])
                      ->orderBy(['username' => 'ASC'])
                      ->forPage($page, $perPage)
                      ->get($this->pdo_gle);
  }
  //===========================
  public function countAll(): mixed
  {
    return $this
        ->select()
        ->from('users')
        ->where(['validite' => 'Y'])
        ->count($this->pdo_gle);
  }
}
