<?php

declare(strict_types=1);

namespace App\Perso;

use App\AppLanguage;

/**
 * Traduction des libellés de l'interface.
 *
 * Le dictionnaire vit dans app/AppLanguage.php (zone personnalisable,
 * classe App\AppLanguage::TRADUCTIONS) : cette classe ne contient que la
 * logique de résolution — langue de session, indice de langue, repli.
 *
 * Langue de session : clé unique « lang » (français par défaut, 'en'/'us'
 * pour l'anglais, 'es' pour la 3e langue). Les anciennes clés « laLang » et
 * « lang » restent lues pendant la transition : la première clé valide gagne,
 * et la valeur retenue est réécrite sous la clé unique.
 *
 * Format d'une entrée : 'cle' => [0 => français, 1 => anglais, 2 => 3e langue].
 * La clé est cherchée en minuscules ; une clé inconnue est mémorisée comme
 * [titre, defaut] pour le reste de la requête.
 *
 * Paramètres : laLang('cle', null, $valeur1, $valeur2) remplace « %s » dans
 * la traduction. Les valeurs sont échappées pour le HTML.
 */
class Language implements \App\Extras\Services\TranslatorInterface
{
    /** Clé unique de session portant la langue courante. */
    public const CLE_SESSION = 'lang';

    /** Anciennes clés de session encore lues (transition). */
    private const CLES_LEGACY = ['laLang'];

    /**
     * Dictionnaire chargé au premier accès (AppLanguage::TRADUCTIONS + clés
     * inconnues mémorisées pendant la requête).
     *
     * @var array<string, list<string>>
     */
    protected array $generalite;

    public function __construct()
    {
        $this->generalite = AppLanguage::TRADUCTIONS;
        if (class_exists(\MabDJULU\ModuleKit\Registre::class)) {
            try {
                // Les clés de l'application gardent la priorité en cas de collision.
                $this->generalite += \MabDJULU\ModuleKit\Registre::obtenir()->dictionnaire();
            } catch (\Throwable) {
                // Un module défaillant ne doit pas bloquer l'affichage de l'interface.
            }
        }
    }

    /**
     * Ajoute des traductions (modules, extensions) sans écraser l'existant.
     *
     * @param array<string, list<string>> $entrees
     */
    public function ajouterDictionnaire(array $entrees): void
    {
        foreach ($entrees as $cle => $traductions) {
            $cle = strtolower((string) $cle);
            if (!isset($this->generalite[$cle]) && is_array($traductions)) {
                /** @var list<string> $liste */
                $liste = array_values(array_map(static fn (mixed $v): string => (string) $v, $traductions));
                $this->generalite[$cle] = $liste;
            }
        }
    }

    /**
     * Langue courante : session (« lang », sinon ancienne clé « laLang »),
     * repli « fr ». La valeur retenue est toujours réécrite sous la clé unique.
     */
    public static function langueCourante(): string
    {
        $valeurs = [];
        if (function_exists('getSess')) {
            $valeurs[] = getSess(self::CLE_SESSION);
            foreach (self::CLES_LEGACY as $cle) {
                $valeurs[] = getSess($cle);
            }
        }
        $valeurs[] = $_SESSION[self::CLE_SESSION] ?? null;
        foreach (self::CLES_LEGACY as $cle) {
            $valeurs[] = $_SESSION[$cle] ?? null;
        }

        $lang = 'fr';
        foreach ($valeurs as $valeur) {
            if (is_string($valeur) && $valeur !== '') {
                $candidate = strtolower(trim($valeur));
                $lang = in_array($candidate, AppLanguage::LANGUES, true) ? $candidate : 'fr';
                break;
            }
        }

        if (function_exists('setSess')) {
            setSess(self::CLE_SESSION, $lang);
        } elseif (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION[self::CLE_SESSION] = $lang;
        }

        return $lang;
    }

    /**
     * Entrées du dictionnaire, pour inspection (tests, débogage).
     *
     * @return array<string, list<string>>
     */
    public function dictionnaire(): array
    {
        return $this->generalite;
    }

    /**
     * Résout un titre vers ses traductions.
     *
     * @return list<string>
     */
    protected function tabLang(string $titre, ?string $defaut = null): array
    {
        $titre = htmlspecialchars($titre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $defaut = $defaut === null ? $titre : htmlspecialchars($defaut, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $titre_mini = mb_strtolower($titre);

        if (isset($this->generalite[$titre_mini])) {
            return $this->generalite[$titre_mini];
        }

        return $this->generalite[$titre_mini] = [$titre, $defaut];
    }

    /**
     * Traduit un libellé selon la langue de session.
     *
     * Les arguments supplémentaires remplacent « %s » dans la traduction,
     * dans l'ordre. Sans « %s » dans la traduction, ils sont ignorés.
     *
     * @param mixed ...$parametres Valeurs à insérer dans la traduction.
     */
    public function laLang(string $titre, ?string $defaut = null, mixed ...$parametres): string
    {
        $lang = self::langueCourante();

        $trad = match ($lang) {
            'en', 'us' => 1,
            'es' => 2,
            default => 0,
        };

        $traductions = $this->tabLang($titre, $defaut);
        $texte = (string) ($traductions[$trad] ?? $traductions[0]);

        if ($parametres !== [] && str_contains($texte, '%s')) {
            $echappees = array_map(
                static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                $parametres
            );
            $texte = vsprintf(str_replace('%%', "\0", $texte), $echappees);
            $texte = str_replace("\0", '%', $texte);
        }

        return $texte;
    }
}
