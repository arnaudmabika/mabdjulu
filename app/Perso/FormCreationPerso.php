<?php

declare(strict_types=1);

namespace App\Perso;

/**
 * Générateur de formulaires HTML.
 */
class FormCreationPerso
{
    protected string $tag = 'p';
    /** @var array{0: string, 1: int} */
    protected array $placeLibelleDefault = ['haut', 100];

    /**
     * Encapsule un input dans une balise.
     *
     * @param string $input
     * @param string $tag
     * @return string
     */
    public function ajoutTag(string $input, string $tag = 'p'): string
    {
        $this->tag = $tag;
        return "<{$this->tag}>{$input}</{$this->tag}>";
    }

    /**
     * Démarre le formulaire.
     *
     * @param string      $action
     * @param string      $methode
     * @param string|null $legende
     * @param string|null $option
     */
    public function ajoutForm(
        string $action = "",
        string $methode = "POST",
        ?string $legende = "",
        ?string $option = ""
    ): void {
        $methode = match (strtolower($methode)) {
            'get' => 'GET',
            default => 'POST'
        };

        $action = htmlspecialchars($action, ENT_QUOTES, 'UTF-8');
        $legendeSure = $legende === null ? '' : htmlspecialchars($legende, ENT_QUOTES, 'UTF-8');
        $fieldset = $legendeSure === '' ? "" :
            "<fieldset>\n\t<legend>\n\t\t<strong>$legendeSure</strong>\n\t</legend>\n\t";

        $csrf = '';
        if ($methode !== 'GET' && function_exists('session')) {
            $csrf = '<input type="hidden" name="'
                . htmlspecialchars(\App\AppConfigurations::CSRF_FIELD, ENT_QUOTES, 'UTF-8')
                . '" value="' . htmlspecialchars(session()->csrfToken(), ENT_QUOTES, 'UTF-8') . '" />';
        }

        echo "<form action=\"$action\" method=\"$methode\" enctype=\"multipart/form-data\" $option>\n$fieldset$csrf";
    }

    /**
     * Génère un input.
     *
     * @param string        $typeinput
     * @param string|null   $libinput
     * @param string        $nominput
     * @param mixed         $value
     * @param string        $option
     * @param array<string|int> $place_libelle
     * @return string
     */
    protected function ajoutInput(
        string $typeinput,
        ?string $libinput,
        string $nominput,
        mixed $value = null,
        string $option = "",
        array $place_libelle = ['haut', 100]
    ): string {
        if (empty($nominput)) {
            $message = function_exists('laLang')
                ? laLang('form_champ_manquant', null, ucfirst($typeinput))
                : 'Un champ manquant : veuillez renseigner le nom du champ « ' . ucfirst($typeinput) . ' »';
            return '<p><div class="alert alert-block alert-danger alert-dismissable" 
                style="margin-bottom:1px;border:1px solid #ffa0e1;background-color:#ffe0e6;color:red;">
                ' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '
                </div></p>';
        }

        $valueDonnee = $this->getPostedValue($nominput, $value);
        $valeur = $this->sanitizeValue($valueDonnee, $typeinput, $nominput);

        $place_libelle = array_merge($this->placeLibelleDefault, $place_libelle);
        $position = strtolower((string)$place_libelle[0]);
        $width = (int)$place_libelle[1];

        if (empty($libinput)) {
            return "<input type=\"$typeinput\" name=\"$nominput\" id=\"$nominput\" value=\"$valeur\" $option />";
        }

        return match ($position) {
            'bas', 'b' => $this->generateInputWithLabelBelow($typeinput, $nominput, $libinput, $valeur, $option),
            'gauche', 'g' => $this->generateInputWithLabelLeft($typeinput, $nominput, $libinput, $valeur, $option, $width),
            'droit', 'd' => $this->generateInputWithLabelRight($typeinput, $nominput, $libinput, $valeur, $option, $width),
            default => $this->generateInputWithLabelAbove($typeinput, $nominput, $libinput, $valeur, $option)
        };
    }

    protected function getPostedValue(string $name, mixed $default): mixed
    {
        return $_POST[$name] ?? $_GET[$name] ?? $_SESSION[$name] ?? $_FILES[$name]["name"] ?? $default;
    }

    protected function sanitizeValue(mixed $value, string $type, string $name): string
    {
        if ($value === null || $value === '' || $value === false) {
            return '';
        }
        if ($value === true) {
            return $_POST[$name] ?? $_GET[$name] ?? $_SESSION[$name] ?? $_FILES[$name]["name"] ?? '';
        }
        return $type === "file" ? (string)$value : htmlspecialchars((string)$value);
    }

    protected function generateInputWithLabelAbove(string $type, string $name, string $label, string $value, string $option): string
    {
        return "<label for=\"$name\"><b>$label</b></label>\n
            <input type=\"$type\" name=\"$name\" id=\"$name\" value=\"$value\" $option />";
    }

    protected function generateInputWithLabelBelow(string $type, string $name, string $label, string $value, string $option): string
    {
        return "<input type=\"$type\" name=\"$name\" id=\"$name\" value=\"$value\" $option />\n
            <label for=\"$name\"><b>$label</b></label>";
    }

    protected function generateInputWithLabelLeft(string $type, string $name, string $label, string $value, string $option, int $width): string
    {
        return "<label for=\"$name\" style=\"float:left;\"><b>$label</b></label>
            <input type=\"$type\" name=\"$name\" id=\"$name\" value=\"$value\" $option style=\"float:right;width:{$width}%;\" />";
    }

    protected function generateInputWithLabelRight(string $type, string $name, string $label, string $value, string $option, int $width): string
    {
        return "<input type=\"$type\" name=\"$name\" id=\"$name\" value=\"$value\" $option style=\"float:left;width:{$width}%;\" />
            <label for=\"$name\" style=\"float:right;\"><b>$label</b></label>";
    }

    // Méthodes publiques pour chaque type d'input

    /**
     * @param array<int|string, mixed> $place_libelle
     */
    public function ajoutTexte(?string $libtexte, string $nomtexte, mixed $value = null, string $option = "", array $place_libelle = ['haut', 100]): void
    {
        echo $this->ajoutInput('text', $libtexte, $nomtexte, $value, $option, $place_libelle);
    }

    /**
     * @param array<int|string, mixed> $place_libelle
     */
    public function ajoutEmail(?string $libemail, string $nomemail, mixed $value = null, string $option = "", array $place_libelle = ['haut', 100]): void
    {
        $pattern = 'pattern="^[\.\-_a-z0-9]{3,64}@[\.\-_a-z0-9]{2,64}\.[a-z]{2,4}$"';
        echo $this->ajoutInput('email', $libemail, $nomemail, $value, "$pattern $option", $place_libelle);
    }

    /**
     * @param array<int|string, mixed> $place_libelle
     */
    public function ajoutMdp(?string $libmdp, string $nommdp, mixed $value = null, int $minimum = 6, int $maximum = 21, string $option = "", array $place_libelle = ['haut', 100]): void
    {
        $mini = max(6, $minimum);
        $maxi = min(21, $maximum);
        $pattern = "pattern=\"^[a-z0-9A-Z\-_.@]{{$mini},{$maxi}}$\"";
        echo $this->ajoutInput('password', $libmdp, $nommdp, $value, "placeholder=\"a-z0-9A-Z.-_@\" $pattern $option", $place_libelle);
    }

    public function ajoutHidden(string $nomhidden, mixed $value, string $option = ""): void
    {
        $nomEchappe = htmlspecialchars($nomhidden, ENT_QUOTES);
        $valeurEchappee = htmlspecialchars((string) $value, ENT_QUOTES);
        echo "<input type=\"hidden\" name=\"$nomEchappe\" value=\"$valeurEchappee\" id=\"$nomEchappe\" $option />";
    }

    /**
     * @param array<int|string, mixed> $place_libelle
     */
    public function ajoutRadio(?string $libradio, string $nomradio, string $checked, mixed $value = null, string $option = "", array $place_libelle = ['haut', 100]): void
    {
        $checkedAttr = $checked === 'checked' ? 'checked="checked"' : '';
        echo $this->ajoutInput('radio', $libradio, $nomradio, $value, "$checkedAttr $option", $place_libelle);
    }

    /**
     * @param array<int|string, mixed> $place_libelle
     */
    public function ajoutCheckbox(?string $libcheckbox, string $nomcheckbox, string $checked, mixed $value = null, string $option = "", array $place_libelle = ['haut', 100]): void
    {
        $checkedAttr = $checked === 'checked' ? 'checked="checked"' : '';
        echo $this->ajoutInput('checkbox', $libcheckbox, $nomcheckbox, $value, "$checkedAttr $option", $place_libelle);
    }

    public function ajoutPhoto(?string $libfilephoto, string $nomfilephoto, mixed $value = "", string $option = ""): void
    {
        $valueDonnee = $value === true ? ($_FILES[$nomfilephoto]["tmp_name"] ?? "") : $value;
        if (!empty($libfilephoto) && !empty($nomfilephoto)) {
            $libEchappe = htmlspecialchars($libfilephoto, ENT_QUOTES);
            $nomEchappe = htmlspecialchars($nomfilephoto, ENT_QUOTES);
            $valeurEchappee = htmlspecialchars((string) $valueDonnee, ENT_QUOTES);
            echo "<label id=\"$libEchappe\"><b>$libEchappe</b></label>
                <input type=\"file\" id=\"$nomEchappe\" name=\"$nomEchappe\" for=\"$libEchappe\" value=\"$valeurEchappee\" $option /><br />";
        }
    }

    public function ajoutFichier(?string $libfilephoto, string $nomfilephoto, mixed $value = "", string $option = ""): void
    {
        $this->ajoutPhoto($libfilephoto, $nomfilephoto, $value, $option);
    }

    /**
     * @param array<int|string, mixed> $place_libelle
     */
    public function ajoutPhotoProfile(?string $libfilephoto, string $nomfilephoto, mixed $value = null, string $option = "", array $place_libelle = ['haut', 100]): void
    {
        $this->ajoutHidden('MAX_FILE_SIZE', 100000000);
        echo $this->ajoutInput('file', $libfilephoto, $nomfilephoto, $value, $option, $place_libelle);
    }

    /**
     * @param array<int|string, mixed> $place_libelle
     */
    public function ajoutDate(?string $libdate, string $nomdate, mixed $value = null, string $option = "", array $place_libelle = ['haut', 100]): void
    {
        $pattern = 'pattern="(0[1-9]|[12][0-9]|3[01])[- /.](0[1-9]|1[012])[- /.](19|20)[0-9]{2}"';
        echo $this->ajoutInput('date', $libdate, $nomdate, $value, "$pattern placeholder=\" jj-mm-aaaa\" $option", $place_libelle);
    }

    /**
     * @param array<int|string, mixed> $place_libelle
     */
    public function ajoutPhone(?string $libphone, string $nomphone, mixed $value = null, string $option = "", array $place_libelle = ['haut', 100]): void
    {
        $pattern = 'pattern="((0)[167]{1})[0-9]{1}[.][0-9]{2}[.][0-9]{2}[.][0-9]{2}"';
        echo $this->ajoutInput('tel', $libphone, $nomphone, $value, "$pattern placeholder=\" 0XX.XX.XX.XX\" $option", $place_libelle);
    }

    /**
     * @param array<int|string, mixed> $place_libelle
     */
    public function ajoutPhone2(?string $libphone, string $nomphone, mixed $value = null, string $option = "", array $place_libelle = ['haut', 100]): void
    {
        echo $this->ajoutInput('tel', $libphone, $nomphone, $value, $option, $place_libelle);
    }

    /**
     * @param array<int|string, mixed> $place_libelle
     */
    public function ajoutNumerique(?string $libnumerique, string $nomnumerique, mixed $value = null, string $option = "", array $place_libelle = ['haut', 100]): void
    {
        echo $this->ajoutInput('number', $libnumerique, $nomnumerique, $value, $option, $place_libelle);
    }

    /**
     * @param array<int|string, mixed> $place_libelle
     */
    public function ajoutSelect(?string $libselect, string $nomselect, bool $multiple = false, int $size = 5, string $option = "", array $place_libelle = ['haut', 100]): void
    {
        if (empty($nomselect)) {
            $this->showError(function_exists('laLang') ? laLang('form_champ_manquant', null, 'Select') : 'Veuillez renseigner le nom du champ «Select»');
            return;
        }

        $multipleAttr = $multiple ? "multiple=\"multiple\" size=\"$size\"" : '';
        $place_libelle = array_merge($this->placeLibelleDefault, $place_libelle);
        $position = strtolower((string)$place_libelle[0]);
        $width = (int)$place_libelle[1];

        if (!empty($libselect)) {
            match ($position) {
                'bas', 'b' => $this->generateSelectWithLabelBelow($nomselect, $libselect, "$multipleAttr $option"),
                'gauche', 'g' => $this->generateSelectWithLabelLeft($nomselect, $libselect, "$multipleAttr $option", $width),
                'droit', 'd' => $this->generateSelectWithLabelRight($nomselect, $libselect, "$multipleAttr $option", $width),
                default => $this->generateSelectWithLabelAbove($nomselect, $libselect, "$multipleAttr $option")
            };
        } else {
            echo "<select id=\"$nomselect\" name=\"$nomselect\" $multipleAttr $option>";
        }
    }

    protected function showError(string $message): void
    {
        echo '<p><div class="alert alert-block alert-danger fade in" 
            style="margin-bottom:-7px;border:1px solid #ffa0e1;background-color:#ffe0e6;color:red;">
            Un champ manquant: <strong>' . $message . '</strong></div></p>';
    }

    protected function generateSelectWithLabelAbove(string $name, string $label, string $options): void
    {
        echo "<label for=\"$name\"><b>$label</b></label>\n";
        echo "<select id=\"$name\" name=\"$name\" $options>";
    }

    protected function generateSelectWithLabelBelow(string $name, string $label, string $options): void
    {
        echo "<select id=\"$name\" name=\"$name\" $options>";
        echo "\n<label for=\"$name\"><b>$label</b></label>";
    }

    protected function generateSelectWithLabelLeft(string $name, string $label, string $options, int $width): void
    {
        echo "<label for=\"$name\" style=\"float:left;\"><b>$label</b></label>";
        echo "<select id=\"$name\" name=\"$name\" $options style=\"float:right;width:{$width}%;\">";
    }

    protected function generateSelectWithLabelRight(string $name, string $label, string $options, int $width): void
    {
        echo "<select id=\"$name\" name=\"$name\" $options style=\"float:left;width:{$width}%;\">";
        echo "<label for=\"$name\" style=\"float:right;\"><b>$label</b></label>";
    }

    public function ajoutSelectOption(string $valeuroption, string $nomoption, bool $selected = false, bool $option = false): void
    {
        $selectedAttr = $selected ? 'selected="selected"' : '';
        $optionAttr = $option ? 'option="option"' : '';
        $valueEchappee = htmlspecialchars($valeuroption, ENT_QUOTES);
        $nomEchappe = htmlspecialchars($nomoption, ENT_QUOTES);
        echo "<option value=\"$valueEchappee\" $selectedAttr $optionAttr>$nomEchappe</option>\n";
    }

    /**
     * @param array<int|string, mixed> $donnees
     */
    public function ajoutSelectOptionArray(array $donnees, ?string $selected = null, bool $option = false): void
    {
        foreach ($donnees as $valeuroption => $nomoption) {
            $selectedAttr = ($selected === $nomoption) ? 'selected="selected"' : '';
            $optionAttr = $option ? 'option="option"' : '';
            $valueEchappee = htmlspecialchars((string) $valeuroption, ENT_QUOTES);
            $nomEchappe = htmlspecialchars((string) $nomoption, ENT_QUOTES);
            echo "<option value=\"$valueEchappee\" $selectedAttr $optionAttr>$nomEchappe</option>\n";
        }
    }

    public function afficheSelect(): void
    {
        echo "</select></p>";
    }

    /**
     * @param array<int|string, mixed> $donnees
     */
    public function ajoutSelect2(?string $libselect, string $nomselect, array $donnees, string $option, ?string $selected = null): void
    {
        if (empty($nomselect)) {
            $this->showError(function_exists('laLang') ? laLang('form_champ_manquant', null, 'Select') : 'Veuillez renseigner le nom du champ «Select»');
            return;
        }

        $code = empty($libselect) ? "" : "<label for=\"" . htmlspecialchars((string)$nomselect, ENT_QUOTES) . "\"><b>" . htmlspecialchars((string)$libselect, ENT_QUOTES) . "</b></label>\n";
        $code .= "<select id=\"" . htmlspecialchars((string)$nomselect, ENT_QUOTES) . "\" name=\"" . htmlspecialchars((string)$nomselect, ENT_QUOTES) . "\" $option>\n";

        foreach ($donnees as $v => $n) {
            $selectedAttr = ($selected === $n) ? 'selected="selected"' : '';
            $valeurEchappee = htmlspecialchars((string) $v, ENT_QUOTES);
            $nomEchappe = htmlspecialchars((string) $n, ENT_QUOTES);
            $code .= "<option value=\"$valeurEchappee\" $selectedAttr>$nomEchappe</option>\n";
        }

        echo $code .= "</select>";
    }

    /**
     * @param array<int|string, mixed> $donnees
     */
    public function ajoutSelectArray(?string $libselect, string $nomselect, array $donnees, ?string $selected = null, ?string $option = null): void
    {
        $this->ajoutSelect2($libselect, $nomselect, $donnees, $option ?? '', $selected);
    }

    /**
     * @param array<int|string, mixed> $place_libelle
     */
    public function ajoutTextearea(?string $libtextearea, string $nomtextearea, int $colstextearea = 12, int $rowtextearea = 7, mixed $value = null, string $option = "", array $place_libelle = ['haut', 100]): void
    {
        if (empty($nomtextearea)) {
            $this->showError(function_exists('laLang') ? laLang('form_champ_manquant', null, 'Textearea') : 'Veuillez renseigner le nom du champ «Textearea»');
            return;
        }

        $valueDonnee = $this->getPostedValue($nomtextearea, $value);
        $valeur = $this->sanitizeValue($valueDonnee, 'textarea', $nomtextearea);

        $place_libelle = array_merge($this->placeLibelleDefault, $place_libelle);
        $position = strtolower((string)$place_libelle[0]);
        $width = (int)$place_libelle[1];

        if (empty($libtextearea)) {
            echo "<textarea name=\"$nomtextearea\" cols=\"$colstextearea\" rows=\"$rowtextearea\" id=\"$nomtextearea\" $option>$valeur</textarea>";
            return;
        }

        match ($position) {
            'bas', 'b' => $this->generateTextareaWithLabelBelow($nomtextearea, $libtextearea, $colstextearea, $rowtextearea, $valeur, $option),
            'gauche', 'g' => $this->generateTextareaWithLabelLeft($nomtextearea, $libtextearea, $colstextearea, $rowtextearea, $valeur, $option, $width),
            'droit', 'd' => $this->generateTextareaWithLabelRight($nomtextearea, $libtextearea, $colstextearea, $rowtextearea, $valeur, $option, $width),
            default => $this->generateTextareaWithLabelAbove($nomtextearea, $libtextearea, $colstextearea, $rowtextearea, $valeur, $option)
        };
    }

    protected function generateTextareaWithLabelAbove(string $name, string $label, int $cols, int $rows, string $value, string $options): void
    {
        echo "<label for=\"$name\"><b>$label</b></label>\n";
        echo "<textarea name=\"$name\" cols=\"$cols\" rows=\"$rows\" id=\"$name\" $options>$value</textarea>";
    }

    protected function generateTextareaWithLabelBelow(string $name, string $label, int $cols, int $rows, string $value, string $options): void
    {
        echo "<textarea name=\"$name\" cols=\"$cols\" rows=\"$rows\" id=\"$name\" $options>$value</textarea>";
        echo "\n<label for=\"$name\"><b>$label</b></label>";
    }

    protected function generateTextareaWithLabelLeft(string $name, string $label, int $cols, int $rows, string $value, string $options, int $width): void
    {
        echo "<label for=\"$name\" style=\"float:left;\"><b>$label</b></label>";
        echo "<textarea name=\"$name\" cols=\"$cols\" rows=\"$rows\" id=\"$name\" $options style=\"float:right;width:{$width}%;\">$value</textarea>";
    }

    protected function generateTextareaWithLabelRight(string $name, string $label, int $cols, int $rows, string $value, string $options, int $width): void
    {
        echo "<textarea name=\"$name\" cols=\"$cols\" rows=\"$rows\" id=\"$name\" $options style=\"float:left;width:{$width}%;\">$value</textarea>";
        echo "<label for=\"$name\" style=\"float:right;\"><b>$label</b></label>";
    }

    /**
     * @param array<int|string, mixed> $place_libelle
     */
    public function ajoutBouton(string $typebouton, string $nombouton = "", string $valeurbouton = "", string $option = "", array $place_libelle = ['haut', 100]): void
    {
        $nombouton = empty($nombouton) ? 'Mab_Form' : $nombouton;
        $valeurbouton = empty($valeurbouton) ? 'Soumettre' : $valeurbouton;
        $type = strtolower($typebouton);

        if (!in_array($type, ['submit', 'reset'])) {
            $this->showError(function_exists('laLang') ? laLang('form_type_bouton_invalide') : 'Le type de bouton semble incorrect!');
            return;
        }

        echo "<button type=\"$type\" name=\"$nombouton\" value=\"$valeurbouton\" id=\"$nombouton\" $option>$valeurbouton</button>";
    }

    public function ajoutReset(string $libreset = "", string $option = ""): void
    {
        $libreset = empty($libreset) ? 'Annuler' : $libreset;
        echo "<input type=\"reset\" value=\"$libreset\" $option />";
    }

    /**
     * @param array<int|string, mixed> $place_libelle
     */
    public function ajoutSubmit(string $nomsubmit = "", string $valeursubmit = "", string $option = "", array $place_libelle = ['haut', 100]): void
    {
        $nomsubmit = empty($nomsubmit) ? 'Mab_FormCreation' : $nomsubmit;
        $valeursubmit = empty($valeursubmit) ? 'OK' : $valeursubmit;
        echo "<input type=\"submit\" name=\"$nomsubmit\" value=\"$valeursubmit\" id=\"$nomsubmit\" $option />";
    }

    /**
     * @param array<int|string, mixed> $place_libelle
     */
    public function ajoutDeconnexion(string $nomdeconnexion = "", string $valeurdeconnexion = "", string $option = "", array $place_libelle = ['haut', 100]): void
    {
        $nomdeconnexion = empty($nomdeconnexion) ? 'Mab_Deconnexion' : $nomdeconnexion;
        $valeurdeconnexion = empty($valeurdeconnexion) ? 'Deconnexion' : $valeurdeconnexion;
        echo "<input type=\"submit\" name=\"$nomdeconnexion\" value=\"$valeurdeconnexion\" id=\"$nomdeconnexion\" $option />&nbsp;&nbsp;&nbsp;";
    }

    public function ajoutBoutonInput(string $typebouton, string $nombouton, string $valeurbouton, string $option = ""): void
    {
        echo "<input type=\"$typebouton\" name=\"$nombouton\" value=\"$valeurbouton\" id=\"$nombouton\" $option />&nbsp;&nbsp;&nbsp;";
    }

    public function ajoutBoutonImage(string $nombouton, string $sourceimage, string $option = 'class="btn btn-info btn-sm"'): void
    {
        echo "<input type=\"image\" name=\"$nombouton\" src=\"$sourceimage\" id=\"$nombouton\" $option value=\"$nombouton\" />&nbsp;&nbsp;&nbsp;";
    }

    public function affiche_form(bool $legende = false): void
    {
        $this->afficherForm($legende);
    }

    public function afficherForm(bool $legende = false): void
    {
        echo $legende ? "\n</fieldset>\n</form>" : "</form>";
    }

    public function StyleCouleurs(): void
    {
        echo '<style>
            .alert {
                padding: 15px;
                margin-bottom: 20px;
                border: 1px solid transparent;  
            }
            .alert h4 {
                margin-top: 0;
                color: inherit;
            }
            .alert .alert-link {
                font-weight: bold;
            }
            .alert > p,
            .alert > ul {
                margin-bottom: 0;
            }
            .alert > p + p {
                margin-top: 5px;
            }
            .alert-dismissable {
                padding-right: 35px;
            }
            .alert-dismissable .close {
                position: relative;
                top: -2px;
                right: -21px;
                color: inherit;
            }
            .alert-success {
                background-color: #dff8e3;
                border-color: #caf4ca;
                color: #4cd964;
            }
            .alert-success hr {
                border-top-color: #b5efb5;
            }
            .alert-success .alert-link {
                color: #2ac845;
            }
            .alert-info {
                background-color: #cceaf6;
                border-color: #aee8f1;
                color: #34aadc;
            }
            .alert-info hr {
                border-top-color: #98e2ed;
            }
            .alert-info .alert-link {
                color: #218ebd;
            }
            .alert-warning {
                background-color: #fff0b3;
                border-color: #ffdda3;
                color: #ffcc00;
            }
            .alert-warning hr {
                border-top-color: #ffd48a;
            }
            .alert-warning .alert-link {
                color: #cca300;
            }
            .alert-danger {
                background-color: #ffe0e6;
                border-color: #ffd0e1;
                color: #ff2d55;
            }
            .alert-danger hr {
                border-top-color: #ffb7d1;
            }
            .alert-danger .alert-link {
                color: #f9002f;
            }
        </style>';
    }
}