<?php

declare(strict_types=1);

namespace App\Perso\Http;

/**
 * Middleware de cache HTTP — ajoute les en-têtes Cache-Control, ETag et
 * Last-Modified pour optimiser le transfert côté client.
 *
 * Par défaut :
 *   - Routes AJAX/htmx → no-cache (toujours recharger)
 *   - Assets statiques → max-age=3600 (1 heure)
 *   - Pages normales → no-cache, must-revalidate
 *
 * @example
 *   $pipeline->pipe(new CacheHeadersMiddleware());
 */
class CacheHeadersMiddleware implements MiddlewareInterface
{
    /** @var array<string, mixed> Options configurables */
    protected array $options;

    /** @var array<string, string> Cache des ETag calculés (clé = chemin|mtime|taille) */
    private array $etags = [];

    /**
     * @param array<string, mixed> $options
     */
    public function __construct(array $options = [])
    {
        $this->options = array_merge([
            'max_age'          => 3600,      // Durée max du cache (secondes)
            'private'          => true,      // Cache privé (pas CDN)
            'must_revalidate'  => true,      // Doit re-valider avec le serveur
            'stale_while_revalidate' => 60,  // Secondes de stale tolérées
        ], $options);
    }

    public function handle(RequetePerso $requete, ReponsePerso $reponse, callable $next): void
    {
        $next();

        // Ne pas ajouter de headers de cache pour les requêtes POST/PUT/PATCH/DELETE
        if ($requete->methode() !== 'GET') {
            return;
        }

        // Routes AJAX/htmx : toujours no-cache
        if ($requete->estHtmx() || $requete->estAjax()) {
            $reponse->enTete('Cache-Control', 'no-cache, no-store, must-revalidate');
            $reponse->enTete('Pragma', 'no-cache');
            $reponse->enTete('Expires', '0');
            return;
        }

        // Assets statiques (CSS, JS, images, fonts)
        $uri = $requete->chemin();
        if (preg_match('/\\.(css|js|png|jpe?g|gif|svg|ico|woff2?|ttf|eot|map)(\\?|$)/i', $uri)) {
            $maxAge = $this->options['max_age'];
            $reponse->enTete('Cache-Control', "public, max-age={$maxAge}, immutable");
            $this->ajouterETag($reponse, $uri);
            $this->ajouterLastModified($reponse);
            return;
        }

        // Pages normales : pas de cache navigateur, revalidation obligatoire
        $directives = ['no-cache'];
        if ($this->options['must_revalidate']) {
            $directives[] = 'must-revalidate';
        }
        if ($this->options['private']) {
            $directives[] = 'private';
        }
        $stale = $this->options['stale_while_revalidate'];
        if ($stale > 0) {
            $directives[] = "stale-while-revalidate={$stale}";
        }

        $reponse->enTete('Cache-Control', implode(', ', $directives));
        $reponse->enTete('Pragma', 'no-cache');
    }

    /**
     * Génère et ajoute un ETag basé sur le fichier source + sa date de
     * modification.
     *
     * L'ancienne version recalcule un MD5 du fichier complet à chaque requête
     * d'asset (I/O disque + CPU). Un ETag faible mtime-taille suffit pour la
     * revalidation conditionnelle, et le résultat est mémorisé par fichier
     * pour la durée du processus.
     */
    private function ajouterETag(ReponsePerso $reponse, string $uri): void
    {
        $filePath = dirname(__DIR__, 3) . '/public' . (string) parse_url($uri, PHP_URL_PATH);
        $stat = is_file($filePath) ? @stat($filePath) : false;
        if ($stat === false) {
            return;
        }

        $cacheKey = $filePath . '|' . $stat['mtime'] . '|' . $stat['size'];
        if (!isset($this->etags[$cacheKey])) {
            $this->etags[$cacheKey] = substr(sha1($cacheKey), 0, 20);
        }

        $reponse->enTete('ETag', 'W/"' . $this->etags[$cacheKey] . '"');
    }

    /**
     * Ajoute Last-Modified basé sur la date de modification du fichier.
     */
    private function ajouterLastModified(ReponsePerso $reponse): void
    {
        // Utilise la date de démarrage de la requête comme fallback
        $ts = $_SERVER['REQUEST_TIME'] ?? time();
        $reponse->enTete('Last-Modified', gmdate('D, d M Y H:i:s', $ts) . ' GMT');
    }
}
