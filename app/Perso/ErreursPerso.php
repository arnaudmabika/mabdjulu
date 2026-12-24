<?php

declare(strict_types=1);

namespace App\Perso;

use Throwable;
use PDOException;
use Error;

/**
 * Gestion centralisée des erreurs et affichage d'alertes.
 */
class ErreursPerso
{
    protected static string $langue = 'fr';

    /**
     * Motifs d'erreur reconnus : motif regex + clé de traduction (AppLanguage).
     *
     * @var array<int, array{pattern: string, cle: string}>
     */
    private const ERROR_PATTERNS = [
        [
            'pattern' => '/\b(duplicate|unique constraint failed)\b/i',
            'cle' => 'erreur_duplicate',
        ],
        [
            'pattern' => '/\bcannot be null\b/i',
            'cle' => 'erreur_champ_null',
        ],
        // Ajouter d'autres motifs...
    ];

    /** @var array<string, array{class: string, icon: string, style: string}> */
    private const ALERT_CONFIG = [
        'danger' => [
            'class' => 'alert-danger',
            'icon' => 'icon-warning-sign',
            'style' => 'border:1px solid red;background-color:#ffe0e6;color:red;',
        ],
        'success' => [
            'class' => 'alert-success',
            'icon' => 'icon-lightbulb',
            'style' => 'border:1px solid green;background-color:#ffe0e6;color:green;',
        ]
    ];

    /** Traduit une clé AppLanguage selon la langue de session. */
    private static function traduire(string $cle): string
    {
        /** @var Language $langue */
        $langue = service(Language::class);
        return $langue->laLang($cle);
    }

    /**
     * Génère un message d'erreur (HTML + éventuellement JS).
     *
     * @param string      $e          Message d'erreur brut.
     * @param bool        $javascript Ajoute un alert().
     * @param string      $form_id    Sélecteur CSS pour styliser le formulaire.
     * @param string|bool $ajout      Information supplémentaire.
     * @return string
     */
    public static function Erreur(
        string $e,
        bool $javascript = true,
        string $form_id = '#Form_tlcharge',
        string|bool $ajout = false
    ): string {
        $lang = self::language();
        $message = $e;

        foreach (self::ERROR_PATTERNS as $error) {
            if (preg_match($error['pattern'], $e)) {
                $message = self::traduire($error['cle']) . ' | ' . $e;
                break;
            }
        }

        $output = self::genererAlerte('danger', $message, $form_id, $lang);

        if ($javascript) {
            $output .= self::Alerte($message);
        }

        if ($ajout !== false) {
            $output = self::genererAlerte(
                'danger',
                "$message <br>=== $e ===<br>Info+! " . (string)$ajout,
                $form_id,
                $lang
            );
        }

        return $output;
    }

    /**
     * Génère une alerte HTML.
     *
     * @param string $type    'danger' ou 'success'.
     * @param string $message
     * @param string $form_id
     * @param string $lang
     * @return string
     */
    private static function genererAlerte(
        string $type,
        string $message,
        string $form_id,
        string $lang
    ): string {
        $cfg = self::ALERT_CONFIG[$type];
        // $lang est conservé pour signature interne ; le libellé vient d'AppLanguage.
        $title = self::traduire('erreur_supprimer_message');
        $fermer = self::traduire('alerte_fermer');
        $message = htmlspecialchars($message, ENT_QUOTES);
        $formId = htmlspecialchars($form_id, ENT_QUOTES);
        $styleAlerte = htmlspecialchars($cfg['style'], ENT_QUOTES);

        return <<<HTML
        <div class="alert {$cfg['class']} alert-dismissable" role="alert"
             style="margin: 10px 0 0 0; padding: 10px; border-radius: 4px; font-size: 14px; {$styleAlerte}">
            <button type="button" class="close" data-dismiss="alert" aria-label="{$fermer}"
                    style="float: right; border: 0; background: transparent; font-size: 20px; line-height: 1; cursor: pointer; color: inherit;">
                <span aria-hidden="true">&times;</span>
            </button>
            <i class="{$cfg['icon']}"></i>
            <strong>{$message}</strong>
            <style>{$formId}{border:1px solid {$cfg['style']};}</style>
        </div>
        HTML;
    }

    /**
     * Encode une valeur pour insertion sûre dans une chaîne JavaScript,
     * y compris dans un bloc <script> inline (JSON_HEX_TAG neutralise
     * les balises fermantes </script>).
     *
     * @param mixed $value
     * @return string
     */
    private static function jsSafe(mixed $value): string
    {
        return json_encode(
            (string) $value,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        ) ?: '""';
    }

    /**
     * Retourne la langue (session).
     *
     * @return string
     */
    protected static function language(): string
    {
        // Clé unique « lang » (voir Language::langueCourante()) ; les
        // anciennes clés restent lues pendant la transition.
        self::$langue = Language::langueCourante();
        return self::$langue;
    }

    /**
     * Alerte JavaScript.
     *
     * @param string $message
     * @return string
     */
    public static function Alerte(string $message): string
    {
        return "<script>alert(" . self::jsSafe($message) . ");</script>";
    }

    /**
     * Alerte de type danger.
     */
    public static function danger(string $message, string $form_id = '#Form_tlcharge'): string
    {
        return self::genererAlerte('danger', $message, $form_id, self::language());
    }

    /**
     * Alerte de type succès.
     */
    public static function succes(string $message, string $form_id = '#Form_tlcharge'): string
    {
        return self::genererAlerte('success', $message, $form_id, self::language());
    }

    /**
     * Capture une exception/erreur et retourne une alerte.
     *
     * @param Throwable|null $e
     * @param bool           $jumelage
     * @return string|null
     */
    public static function catchError(?Throwable $e, bool $jumelage = true): ?string
    {
        if (!$e) {
            return null;
        }

        $fileInfo = pathinfo($e->getFile());
        $dirnameParts = explode(DIRECTORY_SEPARATOR, $fileInfo['dirname'] ?? '');
        $fichier_ligne = sprintf(
            '%s->%s: Exception ou Erreur à (proximité de) la Ligne: %d',
            ucfirst($fileInfo['filename']),
            ucfirst(end($dirnameParts)),
            $e->getLine()
        );

        $erreur = $jumelage
            ? self::Erreur($e->getMessage(), false, '', $fichier_ligne . ' ' . $e)
            : self::Erreur($e->getMessage(), false) . self::Erreur($fichier_ligne, false);

        // Affichage pour programmeur
        if (\App\Perso\RolesPerso::estProgrammeur()) {
            $erreur = self::genererAlerte(
                'danger',
                nl2br(
                    sprintf(
                        '<br /> === %s ===<br /> Info+! %s<br /> %s',
                        $e->getMessage(),
                        htmlspecialchars($fichier_ligne),
                        (string)$e
                    )
                ),
                '',
                self::language()
            );
            echo $erreur;
        }

        self::saveErrors($e->getMessage(), $fichier_ligne);
        return $erreur;
    }

    /**
     * Enregistre l'erreur dans un fichier log (sérialisé).
     *
     * @param string $message
     * @param string|null $erreurs
     * @param string $form_id
     */
    public static function saveErrors(
        string $message, ?string $erreurs = null, string $form_id = '#Form_tlcharge'
    ): void
    {
        if (!empty($_SESSION['choix_bdd']) && !isset($_POST['Deconnexion'])) {
            $details_log = "\n======= Date: " . date('d-m-Y H:i:s') . " =======\n";
            $fichier_log = DEFAUT_FICHIER_LOGS;
            $message = "{*** " . CONFIG_ETABLISSEMENT . " ***}\n[ " . $message . " ]";
            $erreurs = "\n" . $erreurs;

            // Le fichier de log peut ne pas exister : file_get_contents renvoie
            // false, ce qui ferait planter unserialize() (le gestionnaire
            // d'erreurs ne doit jamais lever d'exception).
            $contenu_log = @file_get_contents($fichier_log);
            $file = ($contenu_log !== false) ? @unserialize($contenu_log, ['allowed_classes' => false]) : false;
            $newEntry = ['details' => $details_log, 'message' => $message, 'fichier' => $erreurs];

            if (!empty($file)) {
                // Vérifie si le message existe déjà
                $exists = false;
                foreach ($file as $entry) {
                    if (isset($entry['message']) && $entry['message'] === $message) {
                        $exists = true;
                        break;
                    }
                }
                if (!$exists) {
                    array_unshift($file, $newEntry);
                }
            } else {
                $file = [$newEntry];
            }

            file_put_contents($fichier_log, serialize($file));
        }
    }
    /** Notifications HTML simples (sans jQuery ni bibliothèque externe). */
    public static function mab_erreur(mixed $message, mixed $titre, string $form_id = '#Form_tlcharge', int $emoji = 10): string
    {
        return self::notificationHtml('danger', $message, $titre, 'erreur_inconnue', 'erreur_titre', $form_id);
    }

    public static function mab_erreur2(mixed $message, mixed $titre, string $form_id = '#Form_tlcharge', int $emoji = 10): void
    {
        echo self::mab_erreur($message, $titre, $form_id, $emoji);
    }

    public static function mab_succes(mixed $message, mixed $titre, int $emoji = 7): void
    {
        echo self::mab_succes2($message, $titre, $emoji);
    }

    public static function mab_succes2(mixed $message, mixed $titre, int $emoji = 7): string
    {
        return self::notificationHtml('success', $message, $titre, 'erreur_inconnue', 'notification_titre');
    }

    private static function notificationHtml(
        string $type,
        mixed $message,
        mixed $titre,
        string $cleMessage,
        string $cleTitre,
        string $formId = ''
    ): string {
        $message = !empty($message) ? (string) $message : self::traduire($cleMessage);
        $titre = !empty($titre) ? (string) $titre : self::traduire($cleTitre);
        $classe = $type === 'success' ? 'alert-success' : 'alert-danger';
        $style = $formId !== '' ? '<style>' . htmlspecialchars($formId, ENT_QUOTES) . '{border:1px solid red;}</style>' : '';
        return '<div class="alert ' . $classe . '" role="alert"><strong>'
            . htmlspecialchars($titre, ENT_QUOTES, 'UTF-8') . '</strong> '
            . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</div>' . $style;
    }
}