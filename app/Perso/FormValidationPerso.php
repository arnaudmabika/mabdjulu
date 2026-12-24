<?php

declare(strict_types=1);

namespace App\Perso;

use Exception;
use PDOException;
use PDO;
use DateTime;

/**
 * Validation des formulaires (hérite de FormCreationPerso).
 */
class FormValidationPerso extends FormCreationPerso
{
    protected string $langue = 'fr';
    protected ?string $ERREUR = null;
    protected ?string $version_name = null;

    /**Traduit un message de validation via AppLanguage (langue de session).*/
    protected function traduire(string $cle, mixed ...$parametres): string
    {
        /** @var Language $langue */
        $langue = service(Language::class);
        return $langue->laLang($cle, null, ...$parametres);
    }

    /**
     * Valide un champ et retourne un résultat typé.
     */
    public function valider(string $tag_name, string $fonctions = 'trim', string $action_envoi = 'POST'): \App\Extras\Services\ValidationResult
    {
        try {
            $valeur = $this->input($tag_name, $fonctions, $action_envoi);
        } catch (Exception $e) {
            return new \App\Extras\Services\ValidationResult([], [$tag_name => $e->getMessage()]);
        }

        if (is_string($valeur) && str_starts_with($valeur, 'ERREUR|')) {
            $parties = explode('|', $valeur);
            $message = $parties[1] ?? $valeur;
            return new \App\Extras\Services\ValidationResult([], [$tag_name => $message]);
        }

        return new \App\Extras\Services\ValidationResult([$tag_name => $valeur], []);
    }

    /**
     * Valide plusieurs champs d'un formulaire en une fois.
     *
     * @param array<string, string> $regles Nom du champ => règles.
     */
    public function validerFormulaire(array $regles, string $action_envoi = 'POST'): \App\Extras\Services\ValidationResult
    {
        $valeurs = [];
        $erreurs = [];
        foreach ($regles as $champ => $fonctions) {
            $resultat = $this->valider((string) $champ, (string) $fonctions, $action_envoi);
            $valeurs = array_merge($valeurs, $resultat->valeurs());
            $erreurs = array_merge($erreurs, $resultat->erreurs());
        }
        return new \App\Extras\Services\ValidationResult($valeurs, $erreurs);
    }

    /**
     * Validation générique d'un champ.
     *
     * @param string $tag_name   Nom du champ.
     * @param string $fonctions  Liste de fonctions séparées par |, paramètres avec :.
     * @param string $action_envoi Source des données (POST, GET, SESSION).
     * @return mixed Valeur validée ou message d'erreur.
     * @throws Exception
     */
    public function input(string $tag_name, string $fonctions = "trim", string $action_envoi = 'POST'): mixed
    {
        $field_id = $tag_name;
        $action_env = $this->actionInterne($action_envoi);

        if (!isset($action_env[$tag_name])) {
            throw new Exception('Notice: Index indéfini "' . $tag_name . '"');
        }

        $value = $action_env[$tag_name];
        $fonctions = trim($fonctions, '|');
        $fonctions = 'trim|' . $fonctions;
        $funcList = str_contains($fonctions, "|") 
                        ? explode("|", $fonctions) 
                        : [$fonctions];
        $funcList = array_unique($funcList);

        try {
            foreach ($funcList as $func) {
                if (str_contains($func, ":")) {
                    [$funcName, $param] = explode(":", $func);
                    $this->applyParametricFunction(
                        $funcName, (int)$param, $value, $field_id
                    );
                } else {
                    $this->applySimpleFunction(
                        $func, $value, $field_id, $action_envoi
                    );
                }
            }
        } catch (Exception $e) {
            return $e->getMessage();
        }

        return $value;
    }

    /**
     * Applique une fonction sans paramètre.
     *
     * @param string $func
     * @param mixed  $value
     * @param string $field_id
     * @param string $action_envoi
     * @throws Exception
     */
    protected function applySimpleFunction(string $func, mixed &$value, string $field_id, string $action_envoi = ''): void
    {
        $trimmed = trim($value);
        switch ($func) {
            case 'trim': $value = trim($value); break;
            case 'strip_tags':
                $value = strip_tags($value, '<p><a><br><b><i><strong><em><ul><ol><li><h1><h2><h3><h4><h5><h6><span><div><blockquote><code><marq><pre>');
                break;
            case 'htmlspecialchars': $value = htmlspecialchars($value); break;
            case 'htmlentities': $value = htmlentities($value); break;
            case 'htmlspecialchars_decode': $value = htmlspecialchars_decode($value); break;
            case 'html_entity_decode': $value = html_entity_decode($value); break;
            case 'numeric':
            case 'number':
            case 'nombre':
                if (!is_numeric($trimmed)) {
                    throw new Exception("ERREUR|" . $this->traduire('validation_numerique') . "|{$field_id}");
                }
                $value = (int)$value;
                break;
            case 'email':
                $email = mb_strtolower($value);
                if (!preg_match('/^[-._a-z0-9]{3,64}@[-._a-z0-9]{2,64}\.[a-z]{2,4}$/i', $email) || $email !== $value) {
                    throw new Exception("ERREUR|" . $this->traduire('validation_email_invalide') . "|{$field_id}");
                }
                $value = $email;
                break;
            case 'phone':
                $phone = str_replace(['.', '-', '/', '_', ' '], '', $value);
                if (!is_numeric($phone)) {
                    throw new Exception("ERREUR|" . $this->traduire('validation_telephone_invalide') . "|{$field_id}");
                }
                $value = str_replace([',', ';', ':', '-', '--', '/', '_', ' '], '.', $value);
                break;
            case 'date_fr':
                $value = $this->validDate($field_id, true, $action_envoi);
                break;
            case 'date_en':
            case 'date_us':
            case 'date':
                $value = $this->validDate($field_id, false, $action_envoi);
                break;
            case 'password':
            case 'ctype_graph':
                if (!ctype_graph($trimmed)) {
                    throw new Exception("ERREUR|" . $this->traduire('validation_caracteres_imprimables') . "|{$field_id}");
                }
                break;
            case 'ctype_alpha':
            case 'alpha':
                if (!ctype_alpha($trimmed)) {
                    throw new Exception("ERREUR|" . $this->traduire('validation_alpha') . "|{$field_id}");
                }
                break;
            case 'alphanum':
            case 'ctype_alnum':
                if (!ctype_alnum($trimmed)) {
                    throw new Exception("ERREUR|" . $this->traduire('validation_alphanum') . "|{$field_id}");
                }
                break;
            case 'float':
            case 'decimal':
            case 'decimale':
                if (!preg_match('/^([1-9]{1,}|[0-91-9]{1,}\.[0-9]{1,2})$/', $value)) {
                    throw new Exception("ERREUR|" . $this->traduire('validation_decimal') . "|{$field_id}");
                }
                break;
            case 'strtolower':
            case 'mb_strtolower': $value = mb_strtolower($value); break;
            case 'strtoupper':
            case 'mb_strtoupper': $value = mb_strtoupper($value); break;
            case 'lcfirst': $value = lcfirst($value); break;
            case 'ucfirst': $value = ucfirst($value); break;
            case 'ucwords': $value = ucwords($value); break;
            case 'required':
            case 'require':
                if ($trimmed === '') {
                    throw new Exception("ERREUR|" . $this->traduire('validation_requis') . "|{$field_id}");
                }
                break;
        }
    }

    /**
     * Applique une fonction paramétrée.
     *
     * @param string $func
     * @param int    $param
     * @param mixed  $value
     * @param string $field_id
     * @throws Exception
     */
    protected function applyParametricFunction(string $func, int $param, mixed &$value, string $field_id): void
    {
        switch ($func) {
            case 'min_length':
                if (mb_strlen((string)$value) < $param) {
                    throw new Exception("ERREUR|" . $this->traduire('validation_min_caracteres', $param) . "|{$field_id}");
                }
                break;
            case 'max_length':
                if (mb_strlen((string)$value) > $param) {
                    throw new Exception("ERREUR|" . $this->traduire('validation_max_caracteres', $param) . "|{$field_id}");
                }
                break;
            case 'min':
                if ((int)$value < $param) {
                    throw new Exception("ERREUR|" . $this->traduire('validation_min_valeur', $param) . "|{$field_id}");
                }
                break;
            case 'max':
                if ((int)$value > $param) {
                    throw new Exception("ERREUR|" . $this->traduire('validation_max_valeur', $param) . "|{$field_id}");
                }
                break;
        }
    }

    // Méthodes raccourcis

    public function defaut(string $tag_name, string $fonctions = "trim|strip_tags|htmlspecialchars|min_length:3", string $action_envoi = 'POST'): mixed
    {
        return $this->input($tag_name, $fonctions, $action_envoi);
    }

    public function text(string $tag_name, string $fonctions = "trim|strip_tags|htmlspecialchars", string $action_envoi = 'POST'): mixed
    {
        return $this->input($tag_name, $fonctions, $action_envoi);
    }

    public function texte(string $tag_name, string $fonctions = "trim|strip_tags|htmlspecialchars", string $action_envoi = 'POST'): mixed
    {
        return $this->text($tag_name, $fonctions, $action_envoi);
    }

    public function required(string $tag_name, string $fonctions = "trim|required|strip_tags|htmlspecialchars", string $action_envoi = 'POST'): mixed
    {
        return $this->input($tag_name, $fonctions, $action_envoi);
    }

    public function hidden(string $tag_name, string $fonctions = "trim|strip_tags|htmlspecialchars", string $action_envoi = 'POST'): mixed
    {
        return $this->input($tag_name, $fonctions, $action_envoi);
    }

    public function password(string $tag_name, string $fonctions = "trim|password", string $action_envoi = 'POST'): mixed
    {
        return $this->input($tag_name, $fonctions, $action_envoi);
    }

    public function select(string $tag_name, string $fonctions = "trim|strip_tags|htmlspecialchars", string $action_envoi = 'POST'): mixed
    {
        return $this->input($tag_name, $fonctions, $action_envoi);
    }

    public function numeric(string $tag_name, string $fonctions = "trim|numeric|min:0", string $action_envoi = 'POST'): mixed
    {
        return $this->input($tag_name, $fonctions, $action_envoi);
    }

    public function radio(string $tag_name, string $fonctions = "trim|htmlspecialchars", string $action_envoi = 'POST'): mixed
    {
        return $this->input($tag_name, $fonctions, $action_envoi);
    }

    // Validation date

    /**
     * Valide une date.
     *
     * @param string $nomdate
     * @param bool   $bool_format true = jj-mm-aaaa, false = aaaa-mm-jj
     * @param string $action_envoi
     * @return string
     */
    public function validDate(string $nomdate, bool $bool_format = true, string $action_envoi = 'POST'): string
    {
        $field_id = $nomdate;
        $action_env = $this->actionInterne($action_envoi);

        if ($action_env === false || empty($action_env[$nomdate]) || empty($nomdate)) {
            $msg = $this->traduire('validation_date_vide');
            return "ERREUR|{$msg}|{$field_id}";
        }

        $nomdate = trim($action_env[$nomdate]);
        $nomdate = str_replace(' ', '', $nomdate);
        $nomdate = substr($nomdate, 0, 10);
        $date_chaine = preg_replace('/[^0-9\/]/', '/', $nomdate);

        if (empty($date_chaine)) {
            $msg = $this->traduire('validation_date_invalide');
            return "ERREUR|{$msg}|{$field_id}";
        }

        $date_decomposee = explode("/", $date_chaine);
        if (count($date_decomposee) !== 3) {
            $msg = $this->traduire('validation_date_invalide');
            return "ERREUR|{$msg}|{$field_id}";
        }

        [$jour, $mois, $annee] = $date_decomposee;
        $lenJour = strlen($jour);
        $lenMois = strlen($mois);
        $lenAnnee = strlen($annee);

        // Détection automatique du format
        if ($lenJour === 2 && $lenAnnee === 4) {
            // format jj/mm/aaaa
        } elseif ($lenJour === 4 && $lenAnnee === 2) {
            // format aaaa/mm/jj
            [$annee, $mois, $jour] = [$jour, $mois, $annee];
        } else {
            $msg = $this->traduire('validation_date_inconnue', $nomdate);
            return "ERREUR|{$msg}|{$field_id}";
        }

        if (!is_numeric($jour) || !is_numeric($mois) || !is_numeric($annee)) {
            $msg = $this->traduire('validation_date_non_numerique', $nomdate);
            return "ERREUR|{$msg}|{$field_id}";
        }

        $jour = (int)$jour;
        $mois = (int)$mois;
        $annee = (int)$annee;

        if ($mois < 1 || $mois > 12) {
            $msg = $this->traduire('validation_mois_inconnu', $mois);
            return "ERREUR|{$msg}|{$field_id}";
        }

        if ($jour < 1 || $jour > 31) {
            $msg = $this->traduire('validation_date_inconnue', $nomdate);
            return "ERREUR|{$msg}|{$field_id}";
        }

        // Vérification spécifique par mois
        $joursParMois = [31, 29, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        if ($jour > $joursParMois[$mois - 1]) {
            $msg = $this->traduire('validation_date_inconnue', $nomdate);
            return "ERREUR|{$msg}|{$field_id}";
        }

        if ($mois == 2 && $jour > 28) {
            $isBissextile = ($annee % 4 == 0 && ($annee % 100 != 0 || $annee % 400 == 0));
            if (!$isBissextile || $jour > 29) {
                $msg = $this->traduire('validation_date_inconnue', $nomdate);
                return "ERREUR|{$msg}|{$field_id}";
            }
        }

        return $bool_format ? sprintf("%02d-%02d-%04d", $jour, $mois, $annee) : sprintf("%04d-%02d-%02d", $annee, $mois, $jour);
    }

    public function date(string $tag_name, string $fonctions = "trim|htmlspecialchars|date_us", string $action_envoi = 'POST'): mixed
    {
        return $this->input($tag_name, $fonctions, $action_envoi);
    }

    public function date_us(string $tag_name, string $fonctions = "trim|htmlspecialchars|date_us", string $action_envoi = 'POST'): mixed
    {
        return $this->input($tag_name, $fonctions, $action_envoi);
    }

    public function date_fr(string $tag_name, string $fonctions = "trim|htmlspecialchars|date_fr", string $action_envoi = 'POST'): mixed
    {
        return $this->input($tag_name, $fonctions, $action_envoi);
    }

    public function email(string $tag_name, string $fonctions = "trim|email", string $action_envoi = 'POST'): mixed
    {
        return $this->input($tag_name, $fonctions, $action_envoi);
    }

    // Validation fichier image

    public function validPhoto(string $nomphoto, string $identifiant_form, ?string $categorie = 'eleves'): string
    {
        if (empty($_FILES[$nomphoto]['tmp_name'])) {
            return 'defaut.png';
        }

        $image_info = getimagesize($_FILES[$nomphoto]['tmp_name']);
        if ($image_info === false) {
            unlink($_FILES[$nomphoto]['tmp_name']);
            throw new Exception($this->traduire('validation_photo_pas_image'));
        }

        if (!in_array($image_info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG])) {
            unlink($_FILES[$nomphoto]['tmp_name']);
            throw new Exception($this->traduire('validation_photo_format'));
        }

        $destination = 'assets/photos/' . $categorie;
        $extension = $image_info[2] === IMAGETYPE_JPEG ? 'jpg' : 'png';
        $file_upload = ($identifiant_form ?: uniqid()) . '.' . $extension;

        if (!move_uploaded_file($_FILES[$nomphoto]['tmp_name'], $destination . '/' . $file_upload)) {
            throw new Exception($this->traduire('validation_photo_enregistrement'));
        }

        return $file_upload;
    }

    // Validation téléphone

    public function phone(string $tag_name, string $fonctions = "trim", string $action_envoi = 'POST'): mixed
    {
        return $this->input($tag_name, $fonctions, $action_envoi);
    }

    public function validPhone2(string $nomphone, bool $bool_erreur = false, string $action_envoi = 'POST', ?string $details = null): string
    {
        $details = defined('CONFIG_DETAILS') && CONFIG_DETAILS ? "($nomphone)" : '';
        $action_env = $this->actionInterne($action_envoi);
        $nomphone = $action_env === false ? trim($nomphone) : trim($action_env[$nomphone]);

        if (!str_contains($nomphone, '.')) {
            $msg = $this->traduire('validation_telephone_format');
            return $this->handleError($msg . $details, $nomphone, $bool_erreur);
        }

        $num_parts = explode('.', $nomphone);
        if (count($num_parts) !== 4 || strlen($nomphone) !== 12) {
            $msg = $this->traduire('validation_telephone_9chiffres');
            return $this->handleError($msg, $nomphone, $bool_erreur);
        }

        if (!in_array($num_parts[0], ['011', '062', '074', '065', '066', '077'])) {
            $msg = $this->traduire('validation_telephone_prefixes');
            return $this->handleError($msg . $details, $nomphone, $bool_erreur);
        }

        foreach (array_slice($num_parts, 1) as $part) {
            if (!is_numeric($part)) {
                $msg = $this->traduire('validation_telephone_numerique');
                return $this->handleError($msg . $details, $nomphone, $bool_erreur);
            }
        }

        return $nomphone;
    }

    public function textearea(string $tag_name, string $fonctions = "trim|strip_tags|nl2br", string $action_envoi = 'POST'): mixed
    {
        return $this->input($tag_name, $fonctions, $action_envoi);
    }

    // Méthodes internes

    /**
     * @return array<string, mixed>|false
     */
    protected function actionInterne(string $action_envoi = 'POST'): array|false
    {
        return match (strtolower($action_envoi)) {
            'post' => $_POST,
            'get' => $_GET,
            'session' => $_SESSION,
            'vide', 'aucun', 'transforme', '' => false,
            default => $_POST,
        };
    }

    protected function language(): string
    {
        // Clé unique « lang » (voir Language::langueCourante()) ; les
        // anciennes clés restent lues pendant la transition.
        $this->langue = Language::langueCourante();
        return $this->langue;
    }

    protected function erreurInterne(string $chaine, string $nominput, string $langue = 'fr'): string
    {
        $titre_supprimer = $this->traduire('validation_supprimer_message');
        $trad = [
            'fr' => [$titre_supprimer, 'Info!<i class="icon-warning-sign"></i>'],
            'en' => [$titre_supprimer, 'Info!<i class="icon-warning-sign"></i>']
        ];

        return sprintf(
            '<div class="alert-danger alert-dismissable center" style="margin-top:-10px;margin-bottom:-50px;border:1px solid #ffa0e1;background-color:#ffe0e6;color:red;height:35px;font-size:12px;padding-top:7px;border-radius:3px;">
                <button type="button" class="close tooltips" data-dismiss="alert" aria-hidden="TRUE" title="%s" data-placement="top" data-trigger="hover">&times;</button>
                <strong>%s</strong> <strong>%s</strong>
                <style>#%s{border:1px solid #ff2d55;background-color:#ffe0e6;color:red;}</style>
                <img alt="Image colere" style="width:51px;height:21px;margin-top:-7px;" src="%s"/>
            </div>',
            $trad[$langue][0],
            $trad[$langue][1],
            $chaine,
            $nominput,
            (new RouteurPerso())->assets('img/10.gif')
        );
    }

    private function handleError(string $message, string $value, bool $show_error): string
    {
        $error = $this->erreurInterne($message, '');
        if ($show_error && !is_numeric($value)) {
            echo '<script>alert(' . json_encode($message, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ');</script>';
        }
        return is_numeric($value) ? $value : $error;
    }

    // Validations globales

    /**
     * @param list<string> $donnees
     */
    public function isEgalite(array $donnees, string $phrase_erreur = 'Mots de passe non identiques!'): bool|string
    {
        if (count($donnees) < 2) {
            $msg = $this->traduire('validation_tableau_min');
            return $msg;
        }

        $first_value = $_POST[$donnees[0]] ?? null;
        foreach ($donnees as $field) {
            if (($_POST[$field] ?? null) !== $first_value) {
                return "ERREUR|$phrase_erreur|$field";
            }
        }
        return true;
    }

    /**
     * @return array{erreur: string, id_erreur: string}|true
     */
    public function isValide(mixed $donnees): array|bool
    {
        if (!is_array($donnees)) {
            $donnees = [$donnees];
        }

        foreach ($donnees as $value) {
            if (is_string($value) && str_contains($value, "|")) {
                $parts = explode("|", $value);
                if (count($parts) >= 2 && $parts[0] === "ERREUR") {
                    return [
                        'erreur' => $parts[1],
                        'id_erreur' => '#' . ($parts[2] ?? '')
                    ];
                }
            }
        }
        return true;
    }

    /**
     * @return array{erreur: string, id_erreur: string}|true
     */
    public function is_valide(mixed $donnees): array|bool
    {
        return $this->isValide($donnees);
    }
}