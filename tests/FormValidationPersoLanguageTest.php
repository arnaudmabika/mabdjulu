<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\FormValidationPerso;
use PHPUnit\Framework\TestCase;

/**
 * Tests FormValidationPerso::language() et des messages localisés.
 *
 * Régression P0 : language() appelait (new SessionManager())->decrypter('lang')
 * / ->crypter('lang', …) — méthodes inexistantes sur SessionManager → Error
 * fatale dès qu'une validation de formulaire générait un message.
 */
final class FormValidationPersoLanguageTest extends TestCase
{
    private FormValidationPerso $form;

    protected function setUp(): void
    {
        $this->form = new FormValidationPerso();
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        unset($_SESSION['lang']);
    }

    public function testLanguageNeLancePlusDeFatal(): void
    {
        // Avant correctif : "Call to undefined method SessionManager::decrypter()".
        $reflexion = new \ReflectionMethod($this->form, 'language');
        $langue = $reflexion->invoke($this->form);

        $this->assertSame('fr', $langue);
    }

    public function testLangueDepuisSession(): void
    {
        $_SESSION['lang'] = 'en';
        $reflexion = new \ReflectionMethod($this->form, 'language');
        $langue = $reflexion->invoke($this->form);

        $this->assertSame('en', $langue);
    }

    public function testLangueEcraseUnValeurInvalideParDefaut(): void
    {
        $_SESSION['lang'] = 123;
        $reflexion = new \ReflectionMethod($this->form, 'language');
        $langue = $reflexion->invoke($this->form);

        $this->assertSame('fr', $langue);
    }

    public function testLangueReecriteEnSession(): void
    {
        $_SESSION['lang'] = 'en';
        $reflexion = new \ReflectionMethod($this->form, 'language');
        $reflexion->invoke($this->form);

        $this->assertSame('en', $_SESSION['lang'] ?? null);
    }

    public function testMessageDateVideFrancais(): void
    {
        $_SESSION['lang'] = 'fr';
        $message = $this->form->validDate('date_probe');

        $this->assertSame('ERREUR|Champ date invalide car vide!|date_probe', $message);
    }

    public function testMessageDateVideAnglais(): void
    {
        $_SESSION['lang'] = 'en';
        $message = $this->form->validDate('date_probe');

        $this->assertSame('ERREUR|Empty date field!|date_probe', $message);
    }

    public function testDateValideReformatee(): void
    {
        $_POST['date_probe'] = '15/08/2026';
        $resultat = $this->form->validDate('date_probe');

        $this->assertSame('15-08-2026', $resultat);
    }
}