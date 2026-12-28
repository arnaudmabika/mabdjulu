#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Régénère mabdjulu.pdf à partir de mabdjulu.html avec un navigateur Chromium
 * (Microsoft Edge, Google Chrome ou Chromium) en mode sans interface.
 *
 * Usage :
 *   php tools/generer-pdf.php [--navigateur=/chemin/vers/navigateur]
 *
 * Le navigateur peut aussi être imposé par la variable MABDJULU_BROWSER.
 */

$racine = dirname(__DIR__);
$fichierHtml = $racine . '/mabdjulu.html';
$fichierPdf = $racine . '/mabdjulu.pdf';
$navigateur = trim((string) (getenv('MABDJULU_BROWSER') ?: ''));

foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--navigateur=')) {
        $navigateur = trim(substr($argument, strlen('--navigateur=')));
    } elseif ($argument === '--help' || $argument === '-h') {
        echo "Usage : php tools/generer-pdf.php [--navigateur=/chemin/vers/navigateur]\n";
        echo "Variables : MABDJULU_BROWSER (facultatif).\n";
        exit(0);
    } else {
        fwrite(STDERR, "Option inconnue : $argument\n");
        exit(1);
    }
}

if (!is_file($fichierHtml)) {
    fwrite(STDERR, "Guide HTML introuvable : {$fichierHtml}\n");
    exit(1);
}

/**
 * Cherche un navigateur Chromium disponible sur la machine.
 */
function trouverNavigateur(string $force): ?string
{
    if ($force !== '') {
        return is_file($force) ? $force : null;
    }

    $candidats = [];
    if (PHP_OS_FAMILY === 'Windows') {
        foreach ([getenv('ProgramFiles(x86)'), getenv('ProgramFiles'), getenv('LOCALAPPDATA')] as $base) {
            if (!is_string($base) || $base === '') {
                continue;
            }
            $candidats[] = $base . '\\Microsoft\\Edge\\Application\\msedge.exe';
            $candidats[] = $base . '\\Google\\Chrome\\Application\\chrome.exe';
        }
    } else {
        $candidats = [
            '/usr/bin/google-chrome',
            '/usr/bin/chromium',
            '/usr/bin/chromium-browser',
            '/usr/bin/microsoft-edge',
            '/snap/bin/chromium',
            '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
            '/Applications/Microsoft Edge.app/Contents/MacOS/Microsoft Edge',
            '/Applications/Chromium.app/Contents/MacOS/Chromium',
        ];
    }

    foreach ($candidats as $candidat) {
        if (is_file($candidat) && is_executable($candidat)) {
            return $candidat;
        }
    }

    if (PHP_OS_FAMILY !== 'Windows') {
        foreach (['google-chrome', 'chromium', 'chromium-browser', 'microsoft-edge', 'msedge'] as $nom) {
            $sortie = [];
            $code = 1;
            exec('command -v ' . escapeshellarg($nom) . ' 2>/dev/null', $sortie, $code);
            if ($code === 0 && isset($sortie[0]) && is_file(trim($sortie[0]))) {
                return trim($sortie[0]);
            }
        }
    }

    return null;
}

/**
 * Supprime un dossier temporaire et son contenu.
 */
function supprimerDossier(string $dossier): void
{
    if (!is_dir($dossier)) {
        return;
    }

    $iterateur = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dossier, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($iterateur as $element) {
        if ($element->isDir()) {
            @rmdir($element->getPathname());
        } else {
            @unlink($element->getPathname());
        }
    }

    @rmdir($dossier);
}

$navigateurTrouve = trouverNavigateur($navigateur);
if ($navigateurTrouve === null) {
    fwrite(STDERR, "Navigateur introuvable. Installez Edge, Chrome ou Chromium, ou passez --navigateur=/chemin.\n");
    exit(1);
}

$profil = sys_get_temp_dir() . '/mabdjulu_pdf_profil_' . bin2hex(random_bytes(6));
$sortie = sys_get_temp_dir() . '/mabdjulu_pdf_' . bin2hex(random_bytes(6)) . '.pdf';
$journal = sys_get_temp_dir() . '/mabdjulu_pdf_journal_' . bin2hex(random_bytes(6)) . '.log';

$cheminHtml = str_replace('\\', '/', $fichierHtml);
$url = 'file:///' . implode('/', array_map(
    static fn (string $partie): string => str_replace(' ', '%20', $partie),
    explode('/', ltrim($cheminHtml, '/'))
));

$commande = [
    $navigateurTrouve,
    '--headless=new',
    '--disable-gpu',
    '--no-sandbox',
    '--no-pdf-header-footer',
    '--user-data-dir=' . $profil,
    '--print-to-pdf=' . $sortie,
    $url,
];

$processus = proc_open(
    $commande,
    [0 => ['pipe', 'r'], 1 => ['file', $journal, 'a'], 2 => ['file', $journal, 'a']],
    $tubes,
    $racine
);

if (!is_resource($processus)) {
    supprimerDossier($profil);
    fwrite(STDERR, "Impossible de lancer le navigateur : {$navigateurTrouve}\n");
    exit(1);
}

fclose($tubes[0]);
$code = proc_close($processus);

if ($code !== 0 || !is_file($sortie) || filesize($sortie) < 1000) {
    $texte = is_file($journal) ? (string) file_get_contents($journal) : '';
    supprimerDossier($profil);
    @unlink($sortie);
    @unlink($journal);
    fwrite(STDERR, "Échec de la génération du PDF (code {$code}).\n");
    if (trim($texte) !== '') {
        fwrite(STDERR, $texte . "\n");
    }
    exit(1);
}

if (!copy($sortie, $fichierPdf)) {
    supprimerDossier($profil);
    @unlink($sortie);
    @unlink($journal);
    fwrite(STDERR, "Impossible d'écrire : {$fichierPdf}\n");
    exit(1);
}

supprimerDossier($profil);
@unlink($sortie);
@unlink($journal);

printf(
    "PDF régénéré : %s (%d octets).\n",
    $fichierPdf,
    (int) filesize($fichierPdf)
);
exit(0);
