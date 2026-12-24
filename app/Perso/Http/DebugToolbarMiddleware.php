<?php

declare(strict_types=1);

namespace App\Perso\Http;

/**
 * Middleware de déboggage — injecte la barre de déboggage CI4 en fin de réponse.
 *
 * - Visible uniquement pour le rôle programmeur en mode dev.
 * - Le programmeur peut basculer prod/dev via le toggle (session dev_mode).
 * - Les utilisateurs normaux ne voient jamais le toolbar.
 *
 * Utilise l'output buffering pour injecter le HTML du toolbar
 * proprement avant l'envoi au navigateur.
 */
class DebugToolbarMiddleware implements MiddlewareInterface
{
    public function handle(RequetePerso $requete, ReponsePerso $reponse, callable $next): void
    {
        // Route toggle : basculer le mode dev
        $this->checkToggleRoute($requete);

        // Le mode debug est réservé au rôle programmeur ET à une session
        // explicitement basculée. Aucune collecte n'a lieu autrement (y compris
        // en production), ce qui évite un coût et une exposition inutiles.
        $debugActif = function_exists('role')
            && \role() === 'programmeur'
            && function_exists('getSess')
            && (bool) (\getSess('dev_mode') ?? false);

        if ($debugActif) {
            PerformanceCollector::mark('middleware_start');
        }

        // L'output buffering est conservé pour pouvoir injecter la barre et
        // envoyer les headers après le contrôleur sans avertissement PHP.
        ob_start();

        // Exécuter le reste de la chaîne (middlewares + contrôleur)
        $next();

        // Récupérer le contenu produit
        $contenu = (string) ob_get_clean();

        // Injecter la barre uniquement en mode dev, jamais sur un fragment htmx
        $estHtmx = !empty($_SERVER['HTTP_HX_REQUEST']);
        if ($debugActif && !$estHtmx) {
            $toolbar = DebugToolbar::collect();
            $toolbarHtml = $toolbar->render();
            if ($toolbarHtml !== '') {
                $contenu = $this->injectAvantBodyClose($contenu, $toolbarHtml);
            }
        }

        // Envoyer les headers bufferisés AVANT le contenu HTML
        $reponse->flushHeaders();

        // Envoyer le contenu final
        echo $contenu;
    }

    /**
     * Vérifie si la route est le toggle dev_mode.
     */
    private function checkToggleRoute(RequetePerso $requete): void
    {
        $uri = $requete->chemin();

        // Route /debug/json : export JSON (programmeur en mode dev uniquement)
        if ($uri === '/debug/json') {
            $role = \role();
            $devMode = (bool) (\getSess('dev_mode') ?? false);
            if ($role === 'programmeur' && $devMode) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(JsonExporterCollector::export(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            } else {
                http_response_code(403);
                echo json_encode(['error' => 'Accès refusé — mode dev requis']);
            }
            \terminerRequete();
        }

        // Route toggle : basculer le mode dev (programmeur uniquement)
        if ($uri === '/debug/toggle-dev-mode') {
            if (function_exists('role') && \role() === 'programmeur') {
                DebugToolbar::toggleDevMode();
            }

            // On ne redirige vers le Referer que s'il est de même origine :
            // sinon un site tiers pourrait transformer ce lien en open redirect.
            $referer = $requete->enTete('Referer', '');
            $hoteReferer = $referer !== null ? parse_url($referer, PHP_URL_HOST) : null;
            $hoteAttendu = parse_url((string) env('APP_URL', ''), PHP_URL_HOST)
                ?: ($_SERVER['HTTP_HOST'] ?? '');
            $cible = (
                is_string($hoteReferer)
                && is_string($hoteAttendu)
                && $hoteAttendu !== ''
                && strcasecmp($hoteReferer, $hoteAttendu) === 0
            ) ? $referer : '/';

            header('Location: ' . $cible);
            \terminerRequete();
        }
    }

    /**
     * Injecte le HTML du toolbar juste avant </body>.
     */
    private function injectAvantBodyClose(string $contenu, string $toolbarHtml): string
    {
        // Injecter avant </body> (insensible à la casse)
        if (preg_match('/<\/body>/i', $contenu)) {
            return preg_replace('/<\/body>/i', $toolbarHtml . "\n</body>", $contenu, 1) ?? $contenu;
        }
        // Fallback : ajouter à la fin
        return $contenu . "\n" . $toolbarHtml;
    }
}
