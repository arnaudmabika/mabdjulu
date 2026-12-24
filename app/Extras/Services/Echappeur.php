<?php

declare(strict_types=1);

namespace App\Extras\Services;

/**
 * Échappement HTML (étage « services »).
 *
 * Toute la logique de escape()/secure()/sure()/echappe() vit ici ; les
 * fonctions globales de app/Perso/Communs.php ne sont plus que des façades
 * d'une ligne, conservées pour la compatibilité des appels existants.
 */
final class Echappeur
{
    /**
     * Échappe une valeur destinée à du texte ou à un attribut HTML.
     *
     * Aucune balise n'est conservée : pour afficher du HTML riche, utiliser
     * une fonction dédiée et valider la source. ENT_QUOTES protège les
     * attributs, ENT_SUBSTITUTE remplace les octets invalides par U+FFFD.
     */
    public function echapper(mixed $donnees = ''): mixed
    {
        $options = ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5;

        if (is_array($donnees) || is_object($donnees)) {
            $tableau = [];
            $valeurs = is_array($donnees) ? $donnees : get_object_vars($donnees);
            foreach ($valeurs as $clef => $valeur) {
                $tableau[$clef] = is_scalar($valeur) || $valeur === null
                    ? htmlspecialchars((string) $valeur, $options, 'UTF-8')
                    : $valeur;
            }
            return $tableau;
        }

        if (!is_scalar($donnees) && $donnees !== null) {
            return '';
        }

        return htmlspecialchars((string) $donnees, $options, 'UTF-8');
    }

    /**
     * Alias historique de echapper().
     */
    public function securiser(mixed $donnees = ''): mixed
    {
        return $this->echapper($donnees);
    }

    /**
     * Applique une chaîne de fonctions de nettoyage à une valeur.
     *
     * Seules les fonctions de la liste blanche sont autorisées : accepter
     * n'importe quel nom de fonction PHP (system, exec…) revenait à une
     * exécution de code arbitraire.
     */
    public function nettoyer(mixed $variable = '', string $fonctions = ''): mixed
    {
        $autorisees = [
            'trim', 'ltrim', 'rtrim', 'strip_tags', 'htmlspecialchars',
            'htmlentities', 'htmlspecialchars_decode', 'html_entity_decode',
            'ucfirst', 'lcfirst', 'strtolower', 'strtoupper', 'ucwords',
            'urlencode', 'rawurlencode', 'urldecode', 'rawurldecode',
            'addslashes', 'stripslashes', 'nl2br', 'intval', 'floatval',
            'abs', 'number_format',
        ];

        $fonctions = trim($fonctions, '|');
        $pipeline = array_filter(
            array_map('trim', explode('|', $fonctions . '|trim|htmlspecialchars')),
            static fn (string $f): bool => $f !== '' && in_array($f, $autorisees, true)
        );

        foreach (array_reverse(array_unique($pipeline)) as $fonction) {
            $variable = $fonction($variable);
        }

        return $variable;
    }
}
