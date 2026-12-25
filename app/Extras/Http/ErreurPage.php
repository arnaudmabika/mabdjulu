<?php

declare(strict_types=1);

namespace App\Extras\Http;

/**
 * Description d'une page d'erreur HTTP.
 *
 * Le message public est toujours neutre ; les détails techniques (classe,
 * méthode, fichier) ne sont affichés qu'en développement. Cela évite de
 * divulguer la structure interne en production et supprime le risque XSS
 * lié au nom de classe présent dans l'URL.
 */
final class ErreurPage
{
    /**
     * @param array<string, string> $contexte
     * @return array{statut: int, titre: string, message: string, details: ?string, debug: bool}
     */
    public static function pour(string $type, array $contexte = []): array
    {
        $debug = self::modeDebug();

        $langue = new \App\Perso\Language();
        [$statut, $titre, $message] = match ($type) {
            'controleur', '404' => [404, $langue->laLang('erreur_page_titre_404'), $langue->laLang('erreur_page_message_404')],
            'methode' => [404, $langue->laLang('erreur_page_titre_404'), $langue->laLang('erreur_page_message_404')],
            'vue', '500' => [500, $langue->laLang('erreur_page_titre_500'), $langue->laLang('erreur_page_message_500')],
            '405' => [405, $langue->laLang('erreur_page_titre_405'), $langue->laLang('erreur_page_message_405')],
            'extension' => [415, $langue->laLang('erreur_page_titre_415'), $langue->laLang('erreur_page_message_415')],
            '403' => [403, $langue->laLang('erreur_page_titre_403'), $langue->laLang('erreur_page_message_403')],
            default => [500, $langue->laLang('erreur'), $langue->laLang('erreur_page_message_defaut')],
        };

        \App\Extras\EventDispatcher::dispatch('http.error', ['type' => $type, 'statut' => $statut, 'contexte' => $contexte]);

        return [
            'statut' => $statut,
            'titre' => $titre,
            'message' => $message,
            'details' => $debug ? self::details($type, $contexte) : null,
            'debug' => $debug,
        ];
    }

    /**
     * @param array<string, string> $contexte
     */
    private static function details(string $type, array $contexte): ?string
    {
        $detail = trim((string) ($contexte['detail'] ?? ''));
        if ($detail !== '') {
            return $detail;
        }

        return match ($type) {
            'controleur' => sprintf(
                'Contrôleur « %s » introuvable%s.',
                $contexte['classe'] ?? '?',
                isset($contexte['fichier']) ? ' (' . $contexte['fichier'] . ')' : ''
            ),
            'methode' => sprintf('Méthode « %s » inexistante.', $contexte['methode'] ?? '?'),
            'vue' => sprintf('Vue « %s » introuvable.', $contexte['vue'] ?? '?'),
            'extension' => 'Extension de fichier non autorisée par la configuration.',
            default => null,
        };
    }

    /**
     * Détails affichés si APP_DEBUG est vrai, ou si APP_ENV=development.
     */
    private static function modeDebug(): bool
    {
        if (defined('APP_DEBUG')) {
            return filter_var(APP_DEBUG, FILTER_VALIDATE_BOOL);
        }

        if (function_exists('env')) {
            $valeur = env('APP_DEBUG', null);
            if ($valeur !== null && $valeur !== '') {
                return filter_var($valeur, FILTER_VALIDATE_BOOL);
            }

            return strtolower(trim((string) env('APP_ENV', 'production'))) === 'development';
        }

        return false;
    }
}
