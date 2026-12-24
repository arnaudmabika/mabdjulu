<?php

declare(strict_types=1);

/**
 * Vérifie le seuil minimal de couverture de lignes depuis un rapport Clover.
 *
 * Usage : php tools/coverage-threshold.php build/coverage/clover.xml [seuil]
 */
$fichier = $argv[1] ?? 'build/coverage/clover.xml';
$seuil = isset($argv[2]) ? (float) $argv[2] : (float) (getenv('COVERAGE_MIN') ?: 40);

if (!is_file($fichier)) {
    fwrite(STDERR, "Rapport de couverture introuvable : {$fichier}\n");
    exit(1);
}

$xml = simplexml_load_file($fichier);
if ($xml === false) {
    fwrite(STDERR, "Rapport de couverture illisible : {$fichier}\n");
    exit(1);
}

$metrics = $xml->project->metrics ?? null;
if ($metrics === null) {
    // Clover peut exposer les métriques à la racine.
    $metrics = $xml->metrics ?? null;
}
if ($metrics === null) {
    fwrite(STDERR, "Métriques absentes du rapport Clover.\n");
    exit(1);
}

$statements = (int) ($metrics['statements'] ?? 0);
$covered = (int) ($metrics['coveredstatements'] ?? 0);
if ($statements <= 0) {
    fwrite(STDERR, "Aucune instruction mesurée dans le rapport.\n");
    exit(1);
}

$pourcentage = round(($covered / $statements) * 100, 2);
printf("Couverture des lignes : %.2f %% (%d / %d), seuil %.2f %%\n", $pourcentage, $covered, $statements, $seuil);

if ($pourcentage < $seuil) {
    fwrite(STDERR, "Couverture insuffisante.\n");
    exit(1);
}

exit(0);
