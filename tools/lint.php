<?php

declare(strict_types=1);

/**
 * Vérifie la syntaxe de tous les fichiers PHP du projet.
 *
 * Usage : php tools/lint.php
 */

$racine = dirname(__DIR__);
$cibles = [$racine . '/app', $racine . '/tests', $racine . '/public'];
$fichiers = [];

foreach ($cibles as $dossier) {
    if (!is_dir($dossier)) {
        continue;
    }

    $iterateur = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dossier, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterateur as $fichier) {
        if ($fichier->isFile() && $fichier->getExtension() === 'php') {
            $fichiers[] = $fichier->getPathname();
        }
    }
}

$cli = $racine . '/mabika';
if (is_file($cli)) {
    $fichiers[] = $cli;
}

sort($fichiers);

$erreurs = 0;

foreach ($fichiers as $fichier) {
    $commande = escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($fichier) . ' 2>&1';
    exec($commande, $sortie, $code);

    if ($code !== 0) {
        $erreurs++;
        echo implode(PHP_EOL, $sortie) . PHP_EOL;
    }

    $sortie = [];
}

if ($erreurs > 0) {
    fwrite(STDERR, sprintf("%d fichier(s) en erreur de syntaxe.\n", $erreurs));
    exit(1);
}

printf("Syntaxe OK : %d fichiers PHP.\n", count($fichiers));
