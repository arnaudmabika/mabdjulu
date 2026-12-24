<?php

declare(strict_types=1);

namespace Tests;

use App\AppLanguage;
use App\Perso\Language;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie le dictionnaire AppLanguage (zone personnalisable) et sa résolution
 * par Perso\Language : français par défaut, anglais via la session, repli
 * sur le français quand une langue n'a pas de traduction, clé inconnue.
 */
final class AppLanguageTest extends TestCase
{
    protected function setUp(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        unset($_SESSION['laLang'], $_SESSION['lang']);
    }

    public function testDictionnaireChargeDepuisAppLanguage(): void
    {
        $langue = new Language();

        $this->assertSame(AppLanguage::TRADUCTIONS, $langue->dictionnaire());
        $this->assertSame(['Accueil', 'Home'], AppLanguage::TRADUCTIONS['accueil']);
        $this->assertSame(['Mot de passe oublié', 'Forgot password'], AppLanguage::TRADUCTIONS['mot_de_passe_oublie']);
    }

    public function testFrancaisParDefaut(): void
    {
        $langue = new Language();

        $this->assertSame('Accueil', $langue->laLang('accueil'));
        // La clé est cherchée en minuscules, accents conservés.
        $this->assertSame('Bienvenue', $langue->laLang('Bienvenue'));
    }

    public function testAnglaisDepuisLaSession(): void
    {
        $_SESSION['laLang'] = 'en';
        $langue = new Language();

        $this->assertSame('Home', $langue->laLang('accueil'));
        $this->assertSame('Welcome', $langue->laLang('bienvenue'));
    }

    public function testRepliSurLeFrancaisSansTraduction(): void
    {
        $_SESSION['laLang'] = 'es';
        $langue = new Language();

        // Aucune entrée ne déclare de 3e langue : repli sur l'indice 0.
        $this->assertSame('Accueil', $langue->laLang('accueil'));
    }

    public function testCleInconnueMémoriseeAvecDefaut(): void
    {
        $langue = new Language();

        $this->assertSame('Libellé libre', $langue->laLang('Libellé libre'));
        $this->assertSame(['Libellé libre', 'Libellé libre'], $langue->dictionnaire()['libellé libre']);
    }

    public function testCleInconnueAvecDefautAnglais(): void
    {
        $_SESSION['lang'] = 'en';
        $langue = new Language();

        $this->assertSame('Custom label', $langue->laLang('Libellé libre', 'Custom label'));
    }

    public function testChaqueCleADesTraductionsCompletes(): void
    {
        foreach (AppLanguage::TRADUCTIONS as $cle => $traductions) {
            $this->assertSame(mb_strtolower($cle), $cle, "Clé non minuscule : {$cle}");
            $this->assertGreaterThanOrEqual(2, count($traductions), "Traductions incomplètes pour : {$cle}");
            $this->assertNotSame('', trim($traductions[0]), "Français vide pour : {$cle}");
            $this->assertNotSame('', trim($traductions[1]), "Anglais vide pour : {$cle}");
            $this->assertSame(count($traductions), count(array_filter($traductions, static fn ($t) => trim((string) $t) !== '')), "Traduction vide pour : {$cle}");
        }
    }

    public function testCleUniqueLangEtAncienneCleLue(): void
    {
        // Ancienne clé lue pendant la transition, réécrite sous « lang ».
        $_SESSION['laLang'] = 'en';
        unset($_SESSION['lang']);
        $langue = new Language();
        $this->assertSame('Home', $langue->laLang('accueil'));
        $this->assertSame('en', $_SESSION['lang'] ?? null);

        // La clé unique « lang » a priorité sur l'ancienne clé.
        $_SESSION['lang'] = 'fr';
        $_SESSION['laLang'] = 'en';
        $this->assertSame('Accueil', (new Language())->laLang('accueil'));
        $this->assertSame('fr', $_SESSION['lang'] ?? null);
    }

    public function testParametresDansLaTraduction(): void
    {
        $_SESSION['lang'] = 'fr';
        $this->assertSame(
            'Veuillez renseigner un minimum de 3 caractères!',
            (new Language())->laLang('validation_min_caracteres', null, 3)
        );

        $_SESSION['lang'] = 'en';
        $this->assertSame(
            'Invalid date field! Unknown date "31/99/2026"!',
            (new Language())->laLang('validation_date_inconnue', null, '31/99/2026')
        );
    }
}
