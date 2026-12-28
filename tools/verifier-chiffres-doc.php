<?php

declare(strict_types=1);

/**
 * Vérifie que les chiffres annoncés dans mabdjulu.html (nombre de tests,
 * d'assertions et de fichiers PHP) correspondent aux résultats réels.
 *
 * Usage :
 *   php tools/verifier-chiffres-doc.php [--junit=chemin] [--maj]
 *
 * --junit : lit les totaux d'un rapport JUnit PHPUnit au lieu de relancer la
 *           suite (la CI passe build/coverage/junit.xml).
 * --maj   : met à jour les chiffres de mabdjulu.html au lieu de les comparer.
 */

$racine = dirname(__DIR__);
$fichierHtml = $racine . '/mabdjulu.html';
$fichierJunit = null;
$maj = false;

foreach (array_slice($argv, 1) as $argument) {
    if ($argument === '--maj') {
        $maj = true;
    } elseif (str_starts_with($argument, '--junit=')) {
        $fichierJunit = substr($argument, strlen('--junit='));
    } else {
        fwrite(STDERR, "Option inconnue : $argument\n");
        exit(1);
    }
}

if (!is_file($fichierHtml)) {
    fwrite(STDERR, "Guide HTML introuvable : {$fichierHtml}\n");
    exit(1);
}

$html = (string) file_get_contents($fichierHtml);

/**
 * Extrait un entier depuis une chaîne formatée (espaces, espaces insécables).
 */
function versEntier(string $valeur): int
{
    return (int) preg_replace('/\D/', '', $valeur);
}

/**
 * Compte les fichiers PHP du même périmètre que tools/lint.php.
 */
function compterFichiersPhp(string $racine): int
{
    $fichiers = 0;

    foreach ([$racine . '/app', $racine . '/tests', $racine . '/public'] as $dossier) {
        if (!is_dir($dossier)) {
            continue;
        }

        $iterateur = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dossier, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterateur as $fichier) {
            if ($fichier->isFile() && $fichier->getExtension() === 'php') {
                $fichiers++;
            }
        }
    }

    if (is_file($racine . '/mabika')) {
        $fichiers++;
    }

    return $fichiers;
}

/**
 * Lit [tests, assertions] dans la racine d'un rapport JUnit PHPUnit.
 *
 * @return array{0:int,1:int}|null
 */
function lireJunit(string $fichier): ?array
{
    if (!is_file($fichier) || !is_readable($fichier)) {
        return null;
    }

    $contenu = (string) file_get_contents($fichier);
    // PHPUnit 10 laisse <testsuites> sans attributs : les totaux sont sur le
    // premier <testsuite> enfant.
    if (preg_match('/<(?:testsuites|testsuite)\b([^>]*\btests="\d+"[^>]*)>/', $contenu, $balise) !== 1) {
        return null;
    }

    $attributs = $balise[1];
    if (preg_match('/\btests="(\d+)"/', $attributs, $tests) !== 1
        || preg_match('/\bassertions="(\d+)"/', $attributs, $assertions) !== 1
    ) {
        return null;
    }

    return [(int) $tests[1], (int) $assertions[1]];
}

/**
 * Lance la suite PHPUnit et retourne [tests, assertions] ou null en cas d'échec.
 *
 * @return array{0:int,1:int,2:string}|null
 */
function lancerPhpunit(string $racine): ?array
{
    $descripteurs = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $processus = proc_open(
        [PHP_BINARY, $racine . '/vendor/bin/phpunit', '--no-coverage', '--colors=never'],
        $descripteurs,
        $tubes,
        $racine
    );

    if (!is_resource($processus)) {
        return null;
    }

    fclose($tubes[0]);
    $sortie = (string) stream_get_contents($tubes[1]);
    fclose($tubes[1]);
    $erreurs = (string) stream_get_contents($tubes[2]);
    fclose($tubes[2]);
    proc_close($processus);

    $texte = $sortie . "\n" . $erreurs;
    $texte = (string) preg_replace('/\e\[[0-9;]*m/', '', $texte);

    if (!preg_match_all('/OK \((\d+) tests?, (\d+) assertions?\)/', $texte, $correspondances)
        && !preg_match_all('/Tests: (\d+), Assertions: (\d+)/', $texte, $correspondances)
    ) {
        return [0, 0, $texte];
    }

    $derniere = count($correspondances[1]) - 1;

    return [
        (int) $correspondances[1][$derniere],
        (int) $correspondances[2][$derniere],
        $texte,
    ];
}

/**
 * Remplace les chiffres documentés dans le guide HTML.
 */
function majChiffres(string $html, int $tests, int $assertions, int $fichiers): ?string
{
    $assertionsTexte = number_format($assertions, 0, '', ' ');

    $resultat = preg_replace_callback(
        '/<strong>(\d[\d\x{00A0}\x{202F} ]*) tests PHPUnit<\/strong>,\s*<strong>(\d[\d\x{00A0}\x{202F} ]*) assertions<\/strong>/u',
        static fn (): string => '<strong>' . $tests . ' tests PHPUnit</strong>, <strong>' . $assertionsTexte . ' assertions</strong>',
        $html,
        1,
        $n1
    );
    if ($resultat === null || $n1 !== 1) {
        return null;
    }
    $html = $resultat;

    $resultat = preg_replace_callback(
        '/Suite PHPUnit \((\d+) tests\)/',
        static fn (): string => 'Suite PHPUnit (' . $tests . ' tests)',
        $html,
        1,
        $n2
    );
    if ($resultat === null || $n2 !== 1) {
        return null;
    }
    $html = $resultat;

    $resultat = preg_replace_callback(
        '/syntaxe OK \((\d+) fichiers PHP\)/',
        static fn (): string => 'syntaxe OK (' . $fichiers . ' fichiers PHP)',
        $html,
        1,
        $n3
    );
    if ($resultat === null || $n3 !== 1) {
        return null;
    }
    $html = $resultat;

    $resultat = preg_replace_callback(
        '/phpunit --no-coverage(\s+# )\d+ tests,\s*[\d\x{00A0}\x{202F} ]+ assertions/u',
        static fn (array $m): string => 'phpunit --no-coverage' . $m[1] . $tests . ' tests, ' . $assertionsTexte . ' assertions',
        $html,
        1,
        $n4
    );
    if ($resultat === null || $n4 !== 1) {
        return null;
    }

    return $resultat;
}

$erreurs = [];

// Résultats réels.
$reelsFichiers = compterFichiersPhp($racine);
$reelsTests = null;
$reelsAssertions = null;

if ($fichierJunit !== null) {
    if (!is_file($fichierJunit) && is_file($racine . '/' . ltrim($fichierJunit, '/\\'))) {
        $fichierJunit = $racine . '/' . ltrim($fichierJunit, '/\\');
    }
    $resultatPhpunit = lireJunit($fichierJunit);
    if ($resultatPhpunit === null) {
        $erreurs[] = "Rapport JUnit introuvable ou illisible : {$fichierJunit}.";
    } else {
        [$reelsTests, $reelsAssertions] = $resultatPhpunit;
    }
} else {
    $resultatPhpunit = lancerPhpunit($racine);
    if ($resultatPhpunit === null) {
        $erreurs[] = "Impossible de lancer PHPUnit.";
    } elseif ($resultatPhpunit[0] === 0) {
        $erreurs[] = "PHPUnit n'a pas retourné de total lisible (la suite a-t-elle échoué ?).";
    } else {
        [$reelsTests, $reelsAssertions] = $resultatPhpunit;
    }
}

if ($maj) {
    if ($erreurs !== [] || $reelsTests === null || $reelsAssertions === null) {
        fwrite(STDERR, "Mise à jour impossible :\n");
        foreach ($erreurs as $erreur) {
            fwrite(STDERR, ' - ' . $erreur . "\n");
        }
        exit(1);
    }

    $nouveau = majChiffres($html, $reelsTests, $reelsAssertions, $reelsFichiers);
    if ($nouveau === null) {
        fwrite(STDERR, "Impossible de localiser les chiffres dans mabdjulu.html.\n");
        exit(1);
    }

    file_put_contents($fichierHtml, $nouveau);
    printf(
        "Chiffres mis à jour dans mabdjulu.html : %d tests, %s assertions, %d fichiers PHP.\n",
        $reelsTests,
        number_format($reelsAssertions, 0, '', ' '),
        $reelsFichiers
    );
    exit(0);
}

// Chiffres annoncés dans le guide : boîte « état vérifié ».
if (!preg_match(
    '/<strong>([\d\x{00A0}\x{202F} ]+) tests PHPUnit<\/strong>,\s*<strong>([\d\x{00A0}\x{202F} ]+) assertions<\/strong>/u',
    $html,
    $etatVerifie
)) {
    $erreurs[] = "Impossible de lire les totaux dans la boîte « état vérifié » du guide.";
    $docTests = null;
    $docAssertions = null;
} else {
    $docTests = versEntier($etatVerifie[1]);
    $docAssertions = versEntier($etatVerifie[2]);
}

// Chiffres annoncés dans le tableau de l'arborescence.
$docTestsArborescence = null;
if (preg_match('/Suite PHPUnit \((\d+) tests\)/', $html, $arborescence)) {
    $docTestsArborescence = versEntier($arborescence[1]);
} else {
    $erreurs[] = "Impossible de lire le nombre de tests dans le tableau de l'arborescence.";
}

// Chiffres annoncés dans la section « Tests et qualité ».
$docFichiers = null;
$docTestsCommande = null;
$docAssertionsCommande = null;
if (preg_match('/syntaxe OK \((\d+) fichiers PHP\)/', $html, $commandeLint)) {
    $docFichiers = versEntier($commandeLint[1]);
} else {
    $erreurs[] = "Impossible de lire le nombre de fichiers PHP dans la section « Tests et qualité ».";
}
if (preg_match(
    '/phpunit --no-coverage\s+# (\d+) tests, ([\d\x{00A0}\x{202F} ]+) assertions/u',
    $html,
    $commandeTests
)) {
    $docTestsCommande = versEntier($commandeTests[1]);
    $docAssertionsCommande = versEntier($commandeTests[2]);
} else {
    $erreurs[] = "Impossible de lire les totaux dans l'exemple de commande PHPUnit.";
}

// Comparaisons.
$comparaisons = [
    ['guide : boîte « état vérifié », tests', $docTests, $reelsTests],
    ['guide : boîte « état vérifié », assertions', $docAssertions, $reelsAssertions],
    ['guide : tableau de l\'arborescence, tests', $docTestsArborescence, $reelsTests],
    ['guide : section « Tests et qualité », fichiers PHP', $docFichiers, $reelsFichiers],
    ['guide : section « Tests et qualité », tests', $docTestsCommande, $reelsTests],
    ['guide : section « Tests et qualité », assertions', $docAssertionsCommande, $reelsAssertions],
];

foreach ($comparaisons as [$libelle, $documente, $reel]) {
    if ($documente === null || $reel === null) {
        continue;
    }
    if ($documente !== $reel) {
        $erreurs[] = sprintf(
            "%s : le guide annonce %d, résultat réel %d.",
            $libelle,
            $documente,
            $reel
        );
    }
}

if ($erreurs !== []) {
    fwrite(STDERR, "Chiffres de mabdjulu.html incohérents :\n");
    foreach ($erreurs as $erreur) {
        fwrite(STDERR, ' - ' . $erreur . "\n");
    }
    fwrite(
        STDERR,
        sprintf(
            "Mettre à jour mabdjulu.html puis régénérer mabdjulu.pdf (réels : %s tests, %s assertions, %d fichiers PHP).\n",
            $reelsTests === null ? '?' : (string) $reelsTests,
            $reelsAssertions === null ? '?' : (string) $reelsAssertions,
            $reelsFichiers
        )
    );
    exit(1);
}

printf(
    "Chiffres de mabdjulu.html cohérents : %d tests, %d assertions, %d fichiers PHP.\n",
    $reelsTests ?? 0,
    $reelsAssertions ?? 0,
    $reelsFichiers
);
exit(0);
