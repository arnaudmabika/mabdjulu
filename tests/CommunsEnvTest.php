<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires des fonctions natives loadEnv() et env() (app/Perso/Communs.php).
 *
 * NB : les tests utilisent des clés préfixées MAB_T_* afin de ne jamais entrer
 * en collision avec de véritables variables d'environnement (loadEnv est
 * "immutable" : il ne remplace jamais une variable réellement définie).
 */
final class CommunsEnvTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/mabenv_test_' . uniqid();
        if (!is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0755, true);
        }
    }

    protected function tearDown(): void
    {
        // Nettoyage des variables injectées pendant le test (getenv + $_ENV),
        // sinon le comportement "immutable" de loadEnv propagerait les valeurs
        // d'un test à l'autre dans le même processus PHPUnit.
        foreach (array_keys($_ENV) as $cle) {
            if (str_starts_with($cle, 'MAB_T_') || str_starts_with($cle, 'MAB_ENV_')) {
                putenv($cle);
                unset($_ENV[$cle]);
            }
        }

        foreach (glob($this->tempDir . '/.env*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->tempDir);
    }

    /**
     * Écrit un fichier .env temporaire et le charge.
     *
     * @param string $contenu
     * @return array<string,string> Valeurs retournées par loadEnv()
     */
    private function chargeEnv(string $contenu): array
    {
        $fichier = $this->tempDir . '/.env';
        file_put_contents($fichier, $contenu);
        return loadEnv($fichier);
    }

    public function testChargeValeursSimples(): void
    {
        $values = $this->chargeEnv("MAB_T_DB_HOST=127.0.0.1\nMAB_T_DB_NAME=ma_base\n");

        $this->assertSame('127.0.0.1', $values['MAB_T_DB_HOST']);
        $this->assertSame('ma_base', $values['MAB_T_DB_NAME']);
        $this->assertSame('127.0.0.1', $_ENV['MAB_T_DB_HOST'] ?? null);
    }

    public function testIgnoreCommentairesEtLignesVides(): void
    {
        $values = $this->chargeEnv(
            "# commentaire\n\n; autre commentaire\nMAB_T_PASS=secret\n  \n"
        );

        $this->assertCount(1, $values);
        $this->assertSame('secret', $values['MAB_T_PASS']);
    }

    public function testIgnorePrefixeExport(): void
    {
        $values = $this->chargeEnv("export MAB_T_ENV=production\n");
        $this->assertSame('production', $values['MAB_T_ENV']);
    }

    public function testValeursEntreGuillemets(): void
    {
        $values = $this->chargeEnv(
            "MAB_T_PASS=\"mot de passe\"\nMAB_T_TITRE='Mon App'\n"
        );

        $this->assertSame('mot de passe', $values['MAB_T_PASS']);
        $this->assertSame('Mon App', $values['MAB_T_TITRE']);
    }

    public function testInterpolationVariable(): void
    {
        $values = $this->chargeEnv(
            "MAB_T_BASE=http://localhost\nMAB_T_URL=\${MAB_T_BASE}/app\n"
        );

        $this->assertSame('http://localhost/app', $values['MAB_T_URL']);
    }

    public function testImmutableNeRemplacePasUneVariableReelle(): void
    {
        putenv('MAB_T_EXISTANT=valeur_ambiance');
        $_ENV['MAB_T_EXISTANT'] = 'valeur_ambiance';

        try {
            $values = $this->chargeEnv("MAB_T_EXISTANT=valeur_fichier\n");

            $this->assertSame('valeur_ambiance', $values['MAB_T_EXISTANT']);
            $this->assertSame('valeur_ambiance', getenv('MAB_T_EXISTANT'));
        } finally {
            putenv('MAB_T_EXISTANT');
            unset($_ENV['MAB_T_EXISTANT']);
        }
    }

    public function testFichierInexistantRetourneVide(): void
    {
        $values = loadEnv($this->tempDir . '/inexistant.env');
        $this->assertSame([], $values);
    }

    public function testCacheParChemin(): void
    {
        $fichierA = $this->tempDir . '/.env_a';
        $fichierB = $this->tempDir . '/.env_b';
        file_put_contents($fichierA, "MAB_T_CLE_A=1\n");
        file_put_contents($fichierB, "MAB_T_CLE_B=2\n");

        $a1 = loadEnv($fichierA);
        $b1 = loadEnv($fichierB);
        $a2 = loadEnv($fichierA);

        $this->assertSame('1', $a1['MAB_T_CLE_A']);
        $this->assertSame('2', $b1['MAB_T_CLE_B']);
        $this->assertSame($a1, $a2); // mis en cache
        $this->assertArrayNotHasKey('MAB_T_CLE_B', $a1);
    }

    public function testEnvRetourneValeurEtDefaut(): void
    {
        putenv('MAB_ENV_TEST=hello');
        $_ENV['MAB_ENV_TEST'] = 'hello';

        $this->assertSame('hello', env('MAB_ENV_TEST'));
        $this->assertSame('defaut', env('MAB_ENV_INCONNUE', 'defaut'));

        putenv('MAB_ENV_TEST');
        unset($_ENV['MAB_ENV_TEST']);
    }

    public function testEnvConvertitLesBooleens(): void
    {
        putenv('MAB_ENV_BOOL=true');
        $_ENV['MAB_ENV_BOOL'] = 'true';

        $this->assertTrue(env('MAB_ENV_BOOL'));

        putenv('MAB_ENV_BOOL');
        unset($_ENV['MAB_ENV_BOOL']);
    }

    public function testEnvConvertitFalseNullEmpty(): void
    {
        putenv('MAB_ENV_F=false');
        $_ENV['MAB_ENV_F'] = 'false';
        $this->assertFalse(env('MAB_ENV_F'));

        putenv('MAB_ENV_N=null');
        $_ENV['MAB_ENV_N'] = 'null';
        $this->assertNull(env('MAB_ENV_N'));

        putenv('MAB_ENV_E=empty');
        $_ENV['MAB_ENV_E'] = 'empty';
        $this->assertSame('', env('MAB_ENV_E'));

        foreach (['MAB_ENV_F', 'MAB_ENV_N', 'MAB_ENV_E'] as $cle) {
            putenv($cle);
            unset($_ENV[$cle]);
        }
    }
}
