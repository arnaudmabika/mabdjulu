<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Perso\Language;
use App\Perso\ErreursPerso;
use App\Perso\LogsPerso;
use App\Perso\SQLPerso;
use App\Extras\Auth\AuthService;
use App\AppLanguage;

/**
 * Gestion de la connexion / déconnexion avec suivi des tentatives.
 */
final class Login extends BaseControllers
{
    // protected Logger $logger;

    /** Nombre d'échecs consécutifs avant blocage temporaire de l'IP. */
    private const BLOQUAGE_SEUIL = 6;

    /** Durée du blocage temporaire, en secondes. */
    private const BLOQUAGE_DUREE = 900;

    /** Clé de session du registre {jour: {ip|identifiant: {nb, jusqu}}}. */
    private const FAILED_KEY = 'failed_attempts';

    public function __construct()
    {
        parent::__construct();

        // Initialisation du logger MabDJULU (LogsPerso, type Monolog)
        $this->logger = new LogsPerso('mabdjululogs', WRITABLE_PATH . 'logs/', LogsPerso::WARNING, 'login_errors');
    }

    /**
     * Page de connexion.
     */
    public function index(): void
    {
      // Choix de langue depuis la page de connexion (/login/langue/fr|en).
      // AuthMiddleware appelle index() pour toute route publique non connectée.
      if ($this->methode() === 'langue') {
        $langue = strtolower(trim((string) ($this->param(1) ?? 'fr')));
        if (!in_array($langue, AppLanguage::LANGUES, true)) {
          $langue = 'fr';
        }
        setSess('lang', $langue);
        redirect()->to($this->login());
      }
      if (post()->has('seConnecter')) {
        $valid = valid();
        $token = $valid->hidden('le__csrf');

        if ($this->estBloque('')) {
          // Blocage temporaire : on ne vérifie même plus le mot de passe.
          $reste = (int) ceil(self::BLOQUAGE_DUREE / 60);
          setFlash(
            'error_login',
            ErreursPerso::danger((new Language())->laLang('connexion_trop_de_tentatives', null, $reste))
          );
        } elseif (!session()->validateCsrfToken($token)) {
          // Token CSRF
          setFlash(
            'error_login',
            ErreursPerso::danger((new Language())->laLang('connexion_resaisir'))
          );
        }else {
          $emailUser    = $valid->email('emailUser');
          $passwordUser = $valid->password('passwordUser', 'min_length:6');
          $resultat     = $valid->isValide([$emailUser, $passwordUser, $token]);

          if (is_array($resultat)) {
            setFlash(
              'error_login',
              ErreursPerso::danger($resultat['erreur'], $resultat['id_erreur'])
            );
            $this->recordFailedAttempt($resultat['erreur'], $resultat['id_erreur']);
          } else {
            // preuve([$this->classe(), $this->methode(), $_SERVER['HTTP_HOST'], $_SESSION, $_POST]);
            // Tentative de connexion
            $auth = new AuthService();
            [$message, $id_champ, $object_user] = $auth->authentifier(
              (string) $emailUser, (string) $passwordUser
            );
            /** @var object{id?: mixed, username?: mixed, email?: mixed, function?: mixed, picture?: mixed}|null $object_user */

            // preuve($object_user, true);
            if (!is_object($object_user)) {
              setFlash(
                'error_login',
                ErreursPerso::danger($message, $id_champ)
              );
              $this->recordFailedAttempt($message, $id_champ);
            }else {
              // Connexion réussie
              // Anti-compromission de session (session fixation) :
              // nouveau cookie de session + purge des anciennes données.
              session_regenerate_id(true);
              $this->clearFailedAttempts();
              $this->logSuccessfulLogin($object_user);

              // Enregistrement des données utilisateur en session.
              // Les champs génériques viennent du fournisseur ; les préférences
              // optionnelles sont déclarées dans AppConfigurations.
              $preferences = $auth->preferencesSession($object_user);
              arraySess([
                'id_user'       => $object_user->id ?? null,
                'name_user'     => $object_user->username ?? null,
                'email_user'    => $object_user->email ?? null,
                'function_user' => $object_user->function ?? null,
                'role_user'     => \App\Perso\RolesPerso::normaliser($object_user->function ?? null),
              ] + $preferences);
              setSess('CONNEXION', 'oui');

              // Tous les comptes arrivent sur le tableau de bord. Une
              // application peut rediriger ailleurs en surchargeant
              // dashboard() dans son contrôleur.
              redirect()->to($this->dashboard());
            }
          }          
        }
      }

      $titreConnexion = (new Language())->laLang('connexion');
      $data = [
        'app'          => $this,
        'post'         => post(),
        'titre'        => \App\AppConfigurations::NOM_APPLICATION . ' | ' . $titreConnexion,
        'titre_ariane' => \App\AppConfigurations::NOM_APPLICATION . ' / ' . $titreConnexion,
      ];
      
      views('login/mbolo', $data);
    }

    /**
     * Déconnexion : vide la session et redirige vers la page de connexion.
     */
    public function logout(): void
    {
      session()->clear();
      redirect()->to($this->login());
      \terminerRequete();
    }

    /**
     * Enregistre une tentative de connexion échouée.
     *
     * Le compteur est tenu par adresse IP (et non par session) : effacer ses
     * cookies ne remet donc pas le compteur à zéro. Au-delà de
     * BLOQUAGE_SEUIL échecs consécutifs, la connexion est refusée avant même
     * de vérifier le mot de passe, jusqu'à expiration de la fenêtre.
     *
     * @param string $message_erreur
     * @param string $id_erreur
     */
    private function recordFailedAttempt(string $message_erreur, string $id_erreur): void
    {
        $cle = $this->cleTentatives();
        $failed = $this->lireTentatives();

        $count = ($failed[$cle]['nb'] ?? 0) + 1;
        $failed[$cle] = ['nb' => $count, 'jusqu' => (int) ($failed[$cle]['jusqu'] ?? 0)];

        if ($count >= self::BLOQUAGE_SEUIL) {
            $failed[$cle]['jusqu'] = time() + self::BLOQUAGE_DUREE;
        }

        $this->ecrireTentatives($failed);

        if ($count >= self::BLOQUAGE_SEUIL) {
            $this->logger->warning(
                "{$count} tentatives de connexion échouées : liste noire temporaire ({$cle})",
                ['ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown']
            );
        } elseif (in_array($count, [3, 6, 9, 12, 15, 18, 21], true)) {
            $this->logger->warning(
                "{$count} tentatives de connexion échouées : {$message_erreur}",
                ['ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown']
            );
        }

        if ($count >= self::BLOQUAGE_SEUIL) {
            $message = (new Language())->laLang(
                'connexion_trop_de_tentatives',
                null,
                (int) ceil(self::BLOQUAGE_DUREE / 60)
            );
        } else {
            $restantes = self::BLOQUAGE_SEUIL - $count;
            $message = (new Language())->laLang('connexion_echecs_avant_blocage', null, $count, $restantes);
        }

        if (hasFlash('error_login')) {
            setFlash('error_login', getFlash('error_login') . ErreursPerso::danger($message));
        }
    }

    /**
     * Le couple IP + identifiant est-il temporairement bloqué ?
     */
    private function estBloque(string $id_erreur): bool
    {
        $cle = $this->cleTentatives();
        $failed = $this->lireTentatives();
        $entree = $failed[$cle] ?? null;

        if (!is_array($entree) || ($entree['jusqu'] ?? 0) <= time()) {
            return false;
        }

        $this->logger->warning(
            'Connexion refusée : liste noire temporaire',
            ['ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown', 'id' => $id_erreur]
        );

        return true;
    }

    /**
     * Clé du compteur : « ip|identifiant normalisé ».
     */
    private function cleTentatives(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $identifiant = mb_strtolower(trim((string) (($_POST['emailUser'] ?? ''))));

        return $ip . '|' . ('' === $identifiant ? '*' : $identifiant);
    }

    /**
     * Lit le registre de tentatives du jour, en purgeant les entrées périmées.
     *
     * @return array<string, array{nb: int, jusqu: int}>
     */
    private function lireTentatives(): array
    {
        $toutes = \session()->get(self::FAILED_KEY, []);
        if (!is_array($toutes)) {
            return [];
        }

        $jour = date('Y-m-d');
        $entrees = is_array($toutes[$jour] ?? null) ? $toutes[$jour] : [];

        $resultat = [];
        foreach ($entrees as $cle => $e) {
            if (!is_array($e)) {
                continue;
            }
            $nb = (int) ($e['nb'] ?? 0);
            $jusqu = (int) ($e['jusqu'] ?? 0);
            if ($jusqu > time() || $nb < self::BLOQUAGE_SEUIL) {
                $resultat[(string) $cle] = ['nb' => $nb, 'jusqu' => $jusqu];
            }
        }

        return $resultat;
    }

    /**
     * Écrit le registre de tentatives (jour courant uniquement).
     *
     * @param array<string, array{nb: int, jusqu: int}> $entrees
     */
    private function ecrireTentatives(array $entrees): void
    {
        \session()->set(self::FAILED_KEY, [date('Y-m-d') => $entrees]);
    }

    /**
     * Réinitialise le compteur d'échecs après une connexion réussie.
     */
    private function clearFailedAttempts(): void
    {
        $cle = $this->cleTentatives();
        $failed = $this->lireTentatives();
        unset($failed[$cle]);
        $this->ecrireTentatives($failed);
    }

    /**
     * Journalise une connexion réussie dans la table "connexions" et dans le log.
     *
     * @param object $user Objet utilisateur retourné par UsersModels
     */
    private function logSuccessfulLogin(object $user): void
    {
        $donnees = get_object_vars($user);
        $email = isset($donnees['email']) ? (string) $donnees['email'] : '';

        // La table « connexions » est créée par la migration CreateConnexionsTable.
        $pdo = SQLPerso::sqlite3(); // Connexion à la base principale

        if ($pdo instanceof \PDO) {
            (new \App\Perso\MyQueryPerso3())
                ->insert('connexions', [
                    'user_id' => $donnees['id'] ?? null,
                    'email' => $email,
                    'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                ])
                ->execute($pdo, 'BOOL');
        }

        // Log additionnel (facultatif)
        $this->logger->info(
            "Connexion réussie pour l'utilisateur : {$email}",
            ['user_id' => $donnees['id'] ?? 'unknown']
        );
    }
}
