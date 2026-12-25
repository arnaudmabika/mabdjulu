<?php

/*
 *---------------------------------------------------------------
 * FONCTIONS GLOBALES DU FRAMEWORK
 *---------------------------------------------------------------
 */
//======================================================
if (!function_exists('service')) {
	/**
	 * Accès à un service de l'étage « services » (app/Extras/Services).
	 *
	 * @template T of object
	 * @param class-string<T> $classe
	 * @return T
	 */
	function service(string $classe): object
	{
		/** @var T $instance */
		$instance = \App\Extras\Services\Conteneur::obtenir($classe);
		return $instance;
	}
}
//======================================================
if (!function_exists('loadEnv')) {
	/**
	 * Charge les variables d'environnement depuis le fichier .env (sans bibliothèque externe).
	 *
	 * Parse le fichier .env ligne par ligne et alimente $_ENV et l'environnement
	 * système (putenv). Les variables déjà définies dans l'environnement réel ne
	 * sont pas écrasées (comportement "immutable").
	 *
	 * Formats supportés :
	 *   DB_HOST=127.0.0.1          clé = valeur simple
	 *   DB_PASS="mot de passe"     valeurs entre guillemets
	 *   DB_PASS='mot de passe'     valeurs entre apostrophes
	 *   export DB_NAME=ma_base     préfixe export ignoré
	 *   # commentaire              lignes ignorées (et ;)
	 *   APP_URL=${BASE_URL}/app    interpolation ${VARIABLE}
	 *
	 * @param string|null $path Chemin du fichier .env (null = racine du projet).
	 * @return array<string,string> Tableau des variables chargées.
	 */
	function loadEnv(?string $path = null): array
	{
		static $cache = [];

		$path = $path ?? dirname(__FILE__, 3) . '/.env';
		$real = realpath($path) ?: $path;

		// Le chargement n'est effectué qu'une seule fois par fichier (cache par chemin)
		if (array_key_exists($real, $cache)) {
			return $cache[$real];
		}

		$values = [];

		if (!is_file($path) || !is_readable($path)) {
			$cache[$real] = $values;
			return $values;
		}

		$lignes = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
		if ($lignes === false) {
			$cache[$real] = $values;
			return $values;
		}

		foreach ($lignes as $ligne) {
			$ligne = trim($ligne);

			// Ignorer les commentaires et lignes vides
			if ($ligne === '' || str_starts_with($ligne, '#') || str_starts_with($ligne, ';')) {
				continue;
			}

			// Ignorer le préfixe "export "
			if (str_starts_with($ligne, 'export ')) {
				$ligne = trim(substr($ligne, 7));
			}

			// Séparer clé = valeur sur le premier '='
			$position = strpos($ligne, '=');
			if ($position === false) {
				continue;
			}

			$cle = trim(substr($ligne, 0, $position));
			$valeur = trim(substr($ligne, $position + 1));

			if ($cle === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $cle)) {
				continue;
			}

			// Valeurs entre guillemets simples ou doubles (avec gestion des échappements)
			if (strlen($valeur) >= 2) {
				if ($valeur[0] === '"' && $valeur[-1] === '"') {
					$valeur = stripcslashes(substr($valeur, 1, -1));
				} elseif ($valeur[0] === "'" && $valeur[-1] === "'") {
					$valeur = substr($valeur, 1, -1);
				}
			}

			// Interpolation ${VARIABLE} avec les variables déjà chargées
			$valeur = preg_replace_callback(
				'/\$\{([A-Za-z_][A-Za-z0-9_]*)\}/',
				function (array $matches) use ($values): string {
					return (string) ($values[$matches[1]] ?? env($matches[1], ''));
				},
				$valeur
			) ?? $valeur;

			// Ne pas écraser une variable d'environnement réellement définie
			if (getenv($cle) !== false) {
				$values[$cle] = (string) getenv($cle);
				continue;
			}

			$values[$cle] = $valeur;
			$_ENV[$cle] = $valeur;
			putenv($cle . '=' . $valeur);
		}

		$cache[$real] = $values;
		return $values;
	}
}
//======================================================
if (!function_exists('env')) {
	/**
	 * Récupère la valeur d'une variable d'environnement (fichier .env ou environnement réel)
	 * ou retourne une valeur par défaut.
	 *
	 * @param string $key Clé de la variable d'environnement.
	 * @param mixed $default Valeur de retour si la clé n'existe pas.
	 * @return mixed
	 */
	function env(string $key, mixed $default = null): mixed
	{
		// Charge le fichier .env si ce n'est pas déjà fait
		loadEnv();

		// 1. Récupération depuis $_ENV ou getenv()
		$value = $_ENV[$key] ?? getenv($key);

		// 2. Si la variable n'existe pas, retourne la valeur par défaut
		if ($value === false) {
			return $default;
		}

		// 3. Conversion des chaînes booléennes textuelles en vrais types PHP
		return match (strtolower($value)) {
			'true', '(true)' => true,
			'false', '(false)' => false,
			'empty', '(empty)' => '',
			'null', '(null)' => null,
			default => $value,
		};
	}
}
//======================================================
if (!function_exists('recharge')) {
	function recharge(mixed $localisation = ""): void
	{
		// header('Location: '.$localisation);
		// json_encode échappe guillemets, antislashs et balises : la valeur ne
		// peut pas sortir de la chaîne JavaScript ni fermer le <script>.
		echo '<script language="JavaScript">document.location.href='
			. json_encode((string) $localisation, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
			. '</script>';
	}
}
//======================================================
if (!function_exists('escape')) {
	/**
	 * Échappe une valeur destinée à du texte HTML.
	 *
	 * Aucune balise n'est conservée : pour afficher du HTML riche, utiliser
	 * une fonction dédiée et valider la source. ENT_QUOTES protège les
	 * attributs, ENT_SUBSTITUTE remplace les octets invalides par U+FFFD.
	 */
	function escape(mixed $donnees = ''): mixed
	{
		return service(\App\Extras\Services\Echappeur::class)->echapper($donnees);
	}
}
//======================================================
if (!function_exists('secure')) {
	function secure(mixed $data = ''): mixed
	{
		return service(\App\Extras\Services\Echappeur::class)->securiser($data);
	}
}
//======================================================
if (!function_exists('sure')) {
	/**
	 * Applique une chaîne de fonctions de nettoyage à une valeur.
	 *
	 * Seules les fonctions de la liste blanche sont autorisées : la fonction
	 * historique acceptait n'importe quel nom de fonction PHP (system, exec…),
	 * ce qui constituait une exécution de code arbitraire si l'appelant était
	 * influençable.
	 */
	function sure(mixed $variable = '', string $fonctions = ""): mixed
	{
		return service(\App\Extras\Services\Echappeur::class)->nettoyer($variable, $fonctions);
	}
}
//======================================================
if (!function_exists('vue')) {
	function vue(string $lien = "", mixed $donnees = null): mixed
	{
		$APP_PATH = dirname(__FILE__, 3) . "/app";
		if (!is_null($donnees) && is_array($donnees)) {
			extract($donnees, EXTR_SKIP);
		}
		$le_fichier_vue = ($lien === "")
			? $APP_PATH . "/Views/"
			: $APP_PATH . "/Views/" . ltrim($lien, "/");

		$fichier_vue = $le_fichier_vue;
		if (!str_contains($le_fichier_vue, '.php')) {
			if (file_exists($le_fichier_vue . '_vue.php')) {
				$fichier_vue = $le_fichier_vue . '_vue.php';
			} else {
				$fichier_vue = $le_fichier_vue . '.php';
			}
		}
		// preuve($fichier_vue);

		if (!file_exists($fichier_vue)) {
			$fichier_vue = str_replace('.php', '_vue.php', $fichier_vue);
			if (!file_exists($fichier_vue)) {
				// MabDJULU 1.3 : vue fournie par un module actif (module/chemin).
				if (class_exists(\MabDJULU\ModuleKit\Registre::class) && $lien !== "") {
					$vueModule = \MabDJULU\ModuleKit\Registre::obtenir()->resoudreVue($lien);
					if ($vueModule !== null) {
						return require $vueModule;
					}
				}
				$type_erreur = (is_array($donnees) && isset($donnees['type_erreur']))
					? (string) $donnees['type_erreur']
					: "Fichier vue introuvable!";
				return require_once dirname(__FILE__, 2) . '/Views/erreurs/lavue_vue.php';
			}
		}
		return require $fichier_vue;
	}
}
//======================================================
if (!function_exists('views')) {
	function views(string $lien = "", mixed $donnees = null): mixed
	{
		return vue($lien, $donnees);
	}
}
//======================================================
if (!function_exists('erreurTemplate')) {
	function erreurTemplate(string $message = "Erreur inconnue!"): mixed
	{
		$type = 'inconnue';
		$contexte = ['detail' => $message];
		return require dirname(__FILE__, 2) . '/Views/erreurs/template_erreur.php';
	}
}
//======================================================
if (!function_exists('viewsAll')) {
	function viewsAll(string $lien = "", mixed $donnees = null): mixed
	{
		return vue('includes/header', $donnees)
			. vue('includes/menus', $donnees)
			. vue($lien, $donnees)
			. vue('includes/footer', $donnees);
	}
}
//======================================================
if (!function_exists('session')) {
	/**
	 * Gestionnaire de session MabDJULU.
	 *
 * - session()              : retourne l'instance SessionManager.
 * - session('clé')          : retourne la valeur de la clé.
	 */
	/**
	 * @return ($nom_session is null ? \App\Perso\SessionManager : mixed)
	 */
	function session(?string $nom_session = null): mixed
	{
		$session = \App\Perso\ContexteExecution::session();
		if (!is_null($nom_session)) {
			return $session->get($nom_session);
		} else {
			return $session;
		}
	}
}

//======================================================
if (!function_exists('setSess')) {
	/**
	 * @param string|array<string, mixed> $nom_session
	 */
	function setSess(string|array $nom_session, mixed $valeur_session = null): void
	{
		session()->set($nom_session, $valeur_session);
	}
}
//======================================================
if (!function_exists('arraySess')) {
	/**
	 * @param array<string, mixed> $tableau_session
	 */
	function arraySess(array $tableau_session): void
	{
		foreach ($tableau_session as $key => $value) {
			setSess($key, $value);
		}
	}
}
//======================================================
if (!function_exists('getSess')) {
	function getSess(string $nom_session): mixed
	{
		return session()->get($nom_session);
	}
}
//======================================================
if (!function_exists('hasSess')) {
	function hasSess(string $nom_session): bool
	{
		return session()->has($nom_session);
	}
}
//======================================================
if (!function_exists('hasFlash')) {
	function hasFlash(?string $nom_session = null): bool
	{
		return session()->hasFlash($nom_session);
	}
}
//======================================================
if (!function_exists('setFlash')) {
	function setFlash(string $nom_session, string $valeur_session): void
	{
		session()->setFlash($nom_session, $valeur_session);
	}
}
//======================================================
if (!function_exists('getFlash')) {
	function getFlash(string $nom_session): ?string
	{
		return session()->getFlash($nom_session);
	}
}
//======================================================
if (!function_exists('setFlashNow')) {
	function setFlashNow(string $nom_session, string $valeur_session): void
	{
		session()->setFlash($nom_session, $valeur_session);
	}
}
//======================================================
if (!function_exists('getFlashNow')) {
	function getFlashNow(string $nom_session): ?string
	{
		return session()->getFlash($nom_session);
	}
}
//======================================================
if (!function_exists('logOut')) {
	function logOut(): void
	{
		(new \App\Controllers\Login())->logOut();
	}
}
//======================================================
if (!function_exists('salt')) {
	function salt(): string
	{
		return '$1$mabdjulu$';
	}
}
//======================================================
if (!function_exists('baseUrl')) {
	function baseUrl(mixed $url = null): string
	{
		return \App\Perso\ContexteExecution::routeur()->base_url($url === null ? null : (string) $url);
	}
}
//======================================================
if (!function_exists('routeur')) {
	function routeur(): \App\Perso\RouteurPerso
	{
		return \App\Perso\ContexteExecution::routeur();
	}
}
//======================================================
if (!function_exists('requete')) {
	function requete(): \App\Perso\Http\RequetePerso
	{
		return \App\Perso\ContexteExecution::requete();
	}
}
//======================================================
if (!function_exists('reponse')) {
	function reponse(): \App\Perso\Http\ReponsePerso
	{
		return \App\Perso\ContexteExecution::reponse();
	}
}
//======================================================
if (!function_exists('isProgrammeur')) {
	function isProgrammeur(): bool
	{
		return \App\Perso\RolesPerso::estProgrammeur();
	}
}
//======================================================
if (!function_exists('role')) {
	/**
	 * Rôle courant de l'utilisateur connecté, normalisé (section 34).
	 *
	 * @return string 'programmeur' | 'admin' | 'utilisateur' | 'invite'
	 */
	function role(): string
	{
		return \App\Perso\RolesPerso::role();
	}
}
//======================================================
if (!function_exists('estConnecte')) {
	function estConnecte(): bool
	{
		return \App\Perso\RolesPerso::estConnecte();
	}
}
//======================================================
if (!function_exists('estRole')) {
	function estRole(string ...$roles): bool
	{
		return \App\Perso\RolesPerso::estRole(...$roles);
	}
}
//======================================================
if (!function_exists('estProgrammeur')) {
	function estProgrammeur(): bool
	{
		return \App\Perso\RolesPerso::estProgrammeur();
	}
}
//======================================================
if (!function_exists('estAdmin')) {
	function estAdmin(): bool
	{
		return \App\Perso\RolesPerso::estAdmin();
	}
}
//======================================================
if (!function_exists('estUtilisateur')) {
	function estUtilisateur(): bool
	{
		return \App\Perso\RolesPerso::estUtilisateur();
	}
}
//======================================================
if (!function_exists('estInvite')) {
	function estInvite(): bool
	{
		return \App\Perso\RolesPerso::estInvite();
	}
}
//======================================================
if (!function_exists('peut')) {
	function peut(string $permission): bool
	{
		return \App\Perso\RolesPerso::peut($permission);
	}
}
//======================================================
if (!function_exists('exigerRole')) {
	function exigerRole(string ...$roles): void
	{
		\App\Perso\RolesPerso::exigerRole(...$roles);
	}
}
//======================================================
if (!function_exists('exigerPermission')) {
	function exigerPermission(string $permission): void
	{
		\App\Perso\RolesPerso::exigerPermission($permission);
	}
}
//======================================================
if (!function_exists('exigerConnecte')) {
	function exigerConnecte(): void
	{
		\App\Perso\RolesPerso::exigerConnecte();
	}
}
//======================================================
if (!function_exists('rolesListe')) {
	/**
	 * @return array<int, string>
	 */
	function rolesListe(): array
	{
		return \App\Perso\RolesPerso::roles();
	}
}
//======================================================
if (!function_exists('definirPermissions')) {
	/**
	 * @param array<string, mixed> $matrice
	 */
	function definirPermissions(array $matrice): void
	{
		\App\Perso\RolesPerso::definirPermissions($matrice);
	}
}
//======================================================
if (!function_exists('preuve')) {
	function preuve(mixed $donnees, mixed $vardump = false): void
	{
		if (!empty($donnees)) {
			if (is_array($donnees) || is_object($donnees)) {
				if ($vardump !== false) {
					echo '<pre>';
					var_dump($donnees);
					echo '</pre>';
				} else {
					echo '<pre>';
					print_r($donnees);
					echo '</pre>';
				}
			} elseif ($vardump !== false) {
				echo '<pre>';
				var_dump($donnees);
				echo '</pre>';
			} else {
				echo '<pre>' . (string) $donnees . '</pre>';
			}
		}
	}
}
//======================================================
if (!function_exists('debug')) {
	function debug(mixed $donnees, mixed $vardump = true): void
	{
		preuve($donnees, $vardump);
	}
}
//======================================================
if (!function_exists('terminerRequete')) {
	/**
	 * Termine la requête en cours.
	 *
	 * En mode worker FrankenPHP, lève ArretRequete (interceptée par le worker)
	 * au lieu d'appeler exit(), qui terminerait le processus worker.
	 */
	function terminerRequete(): never
	{
		if (defined('MABDJULU_WORKER') && constant('MABDJULU_WORKER') === true) {
			throw new \App\Perso\ArretRequete();
		}
		exit();
	}
}
//======================================================
if (!function_exists('location')) {
	function location(mixed $localisation = ""): never
	{
		$localisation = (string) $localisation;
		if ($localisation !== "" and !str_contains($localisation, extension())) {
			$localisation = $localisation . extension();
		}
		header('Location: /' . $localisation);
		terminerRequete();
	}
}
//======================================================
if (!function_exists('extension')) {
	function extension(): string
	{
		return routeur()->extension();
	}
}
//======================================================
if (!function_exists('redirect')) {
	function redirect(): \App\Perso\RouteurPerso
	{
		return routeur();
	}
}
//======================================================
if (!function_exists('locationTo')) {
	function locationTo(mixed $localisation = ""): never
	{
		location($localisation);
	}
}
//======================================================
if (!function_exists('echappe')) {
	/**
	 * Alias de escape() — maintien pour compatibilité ascendante.
	 */
	function echappe(mixed $donnees): mixed
	{
		return service(\App\Extras\Services\Echappeur::class)->echapper($donnees);
	}
}
//======================================================
if (!function_exists('view')) {
	function view(string $url = "", mixed $donnees = null): mixed
	{
		return vue($url, $donnees);
	}
}
//======================================================
if (!function_exists('includes')) {
	function includes(string $url = "", mixed $donnees = null): mixed
	{
		return vue('includes/' . $url, $donnees);
	}
}
//======================================================
if (!function_exists('post')) {
	function post(): \App\Perso\PostRequest
	{
		static $static_object = null;
		$static_object ??= new \App\Perso\PostRequest();
		return $static_object;
	}
}
//======================================================
if (!function_exists('form')) {
	function form(): \App\Perso\FormCreationPerso
	{
		static $static_object = null;
		$static_object ??= new \App\Perso\FormCreationPerso();
		return $static_object;
	}
}
//======================================================
if (!function_exists('valid')) {
	function valid(): \App\Perso\FormValidationPerso
	{
		static $static_object = null;
		$static_object ??= new \App\Perso\FormValidationPerso();
		return $static_object;
	}
}
//======================================================
if (!function_exists('logs')) {
	/**
	 * Retourne le logger MabDJULU (LogsPerso) pour le canal demandé.
	 *
	 * @param string $channel  Nom du canal (ex: 'mabdjulu', 'application').
	 * @param int    $minLevel Niveau minimum (LogsPerso::WARNING, etc.).
	 * @return \App\Perso\LogsPerso
	 */
	function logs(string $channel = 'mabdjulu', int $minLevel = \App\Perso\LogsPerso::DEBUG)
	{
		return \App\Perso\LogsPerso::getInstance($channel, null, $minLevel);
	}
}
//======================================================
if (!function_exists('BaseModels')) {
	function BaseModels(): \App\Models\BaseModels
	{
		return new \App\Models\BaseModels();
	}
}
//======================================================
if (!function_exists('setFlashModal')) {
	function setFlashModal(string $type, string $message, string $id_message): void
	{
		session()->setFlashModal($type, $message, $id_message);
	}
}
//======================================================
if (!function_exists('setFlashDanger')) {
	function setFlashDanger(string $nom_session, string $valeur_session, string $id_erreur): void
	{
		session()->setFlashDanger($nom_session, $valeur_session, $id_erreur);
	}
}
//======================================================
if (!function_exists('getFlashDanger')) {
	/**
	      * @return array<int, string|null>|null
     */
    function getFlashDanger(string $nom_session): ?array
	{
		return session()->getFlashDanger($nom_session);
	}
}
//======================================================
// salt() supprimé : redondant avec la définition ci-dessus ('$1$mabdjulu$').
//======================================================
if (!function_exists('assets')) {
	function assets(mixed $url = null, mixed $type = "assets"): string
	{
		return routeur()->assets($url === null ? null : (string) $url, (string) $type);
	}
}
//======================================================
if (!function_exists('onClick')) {
	function onClick(mixed $lien = NULL): string
	{
		return 'onclick="' . locationHref($lien) . '"';
	}
}
//======================================================
if (!function_exists('locationHref')) {
	function locationHref(mixed $lien = null): string
	{
		$js = json_encode(
			routeur()->url($lien === null ? null : (string) $lien),
			JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
		);
		return 'document.location.href=' . htmlspecialchars($js ?: '""', ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5);
	}
}
//======================================================
if (!function_exists('href')) {
	function href(mixed $lien = NULL): never
	{
		location($lien);
	}
}
//======================================================
if (!function_exists('validite')) {
	function validite(): string
	{
		return 'Y';
	}
}
//======================================================
if (!function_exists('invalidite')) {
	function invalidite(): string
	{
		return 'N';
	}
}
//======================================================
if (!function_exists('dateDuJour')) {
	/**
	 * Retourne la date courante en toutes lettres (ex: "Vendredi, le 25 août 2026").
	 * Optimisé : tableaux de correspondance au lieu de switch multiples.
	 */
	function dateDuJour(): string
	{
		return service(\App\Extras\Services\Formatteur::class)->dateDuJour();
	}
}
//======================================================
if (!function_exists('dateEntiere')) {
	function dateEntiere(): string
	{
		return service(\App\Extras\Services\Formatteur::class)->dateDuJour();
	}
}
//======================================================
if (!function_exists('periode')) {
	function periode(mixed $champ = null): mixed
	{
		$objet = service(\App\Extras\Services\Periode::class)->objet();
		if ($champ === null) {
			return $objet;
		}
		$proprietes = get_object_vars($objet);
		return $proprietes[(string) $champ] ?? null;
	}
}
//======================================================
if (!function_exists('laPeriode')) {
	function laPeriode(): string
	{
		return service(\App\Extras\Services\Periode::class)->courante();
	}
}
//======================================================
if (!function_exists('formatMil')) {
	function formatMil(mixed $valeur = 0, mixed $decimale = 0): string
	{
		return service(\App\Extras\Services\Formatteur::class)->formatMil($valeur, (int) $decimale);
	}
}
//======================================================
if (!function_exists('laLang')) {
	function laLang(mixed $titre, mixed $defaut = null, mixed ...$parametres): string
	{
		static $static_object = null;
		$static_object ??= new \App\Perso\Language();
		return $static_object->laLang((string) $titre, $defaut === null ? null : (string) $defaut, ...$parametres);
	}
}
//======================================================
if (!function_exists('periode_sco')) {
	function periode_sco(): int
	{
		return service(\App\Extras\Services\Periode::class)->indice();
	}
}
//======================================================
if (!function_exists('logout')) {
	function logout(): void
	{
		session()->clear();
		redirect()->to('login');
	}
}
//======================================================
if (!function_exists('url')) {
	function url(mixed $lien): string
	{
		return routeur()->url($lien === null ? null : (string) $lien);
	}
}
//======================================================
if (!function_exists('moisFr2')) {
	function moisFr2(): string
	{
		return service(\App\Extras\Services\Formatteur::class)->moisCourant();
	}
}
//======================================================
if (!function_exists('headers')) {
	function headers(mixed $donnees = null): void
	{
		includes("header", $donnees);
		includes("header_section", $donnees);
	}
}
//======================================================
if (!function_exists('footers')) {
	function footers(mixed $donnees = null): void
	{
		includes('inc_bas', $donnees);
		includes('footer', $donnees);
	}
}
//======================================================
if (!function_exists('recharge_notification')) {
	function recharge_notification(?string $notification = null): void
	{
		$notification = $notification ?? (new \App\Perso\Language())->laLang('flash_succes_enregistrement');
		setFlash("notifs_gritter", $notification);
	}
}
//======================================================
if (!function_exists('succesFlash')) {
	function succesFlash(?string $notification = null): void
	{
		$notification = $notification ?? (new \App\Perso\Language())->laLang('flash_succes_enregistrement');
		setFlash("notifs_gritter", $notification);
		// redirect()->to();
	}
}
//======================================================
if (!function_exists('deleteFlash')) {
	function deleteFlash(): void
	{
		session()->deleteFlash();
	}
}
//======================================================
if (!function_exists('erreurFlash')) {
	function erreurFlash(?string $notification = null): void
	{
		$notification = $notification ?? (new \App\Perso\Language())->laLang('flash_erreur_survenue');
		setFlash("notifs_gritter_error", $notification);
	}
}
//======================================================
if (!function_exists('mixFlash')) {
	function mixFlash(?string $notification = null, string $id_erreur = '#Form_tlcharge'): void
	{
		$notification = $notification ?? (new \App\Perso\Language())->laLang('flash_erreur_survenue');
		setFlash(
			'erreur_mix',
			\App\Perso\ErreursPerso::danger($notification, $id_erreur)
		);
		setFlashDanger("notifs_gritter_error", $notification, $id_erreur);
	}
}
//======================================================
if (!function_exists('argent')) {
	function argent(mixed $valeur = 0, mixed $symbole_devise = true): string
	{
		return service(\App\Extras\Services\Formatteur::class)->argent($valeur, (bool) $symbole_devise);
	}
}
//======================================================
if (!function_exists('cache')) {
	/**
	 * Cache fichier du framework (CachePerso), isolé par utilisateur.
	 *
	 * @param int|null    $userId ID utilisateur (défaut : session courante, null = invité)
	 * @param string|null $dir    Répertoire de stockage (défaut : CACHE_DEFAULT_PATH)
	 * @param int|null    $ttl    Durée de vie par défaut en secondes (défaut : CONFIG_SECONDES_CACHE)
	 */
	function cache(?int $userId = null, ?string $dir = null, ?int $ttl = null): \App\Perso\CachePerso
	{
		if ($userId === null) {
			$uid = getSess('id_user');
			$userId = is_numeric($uid) ? (int) $uid : null;
		}
		$ttl ??= defined('CONFIG_SECONDES_CACHE') ? (int) CONFIG_SECONDES_CACHE : 7200;

		// Couche Redis optionnelle : CACHE_DRIVER=redis dans .env.
		// Repli silencieux sur le fichier si le serveur est injoignable.
		$pilote = strtolower(trim((string) (function_exists('env') ? env('CACHE_DRIVER', 'file') : 'file')));
		if ($pilote === 'redis') {
			$redis = \App\Extras\Cache\CacheRedis::depuisEnvironnement($userId, $ttl);
			if ($redis !== null) {
				return $redis;
			}
		}

		$dir ??= defined('CACHE_DEFAULT_PATH') ? CACHE_DEFAULT_PATH : sys_get_temp_dir() . '/mabdjulu_cache';
		return new \App\Perso\CachePerso($userId, $dir, $ttl);
	}
}
