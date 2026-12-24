<?php

declare(strict_types=1);

/**
 * Vérifie que les chiffres annoncés dans mabdjulu.html (nombre de tests,
 * d'assertions et de fichiers PHP) correspondent aux résultats réels.
 *
 * Usage : php tools/verifier-chiffres-doc.php
 */

$racine = dirname(__DIR__);
$fichierHtml = $racine . '/mabdjulu.html';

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

$erreurs = [];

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

// Résultats réels.
$reelsFichiers = compterFichiersPhp($racine);

$resultatPhpunit = lancerPhpunit($racine);
if ($resultatPhpunit === null) {
    $erreurs[] = "Impossible de lancer PHPUnit.";
    $reelsTests = null;
    $reelsAssertions = null;
} elseif ($resultatPhpunit[0] === 0) {
    $erreurs[] = "PHPUnit n'a pas retourné de total lisible (la suite a-t-elle échoué ?).";
    $reelsTests = null;
    $reelsAssertions = null;
} else {
    [$reelsTests, $reelsAssertions] = $resultatPhpunit;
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
