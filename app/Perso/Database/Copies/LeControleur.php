<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Perso\ErreursPerso;
use App\Perso\SQLPerso;

/**
 * Un des Controllers de l'Application
 */
class LeControleur extends BaseControllers
{

  public function __construct()
  {
      parent::__construct();
  }

  /**
   * Page par defaut.
   */
  public function index(): void
  {
    if (post()->has('posterUnFormulaireParExemple')) {
      $valid = valid();
      $token = $valid->hidden('le__csrf');

      // Token CRCF
      if (!session()->validateCsrfToken($token)) {
        setFlash(
          'error_post',
          ErreursPerso::danger('Veuillez saisir à nouveau vos données, svp!')
        );
      }else {
        $emailUser    = $valid->email('emailUser');
        $passwordUser = $valid->password('passwordUser', 'min_length:6');
        $resultat     = $valid->isValide([$emailUser, $passwordUser, $token]);

        if (is_array($resultat)) {
          setFlash(
            'error_post',
            ErreursPerso::danger($resultat['erreur'], $resultat['id_erreur'])
          );
        } else {
          // Tentative de connexion
          [$message, $id_champ, $object_user] = (new \App\Models\UsersModels())->find(
            $emailUser, $passwordUser
          );

          // preuve($object_user, true);
          if (!is_object($object_user)) {
            setFlash(
              'error_post',
              ErreursPerso::danger($message, $id_champ)
            );
          }else {
            // Réussite

            // redirect()->to('accueil/index');
          }
        }          
      }
    }
    //-------------------------------------------------
    $data = [
      'app'          => $this,
      'post'         => post(),
      'titre'        => 'MabDJULU | LeControleur',
      'titre_ariane' => 'MabDJULU / LeControleur',
    ];
    //-------------------------------------------------
    // viewsAll('LeControleur/index', $data);
  }
}