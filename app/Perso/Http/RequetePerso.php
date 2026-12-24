<?php

declare(strict_types=1);

namespace App\Perso\Http;

/**
 * Requête HTTP : méthode, URI, en-têtes, paramètres (query / POST / JSON) et informations client.
 *
 * Lecture paresseuse et sans effet de bord : le constructeur ne fait que référencer
 * les superglobales, le corps (php://input) n'est lu qu'à la première demande.
 */
class RequetePerso
{
    /** @var array<string, mixed> */
    protected array $serveur;

    /** @var array<string, mixed> */
    protected array $get;

    /** @var array<string, mixed> */
    protected array $post;

    /** @var array<string, mixed> */
    protected array $cookies;

    /** @var array<string, mixed> */
    protected array $fichiers;

    protected ?string $corpsBrutCache = null;

    /** @var mixed Corps JSON décodé (null si non décodé) */
    protected mixed $jsonCache = null;

    /**
     * @param array<string, mixed>|null $serveur $_SERVER
     * @param array<string, mixed>|null $get     $_GET
     * @param array<string, mixed>|null $post    $_POST
     * @param array<string, mixed>|null $cookies $_COOKIE
     * @param array<string, mixed>|null $fichiers $_FILES
     * @param string|null               $corps   Corps brut injecté (tests) ; sinon lu dans php://input
     */
    public function __construct(
        ?array $serveur = null,
        ?array $get = null,
        ?array $post = null,
        ?array $cookies = null,
        ?array $fichiers = null,
        ?string $corps = null
    ) {
        $this->serveur  = $serveur ?? $_SERVER;
        $this->get      = $get ?? $_GET;
        $this->post     = $post ?? $_POST;
        $this->cookies  = $cookies ?? $_COOKIE;
        $this->fichiers = $fichiers ?? $_FILES;
        $this->corpsBrutCache = $corps;
    }

    // ── Méthode HTTP ─────────────────────────────────────────────────

    public function methode(): string
    {
        return strtoupper((string) ($this->serveur['REQUEST_METHOD'] ?? 'GET'));
    }

    public function estGet(): bool
    {
        return $this->methode() === 'GET';
    }

    public function estPost(): bool
    {
        return $this->methode() === 'POST';
    }

    public function estPut(): bool
    {
        return $this->methode() === 'PUT';
    }

    public function estPatch(): bool
    {
        return $this->methode() === 'PATCH';
    }

    public function estDelete(): bool
    {
        return $this->methode() === 'DELETE';
    }

    public function estHead(): bool
    {
        return $this->methode() === 'HEAD';
    }

    public function estOptions(): bool
    {
        return $this->methode() === 'OPTIONS';
    }

    // ── URI ──────────────────────────────────────────────────────────

    public function uri(): string
    {
        return (string) ($this->serveur['REQUEST_URI'] ?? '/');
    }

    public function chemin(): string
    {
        return (string) parse_url($this->uri(), PHP_URL_PATH);
    }

    public function urlComplete(): string
    {
        return $this->protocole() . '://' . ($this->serveur['HTTP_HOST'] ?? 'localhost') . $this->uri();
    }

    // ── Paramètres ───────────────────────────────────────────────────

    /**
     * Paramètres de la chaîne de requête (équivalent de $_GET).
     *
     * @return mixed Toute la requête si $cle est null, sinon la valeur ou $defaut.
     */
    public function query(?string $cle = null, mixed $defaut = null): mixed
    {
        if ($cle === null) {
            return $this->get;
        }
        return $this->get[$cle] ?? $defaut;
    }

    /**
     * Données de formulaire (équivalent de $_POST).
     *
     * @return mixed Toutes les données si $cle est null, sinon la valeur ou $defaut.
     */
    public function post(?string $cle = null, mixed $defaut = null): mixed
    {
        if ($cle === null) {
            return $this->post;
        }
        return $this->post[$cle] ?? $defaut;
    }

    /**
     * Entrées fusionnées : query + formulaire + corps JSON.
     *
     * @return mixed Toutes les entrées si $cle est null, sinon la valeur ou $defaut.
     */
    public function input(?string $cle = null, mixed $defaut = null): mixed
    {
        $fusion = array_merge($this->get, $this->post);
        $json = $this->json();
        if (is_array($json)) {
            $fusion = array_merge($fusion, $json);
        }
        if ($cle === null) {
            return $fusion;
        }
        return $fusion[$cle] ?? $defaut;
    }

    /**
     * Fichiers téléversés (équivalent de $_FILES).
     */
    public function fichiers(?string $cle = null): mixed
    {
        if ($cle === null) {
            return $this->fichiers;
        }
        return $this->fichiers[$cle] ?? null;
    }

    // ── Corps ────────────────────────────────────────────────────────

    public function corpsBrut(): string
    {
        if ($this->corpsBrutCache === null) {
            $this->corpsBrutCache = (string) file_get_contents('php://input');
        }
        return $this->corpsBrutCache;
    }

    /**
     * Corps de la requête décodé en JSON (null si le corps n'est pas du JSON).
     */
    public function json(): mixed
    {
        if ($this->jsonCache === null) {
            $corps = trim($this->corpsBrut());
            $this->jsonCache = ($corps === '') ? null : json_decode($corps, true);
        }
        return $this->jsonCache;
    }

    // ── En-têtes ─────────────────────────────────────────────────────

    /**
     * Récupère un en-tête HTTP (insensible à la casse et au séparateur -/_).
     * Exemples : 'HX-Request', 'X-Requested-With', 'User-Agent', 'Content-Type'.
     */
    public function enTete(string $cle, ?string $defaut = null): ?string
    {
        $cle = trim($cle);
        $normalise = strtoupper(str_replace('-', '_', $cle));
        $cleServeur = 'HTTP_' . $normalise;

        if (isset($this->serveur[$cleServeur])) {
            return (string) $this->serveur[$cleServeur];
        }
        if (isset($this->serveur[$normalise])) {
            return (string) $this->serveur[$normalise];
        }
        return $defaut;
    }

    /**
     * Tous les en-têtes de la requête (nom canonique => valeur).
     *
     * @return array<string, string>
     */
    public function toutesEnTetetes(): array
    {
        if (function_exists('getallheaders')) {
            return getallheaders();
        }
        $entetes = [];
        foreach ($this->serveur as $cle => $valeur) {
            if (str_starts_with($cle, 'HTTP_')) {
                $nom = ucwords(strtolower(str_replace('_', '-', substr($cle, 5))), '-');
                $entetes[$nom] = (string) $valeur;
            }
        }
        return $entetes;
    }

    // ── Informations client ──────────────────────────────────────────

    public function ip(): string
    {
        $distante = trim((string) ($this->serveur['REMOTE_ADDR'] ?? ''));

        // X-Forwarded-For / Client-IP ne sont dignes de confiance que si la
        // requête arrive réellement d'un proxy déclaré. Sans proxy, un client
        // peut sinon usurper n'importe quelle IP (et contourner le throttle).
        /** @var list<string> $proxies */
        $proxies = \App\AppConfigurations::TRUSTED_PROXIES;

        if ($distante !== '' && in_array($distante, $proxies, true)) {
            if (!empty($this->serveur['HTTP_X_FORWARDED_FOR'])) {
                return trim(explode(',', (string) $this->serveur['HTTP_X_FORWARDED_FOR'])[0]);
            }
            if (!empty($this->serveur['HTTP_CLIENT_IP'])) {
                return trim((string) $this->serveur['HTTP_CLIENT_IP']);
            }
        }

        return $distante !== '' ? $distante : '127.0.0.1';
    }

    public function userAgent(): ?string
    {
        return $this->enTete('User-Agent');
    }

    public function referer(): ?string
    {
        return $this->enTete('Referer');
    }

    public function estSecure(): bool
    {
        $https = $this->serveur['HTTPS'] ?? '';
        return $https === 'on' || $https === '1';
    }

    public function protocole(): string
    {
        return $this->estSecure() ? 'https' : 'http';
    }

    // ── Détection AJAX / htmx ────────────────────────────────────────

    public function estAjax(): bool
    {
        return $this->enTete('X-Requested-With') === 'XMLHttpRequest';
    }

    public function estHtmx(): bool
    {
        return $this->enTete('HX-Request') === 'true';
    }

    public function temps(): int
    {
        return (int) ($this->serveur['REQUEST_TIME'] ?? time());
    }
}
