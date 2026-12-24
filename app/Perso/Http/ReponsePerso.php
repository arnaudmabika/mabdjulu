<?php

declare(strict_types=1);

namespace App\Perso\Http;

/**
 * Réponse HTTP : code de statut, en-têtes, contenus (HTML, JSON, texte, téléchargement)
 * et redirections. Les en-têtes sont bufferisés puis envoyés via flushHeaders()
 * pour être compatibles avec le pipeline de middlewares (output buffering).
 */
class ReponsePerso
{
    protected int $statut = 200;

    /** Statut posé explicitement via statut() (prime sur le défaut 200 des contenus). */
    protected ?int $statutExplicite = null;

    /** @var array<string, string> En-têtes en attente d'envoi */
    protected array $enTetetes = [];

    protected bool $envoyee = false;

    /** Contenu mis en tampon par les middlewares (émis par envoyer()). */
    protected ?string $contenuTampon = null;

    /** @var bool Les headers ont-ils été envoyés ? */
    protected bool $headersEnvoyes = false;

    /** @var array<int, string> Raisons de statut HTTP courantes */
    protected const CODES = [
        100 => 'Continue',
        101 => 'Switching Protocols',
        200 => 'OK',
        201 => 'Created',
        202 => 'Accepted',
        204 => 'No Content',
        301 => 'Moved Permanently',
        302 => 'Found',
        303 => 'See Other',
        304 => 'Not Modified',
        307 => 'Temporary Redirect',
        308 => 'Permanent Redirect',
        400 => 'Bad Request',
        401 => 'Unauthorized',
        403 => 'Forbidden',
        404 => 'Not Found',
        405 => 'Method Not Allowed',
        409 => 'Conflict',
        410 => 'Gone',
        415 => 'Unsupported Media Type',
        422 => 'Unprocessable Entity',
        429 => 'Too Many Requests',
        500 => 'Internal Server Error',
        502 => 'Bad Gateway',
        503 => 'Service Unavailable',
        504 => 'Gateway Timeout',
    ];

    /**
     * Fixe (et envoie) le code de statut HTTP.
     */
    public function statut(int $code): self
    {
        $this->statut = $code;
        $this->statutExplicite = $code;
        if (!$this->headersEnvoyes) {
            http_response_code($code);
        }
        return $this;
    }

    /**
     * Applique le statut d'un contenu sans écraser un statut explicitement posé.
     */
    protected function appliquerStatut(int $statut): self
    {
        if ($statut !== 200 || $this->statutExplicite === null) {
            $this->statut($statut);
        }
        return $this;
    }

    public function codeStatut(): int
    {
        return $this->statut;
    }

    /**
     * Mémorise un en-tête de réponse. L'envoi réel est différé jusqu'à flushHeaders().
     * Si les headers ont déjà été envoyés, appelle header() directement (fallback).
     */
    public function enTete(string $nom, string $valeur, bool $remplacer = true): self
    {
        $this->enTetetes[$nom] = $valeur;

        if ($this->headersEnvoyes) {
            // Headers déjà envoyés — on ne peut plus les modifier silencieusement
            // On tente quand même (controllers legacy qui appellent enTete après echo)
            @header($nom . ': ' . $valeur, $remplacer);
        }
        // Sinon, on bufferise — flushHeaders() les enverra

        return $this;
    }

    /**
     * Envoie tous les headers bufferisés.
     * Doit être appelé AVANT tout echo/ob_get_clean dans le pipeline.
     */
    public function flushHeaders(): self
    {
        if ($this->headersEnvoyes) {
            return $this;
        }

        http_response_code($this->statut);

        foreach ($this->enTetetes as $nom => $valeur) {
            header($nom . ': ' . $valeur, true);
        }

        $this->headersEnvoyes = true;
        return $this;
    }

    /**
     * Les headers ont-ils été envoyés ?
     */
    public function headersEnvoyes(): bool
    {
        return $this->headersEnvoyes;
    }

    public function typeContenu(string $type): self
    {
        return $this->enTete('Content-Type', $type);
    }

    /**
     * En-têtes anti-cache (utile pour les fragments dynamiques et htmx).
     */
    public function sansCache(): self
    {
        return $this
            ->enTete('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->enTete('Pragma', 'no-cache')
            ->enTete('Expires', '0');
    }

    /**
     * En-têtes de sécurité de base + CSP.
     */
    public function securite(): self
    {
        return $this
            ->enTete('X-Frame-Options', 'SAMEORIGIN')
            ->enTete('X-Content-Type-Options', 'nosniff')
            ->enTete('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->enTete('X-XSS-Protection', '1; mode=block')
            ->enTete('Content-Security-Policy',
                "default-src 'self'; "
                . "script-src 'self' 'unsafe-inline' 'unsafe-eval'; "
                . "style-src 'self' 'unsafe-inline'; "
                . "img-src 'self' data: blob:; "
                . "font-src 'self'; "
                . "connect-src 'self'; "
                . "frame-ancestors 'self'; "
                . "base-uri 'self'; "
                . "form-action 'self'"
            );
    }

    /**
     * Réponse JSON.
     *
     * @param array<int|string, mixed>|object $donnees
     */
    public function json(array|object $donnees, int $statut = 200): self
    {
        $this->appliquerStatut($statut)->typeContenu('application/json; charset=utf-8');
        $this->flushHeaders();
        echo json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->envoyee = true;
        return $this;
    }

    /**
     * Réponse HTML (contenu brut).
     */
    public function html(string $contenu, int $statut = 200): self
    {
        $this->appliquerStatut($statut)->typeContenu('text/html; charset=utf-8');
        $this->flushHeaders();
        echo $contenu;
        $this->envoyee = true;
        return $this;
    }

    /**
     * Réponse texte brut.
     */
    public function texte(string $contenu, int $statut = 200): self
    {
        $this->appliquerStatut($statut)->typeContenu('text/plain; charset=utf-8');
        $this->flushHeaders();
        echo $contenu;
        $this->envoyee = true;
        return $this;
    }

    /**
     * Prépare une réponse JSON sans écrire sur la sortie (émise par envoyer()).
     *
     * @param array<int|string, mixed>|object $donnees
     */
    public function preparerJson(array|object $donnees, int $statut = 200): self
    {
        $this->appliquerStatut($statut)->typeContenu('application/json; charset=utf-8');
        $this->contenuTampon = (string) json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $this;
    }

    /**
     * Prépare une réponse HTML sans écrire sur la sortie.
     */
    public function preparerHtml(string $contenu, int $statut = 200): self
    {
        $this->appliquerStatut($statut)->typeContenu('text/html; charset=utf-8');
        $this->contenuTampon = $contenu;
        return $this;
    }

    /**
     * Prépare une réponse texte sans écrire sur la sortie.
     */
    public function preparerTexte(string $contenu, int $statut = 200): self
    {
        $this->appliquerStatut($statut)->typeContenu('text/plain; charset=utf-8');
        $this->contenuTampon = $contenu;
        return $this;
    }

    /**
     * Émet la réponse en tampon (middlewares). Sans contenu tampon, ne fait rien.
     */
    public function envoyer(): self
    {
        if ($this->contenuTampon !== null && !$this->envoyee) {
            $this->flushHeaders();
            echo $this->contenuTampon;
            $this->contenuTampon = null;
            $this->envoyee = true;
        }
        return $this;
    }

    /**
     * Redirection HTTP (302 par défaut, 301 pour un déplacement permanent).
     *
     * En mode worker, lève ArretRequete ; sinon termine le script (exit).
     */
    public function rediriger(string $url, int $statut = 302): self
    {
        $this->statut($statut);
        $this->flushHeaders();
        header('Location: ' . $url);
        if (defined('MABDJULU_WORKER') && constant('MABDJULU_WORKER') === true) {
            throw new \App\Perso\ArretRequete();
        }
        exit(1);
    }

    /**
     * Force le téléchargement d'un fichier.
     */
    public function telecharger(string $cheminFichier, ?string $nomFichier = null): self
    {
        $nom = $nomFichier ?? basename($cheminFichier);
        $this->statut(200)
            ->enTete('Content-Description', 'File Transfert')
            ->typeContenu('application/octet-stream')
            ->enTete('Content-Disposition', 'attachment; filename="' . $nom . '"')
            ->enTete('Content-Length', (string) filesize($cheminFichier));
        $this->flushHeaders();
        readfile($cheminFichier);
        $this->envoyee = true;
        return $this;
    }

    /**
     * Raison associée à un code de statut HTTP.
     */
    public function raisonStatut(int $code): string
    {
        return self::CODES[$code] ?? 'Unknown';
    }

    public function envoyee(): bool
    {
        return $this->envoyee;
    }

    /**
     * Contenu tamponné (preparerHtml/preparerJson/preparerTexte), ou null.
     */
    public function contenu(): ?string
    {
        return $this->contenuTampon;
    }

    /**
     * En-têtes mémorisés (nom => valeur), pour introspection.
     *
     * @return array<string, string>
     */
    public function enTetetes(): array
    {
        return $this->enTetetes;
    }
}
