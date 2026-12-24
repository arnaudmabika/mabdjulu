<?php

declare(strict_types=1);

namespace App\Perso;

use App\AppConfigurations;
use App\Perso\Http\RequetePerso;
use App\Perso\Http\ReponsePerso;

/**
 * Routeur personnalisé gérant l'analyse des URL, la redirection et les ressources.
 * Embarque la couche HTTP complète : RequetePerso (entrées) et ReponsePerso (sorties).
 */
class RouteurPerso
{
    protected string $classe;
    protected string $methode;
    /** @var list<string> */
    protected array $params = [];
    protected string $base_url;
    protected string $http_host = 'localhost';
    protected string $extension = '';
    protected string $login;
    protected string $dashboard;

    /** Requête HTTP courante (méthode, en-têtes, paramètres, corps). */
    protected RequetePerso $requeteHttp;

    /** Réponse HTTP en cours (statut, en-têtes, contenus, redirections). */
    protected ReponsePerso $reponseHttp;

    /**
     * Constructeur : détermine l'URL de base, analyse la requête et charge les communs.
     */
    public function __construct()
    {
        require_once dirname(__FILE__,2) . '/Perso/Communs.php';
        $this->classe    = AppConfigurations::CONTROLEUR_DEFAUT;
        $this->methode   = AppConfigurations::METHODE_DEFAUT;
        $this->login     = AppConfigurations::LOGIN;
        $this->dashboard = AppConfigurations::DASHBOARD;
        $this->requeteHttp = new RequetePerso();
        $this->reponseHttp = new ReponsePerso();
        $this->http_host = $this->hoteAutorise();
        $this->determineBaseUrl();
        $this->parseRequest();
    }

    /**
     * Détermine l'URL de base (protocole + hôte).
     */
    protected function determineBaseUrl(): void
    {
        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
        $this->base_url = $protocol . '://' . $this->http_host . '/';
    }

    /**
     * Hôte retenu pour construire les URL absolues.
     *
     * L'en-tête Host est fourni par le client : il ne doit jamais être repris
     * tel quel. Si APP_URL est défini, seul son hôte est accepté ; toute autre
     * valeur (attaque par empoisonnement d'en-tête Host) est remplacée par
     * l'hôte de APP_URL.
     */
    protected function hoteAutorise(): string
    {
        $hoteRequete = (string) ($_SERVER['HTTP_HOST'] ?? '');
        $appUrl = trim((string) (function_exists('env') ? env('APP_URL', '') : ''));

        if ($appUrl === '') {
            return $hoteRequete !== '' ? $hoteRequete : 'localhost';
        }

        $hoteApp = (string) parse_url($appUrl, PHP_URL_HOST);
        if ($hoteApp === '') {
            return $hoteRequete !== '' ? $hoteRequete : 'localhost';
        }

        $portApp = parse_url($appUrl, PHP_URL_PORT);
        $hoteAttendu = $hoteApp . ($portApp !== null ? ':' . $portApp : '');
        $hoteSansPort = (string) preg_replace('/:\d+$/', '', $hoteRequete);

        if (strcasecmp($hoteSansPort, $hoteApp) === 0) {
            return $hoteRequete;
        }

        return $hoteAttendu;
    }

    /**
     * Analyse l'URI pour extraire la classe, la méthode et les paramètres.
     */
    protected function parseRequest(): void
    {
        $path     = parse_url($_SERVER['REQUEST_URI'] ?? '/' . $this->http_host, PHP_URL_PATH);
        // array_filter sans callback supprimerait le segment « 0 » : un ID 0
        // deviendrait l'identifiant suivant. On ne retire que les vides.
        $segments = array_values(array_filter(
            explode('/', (string) $path),
            static fn(string $segment): bool => $segment !== ''
        ));

        $this->processExtensions($segments);
        $this->validateExtension();

        $this->classe  = $segments[0] ?? $this->classe;
        $this->methode = $segments[1] ?? $this->methode;

        $this->methode = $this->formatMethode($this->methode);

        $this->params  = array_slice($segments, 2);

        // Support des URLs à segments sans méthode explicite pour les listes index :
        // /articles/q/foo/page/2 → doit router vers Articles::index avec params [q,foo,page,2]
        // Sans ce bloc, Routeur verrait methode=q (inexistante) au lieu de index.
        if (in_array($this->methode, AppConfigurations::SEGMENTS_FILTRES, true) || is_numeric($this->methode)) {
            $this->params = array_merge([$this->methode], $this->params);
            // Ré-appliquer le formatage si le premier param était une clé filtre encodée ?
            $this->methode = AppConfigurations::METHODE_DEFAUT;
        }
        $this->processParameters();
    }

    /**
     * Extrait et valide l'extension depuis le dernier segment.
     *
     * @param array<int, string> $segments
     */
    protected function processExtensions(array &$segments): void
    {
        if (empty($segments)) {
            return;
        }

        $lastKey            = array_key_last($segments);
        $lastSegment        = $segments[$lastKey];
        $this->extension    = $this->getExtension($lastSegment);
        $segments[$lastKey] = $this->removeExtension($lastSegment);
    }

    /**
     * Vérifie que l'extension est autorisée.
     *
     * Termine la requête (HTTP 415) si l'extension est interdite.
     */
    protected function validateExtension(): void
    {
        if (!in_array($this->extension, AppConfigurations::EXTENSIONS_AUTORISEES, true)) {
            $this->reponseHttp->statut(415)->sansCache();

            // defined('ERREUR_VUE') || define('ERREUR_VUE', dirname(__FILE__,2).'/Views/erreurs/extension_vue.php');
            // if (defined('ERREUR_VUE') && is_file(ERREUR_VUE)) {
            //     require ERREUR_VUE;
            // } else {
            //     echo '<h1>415 — Extension non supportée</h1>';
            // }

            if (is_file(dirname(__FILE__,2).'/Views/erreurs/extension_vue.php')) {
                $app = $this;
                require dirname(__FILE__,2).'/Views/erreurs/extension_vue.php';
            } else {
                echo '<h1>415 — Extension non supportée</h1>';
            }
            \terminerRequete();
        }
    }

    /**
     * Nettoie les paramètres : supprime l'extension du dernier paramètre.
     */
    protected function processParameters(): void
    {
        if (empty($this->params)) {
            return;
        }

        $lastIndex = count($this->params) - 1;
        $this->params[$lastIndex] = $this->removeExtension($this->params[$lastIndex]);
    }

    /**
     * Retourne l'extension d'un segment (point inclus).
     */
    protected function getExtension(string $segment): string
    {
        $ext = pathinfo($segment, PATHINFO_EXTENSION);
        return $ext ? '.' . $ext : '';
    }

    /**
     * Retourne le nom du fichier sans extension.
     */
    protected function removeExtension(string $segment): string
    {
        return pathinfo($segment, PATHINFO_FILENAME);
    }

    /**
     * Retourne le chemin absolu d'un répertoire de l'application.
     *
     * @param string      $type Type de répertoire (Controllers, Models, Views, Perso, Writable).
     * @param string|null $path Chemin relatif optionnel.
     * @return string Chemin absolu.
     */
    public function getDirectory(string $type, ?string $path = null): string
    {
        $basePaths = [
            'Controllers' => CONTROLLERS_PATH,
            'Models'      => MODELS_PATH,
            'Views'       => VIEWS_PATH,
            'Perso'       => PERSO_PATH,
            'Writable'    => WRITABLE_PATH,
        ];

        return $basePaths[$type] . ltrim($path ?? '', '/');
    }

    /**
     * Génère une URL vers un asset (css, js, image ou dossier assets).
     *
     * @param string|null $path Chemin relatif de l'asset.
     * @param string      $type Type d'asset (images, css, js, assets).
     * @return string URL complète.
     */
    public function assets(?string $path = null, string $type = 'assets'): string
    {
        return match ($type) {
            'images', 'css', 'js' => $this->base_url . "assets/{$type}/" . ltrim($path ?? '', '/'),
            default                => $this->base_url . "assets/" . ltrim($path ?? '', '/'),
        };
    }

    /**
     * Génère une URL vers une image.
     *
     * @param string|null $path Chemin relatif de l'image.
     * @return string URL complète.
     */
    public function images(?string $path = null): string
    {
        return $this->base_url . "assets/images/" . ltrim($path ?? '', '/');
    }

    /**
     * Retourne le nom de la classe contrôleur (avec renommage éventuel).
     */
    public function classe(): string
    {
        return AppConfigurations::classe($this->classe);
    }

    /**
     * Retourne le nom de la méthode (avec renommage éventuel).
     */
    public function methode(): string
    {
        return AppConfigurations::methode($this->methode);
    }

    /**
     * Récupère un paramètre d'URL par son index (1-based).
     *
     * @param int $index Numéro du paramètre (1 = premier).
     * @return string|null Valeur du paramètre ou null s'il n'existe pas.
     */
    public function param(int $index): ?string
    {
        return $this->params[$index - 1] ?? null;
    }

    /**
     * Construit une URL à segments à partir d'un tableau associatif.
     * Ex. ['q'=>'foo','page'=>2] → '/q/foo/page/2' (valeurs encodées).
     * 'tout' boolé → '/tout' sans valeur.
     *
     * @param array<string, mixed> $params
     */
    protected function construireSegments(array $params): string
    {
        $seg = '';
        foreach ($params as $k => $v) {
            if ($k === 'tout' && $v) {
                $seg .= '/tout';
                continue;
            }
            if ($v === '' || $v === null || $v === 0 || $v === '0') {
                continue;
            }
            $seg .= '/' . rawurlencode((string)$k) . '/' . rawurlencode((string)$v);
        }
        return $seg;
    }

    /**
     * Décode les segments d'URL en tableau associatif clé/valeur.
     * Utilise param() (1-based). Ex. /articles/q/foo/page/2 → ['q'=>'foo','page'=>'2']
     *
     * @return array<string, string|bool>
     */
    protected function lireSegmentsAssoc(): array
    {
        $assoc = [];
        for ($i = 1; $p = $this->param($i); $i++) {
            $cle = $p;
            $val = $this->param($i + 1);
            if ($cle === 'tout') {
                $assoc['tout'] = true;
                continue;
            }
            if ($val === null) {
                break;
            }
            $assoc[$cle] = rawurldecode($val);
            $i++;
        }
        return $assoc;
    }

    /**
     * @param array<string, mixed> $params
     */
    protected function pousserEtatUrl(string $route, array $params): void
    {
        $segments = $this->construireSegments($params);
        $this->reponse()->enTete('HX-Push-Url', $this->url($route . $segments));
    }

    /**
     * Retourne le chemin absolu du fichier contrôleur correspondant à la classe.
     */
    public function fichierControleur(): string
    {
        return $this->getDirectory('Controllers', $this->formatControleur() . '.php');
    }

    /**
     * Vérifie si la route actuelle est publique (sans authentification requise).
     */
    public function isPublicRoute(): bool
    {
        return AppConfigurations::estRoutePublique($this->classe());
    }

    /**
     * Génère une URL absolue vers une route donnée, en ajoutant l'extension si nécessaire.
     *
     * @param string|null $url Route relative (ex: 'article/voir').
     * @return string URL complète.
     */
    public function base_url(?string $url = null): string
    {
        if ($url !== null && $url !== '' && !str_ends_with($url, $this->extension)) {
            $url .= $this->extension;
        }
        return $this->base_url . $this->url_ok(ltrim($url ?? '', '/'));
    }

    /**
     * Alias de base_url().
     */
    public function url(?string $url = null): string
    {
        return $this->base_url($url);
    }

    /**
     * Retourne l'extension courante (avec le point).
     */
    public function extension(): string
    {
        return $this->extension;
    }

    /**
     * Alias de extension().
     */
    public function ext(): string
    {
        return $this->extension;
    }

    public function login(): string
    {
        return $this->login;
    }
    public function dashboard(): string
    {
        return $this->dashboard;
    }

    /**
     * Génère l'URL du favicon.
     *
     * @param string|null $url Chemin relatif (par défaut 'favicon.ico').
     * @return string URL complète.
     */
    public function favicon(?string $url = null): string
    {
        return $this->base_url . ltrim($url ?? '', '/');
    }

    /**
     * Effectue une redirection HTTP vers une route.
     *
     * @param string $url    Route relative (ex: 'accueil').
     * @param int    $statut Code HTTP : 302 (défaut) ou 301 (permanent).
     */
    public function to(string $url = '', int $statut = 302): void
    {
        $url = ltrim($url, '/');
        if ($url !== '' && !str_ends_with($url, $this->extension)) {
            $url .= $this->extension;
        }
        $this->reponseHttp->rediriger('/' . $url, $statut);
    }

    /**
     * Ajoute un message flash en session.
     *
     * @param string $titre_message Titre du message.
     * @param string $text_message  Corps du message.
     */
    public function with(?string $titre_message = null, ?string $text_message = null): void
    {
        $langue = new Language();
        $titre_message = $titre_message ?? $langue->laLang('erreur');
        $text_message = $text_message ?? $langue->laLang('routeur_erreur_inconnue');
        (new \App\Perso\SessionManager())->setFlash($titre_message, $text_message);
    }

    // ── Couche HTTP ─────────────────────────────────────────────────

    /**
     * Requête HTTP courante (méthode, en-têtes, paramètres, corps).
     */
    public function requete(): RequetePerso
    {
        return $this->requeteHttp;
    }

    /**
     * Réponse HTTP en cours (statut, en-têtes, contenus).
     */
    public function reponse(): ReponsePerso
    {
        return $this->reponseHttp;
    }

    /**
     * Méthode HTTP de la requête (GET, POST, PUT, DELETE…).
     */
    public function methodeHttp(): string
    {
        return $this->requeteHttp->methode();
    }

    public function estGet(): bool
    {
        return $this->requeteHttp->estGet();
    }

    public function estPost(): bool
    {
        return $this->requeteHttp->estPost();
    }

    /**
     * Requête AJAX (en-tête X-Requested-With: XMLHttpRequest).
     */
    public function estAjax(): bool
    {
        return $this->requeteHttp->estAjax();
    }

    /**
     * Requête htmx (en-tête HX-Request: true).
     */
    public function estHtmx(): bool
    {
        return $this->requeteHttp->estHtmx();
    }

    /**
     * Récupère un en-tête HTTP de la requête.
     */
    public function enTeteHttp(string $cle, ?string $defaut = null): ?string
    {
        return $this->requeteHttp->enTete($cle, $defaut);
    }

    /**
     * Entrées fusionnées de la requête (query + formulaire + JSON).
     */
    public function input(?string $cle = null, mixed $defaut = null): mixed
    {
        return $this->requeteHttp->input($cle, $defaut);
    }

    /**
     * Réponse JSON (statut par défaut 200).
     *
     * @param array<mixed>|object $donnees
     */
    public function json(array|object $donnees, int $statut = 200): void
    {
        $this->reponseHttp->json($donnees, $statut);
    }

    /**
     * Nettoie une chaîne pour en faire un slug d'URL (sans accents, caractères autorisés).
     *
     * @param string $chaine    Chaîne à transformer.
     * @param bool   $mini      Met en minuscules si true.
     * @param bool   $accentues Conserve les accents si true.
     * @return string Slug nettoyé.
     */
    public function url_ok(string $chaine, bool $mini = true, bool $accentues = false): string
    {
        if ($mini) {
            $chaine = mb_strtolower($chaine);
        }

        if (!$accentues) {
            $accents = [
                '/é/', '/è/', '/ê/', '/ë/', '/ç/', '/à/', '/â/', '/á/', '/ä/', '/ã/',
                '/å/', '/î/', '/ï/', '/í/', '/ì/', '/ù/', '/ô/', '/ò/', '/ó/', '/ö/',
                '/É/', '/È/', '/Ê/', '/Ë/', '/Ç/', '/À/', '/Â/', '/Á/', '/Ä/', '/Ã/',
                '/Å/', '/Î/', '/Ï/', '/Í/', '/Ì/', '/Ù/', '/Ô/', '/Ò/', '/Ó/', '/Ö/',
            ];
            $sans = [
                'e', 'e', 'e', 'e', 'c', 'a', 'a', 'a', 'a', 'a',
                'a', 'i', 'i', 'i', 'i', 'u', 'o', 'o', 'o', 'o',
                'E', 'E', 'E', 'E', 'C', 'A', 'A', 'A', 'A', 'A',
                'A', 'I', 'I', 'I', 'I', 'U', 'O', 'O', 'O', 'O',
            ];
            $chaine = preg_replace($accents, $sans, $chaine) ?? $chaine;
            $chaine = preg_replace('#[^A-Za-z0-9&œ€æ©@µ\._/-]#', '-', $chaine) ?? $chaine;
        } else {
            $chaine = preg_replace('#[^A-Za-z0-9ÉÈÊËÇÂÁÀÄÃÅÎÏÍÌÛÜÚÙÔÖÒÓéèêëçâáàäãåîïíìûüúùôöòó&œ€æ©@µ\._/-]#', '-', $chaine) ?? $chaine;
        }

        // Remplacer les underscores par des tirets
        $chaine = str_replace('_', '-', $chaine);

        // Remplacer les tirets multiples par un seul
        $chaine = preg_replace('/-+/', '-', $chaine) ?? $chaine;
        $chaine = rtrim($chaine, '-');

        return $chaine;
    }

    /**
     * Formate le nom du contrôleur en CamelCase à partir d'une chaîne avec tirets.
     *
     * @return string Nom de classe formaté.
     */
    protected function formatControleur(): string
    {
        return $this->formatSegment($this->classe(), true);
    }

    /**
     * Formate le nom de la méthode en camelCase à partir d'une chaîne avec tirets.
     *
     * @param string $methode Nom de méthode brut.
     * @return string Nom formaté.
     */
    protected function formatMethode(string $methode): string
    {
        return $this->formatSegment($methode, false);
    }

    /**
     * Transforme une chaîne avec tirets ou underscores en CamelCase.
     *
     * @param string $segment   Chaîne à transformer.
     * @param bool   $ucFirst   Mettre la première lettre en majuscule (pour classe) ou non (pour méthode).
     * @return string Chaîne formatée.
     */
    private function formatSegment(string $segment, bool $ucFirst): string
    {
        if (!str_contains($segment, '-') && !str_contains($segment, '_')) {
            return $ucFirst ? ucfirst($segment) : $segment;
        }

        $delimiter = str_contains($segment, '-') ? '-' : '_';
        $parts     = explode($delimiter, $segment);
        $formatted = array_map('ucfirst', $parts);

        return $ucFirst
            ? implode('', $formatted)
            : lcfirst(implode('', $formatted));
    }

    /**
     * Génère une instruction JavaScript de redirection.
     *
     * @param string|null $lien Route relative.
     * @return string Code JavaScript.
     */
    public function location_href(?string $lien = null): string
    {
        // La valeur est encodée en littéral JSON : un guillemet ou un
        // </script> dans l'URL ne peut plus interrompre le script inline.
        return 'document.location.href='
            . json_encode($this->url($lien), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    /**
     * Alias de location_href().
     */
    public function href(?string $lien = null): string
    {
        return $this->location_href($lien);
    }
}
