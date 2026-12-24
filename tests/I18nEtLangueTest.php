<?php

declare(strict_types=1);

namespace Tests;

use App\AppLanguage;
use App\Perso\Language;
use PHPUnit\Framework\TestCase;

final class I18nEtLangueTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SESSION['lang'], $_SESSION['laLang']);
    }

    public function testToutesLesClesOntAuMoinsDeuxTraductions(): void
    {
        foreach (AppLanguage::TRADUCTIONS as $cle => $traductions) {
            $this->assertGreaterThanOrEqual(2, count($traductions), "Clé incomplète : {$cle}");
        }
    }

    public function testLangueInvalideRetombeSurLeFrancais(): void
    {
        $_SESSION['lang'] = 'xx';
        $this->assertSame('Accueil', (new Language())->laLang('accueil'));
    }

    public function testEspagnolEstAccepteEtRetombeSurLeFrancaisSiAbsent(): void
    {
        $this->assertContains('es', AppLanguage::LANGUES);
        $_SESSION['lang'] = 'es';
        $this->assertSame('Accueil', (new Language())->laLang('accueil'));
    }

    public function testLesNouvellesClesExistent(): void
    {
        foreach ([
            'erreur_csrf_419_titre', 'erreur_csrf_419_message', 'erreur_throttle_429',
            'pagination_precedent', 'pagination_suivant', 'pagination_page',
            'pdf_imprimer', 'pdf_aide_impression', 'pdf_devise', 'pdf_designation',
            'pdf_montant', 'form_champ_manquant', 'form_type_bouton_invalide',
        ] as $cle) {
            $this->assertArrayHasKey($cle, AppLanguage::TRADUCTIONS);
        }
    }
}
