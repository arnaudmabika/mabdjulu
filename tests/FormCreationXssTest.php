<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\FormCreationPerso;
use PHPUnit\Framework\TestCase;

/**
 * Tests XSS P1-1 : les helpers de génération de formulaires doivent échapper
 * les valeurs utilisateur injectées dans le HTML (hidden, options select, photo).
 */
final class FormCreationXssTest extends TestCase
{
    private FormCreationPerso $form;

    protected function setUp(): void
    {
        $this->form = new FormCreationPerso();
    }

    public function testAjoutHiddenEchappeLaValeur(): void
    {
        ob_start();
        $this->form->ajoutHidden('cle', '<script>alert(1)</script>');
        $html = ob_get_clean();

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }

    public function testAjoutHiddenEchappeLeNom(): void
    {
        ob_start();
        $this->form->ajoutHidden('nom" onmouseover="alert(1)', 'valeur');
        $html = ob_get_clean();

        $this->assertStringContainsString('&quot;', $html);
        $this->assertStringNotContainsString(' onmouseover="', $html);
    }

    public function testAjoutHiddenEchappeLaValeurEntieres(): void
    {
        ob_start();
        $this->form->ajoutHidden('cle', '"><img src=x onerror=alert(1)>');
        $html = ob_get_clean();

        $this->assertStringContainsString('&quot;&gt;&lt;img src=x onerror=alert(1)&gt;', $html);
    }

    public function testAjoutSelectOptionEchappeValeurEtNom(): void
    {
        ob_start();
        $this->form->ajoutSelectOption('<script>x</script>', '<b>label</b>');
        $html = ob_get_clean();

        $this->assertStringContainsString('value="&lt;script&gt;x&lt;/script&gt;"', $html);
        $this->assertStringContainsString('>&lt;b&gt;label&lt;/b&gt;</option>', $html);
        $this->assertStringNotContainsString('</script>', $html);
    }

    public function testAjoutSelectOptionArrayEchappe(): void
    {
        ob_start();
        $this->form->ajoutSelectOptionArray(['" onerror="alert(1)' => 'XSS', 'sain' => '<i>ok</i>']);
        $html = ob_get_clean();

        $this->assertStringContainsString('&quot; onerror=&quot;alert(1)', $html);
        $this->assertStringContainsString('&lt;i&gt;ok&lt;/i&gt;', $html);
        $this->assertStringNotContainsString(' onerror="', $html);
        $this->assertStringNotContainsString('<i>ok</i>', $html);
    }

    public function testAjoutSelect2EchappeLabelNomEtOptions(): void
    {
        ob_start();
        $this->form->ajoutSelect2(
            '<script>lib</script>',
            'nom" id="x',
            ['<script>val</script>' => '<img onerror=alert(1)>'],
            ''
        );
        $html = ob_get_clean();

        $this->assertStringContainsString('&lt;script&gt;lib&lt;/script&gt;', $html);
        $this->assertStringContainsString('&lt;script&gt;val&lt;/script&gt;', $html);
        $this->assertStringContainsString('&lt;img onerror=alert(1)&gt;', $html);
        $this->assertStringNotContainsString('<script>val</script>', $html);
        $this->assertStringNotContainsString('<img onerror=alert(1)>', $html);
    }

    public function testAjoutPhotoEchappeLibelleEtValeur(): void
    {
        ob_start();
        $this->form->ajoutPhoto('<script>lib</script>', 'fichier" onmouseover="x', '<img src=x>');
        $html = ob_get_clean();

        $this->assertStringContainsString('&lt;script&gt;lib&lt;/script&gt;', $html);
        $this->assertStringContainsString('value="&lt;img src=x&gt;"', $html);
        $this->assertStringNotContainsString('<script>lib</script>', $html);
        $this->assertStringNotContainsString('<img src=x>', $html);
        $this->assertStringNotContainsString(' onmouseover="x', $html);
    }
}