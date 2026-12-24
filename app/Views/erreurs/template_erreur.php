<?php
/**
 * Gabarit commun des pages d'erreur.
 *
 * Variables attendues (facultatives) :
 * - $type     : controleur | methode | vue | extension | 403 | 404 | 500
 * - $contexte : tableau de détails techniques (masqués en production)
 * - $app      : routeur/contrôleur, pour construire les URL d'assets
 */
$page = \App\Extras\Http\ErreurPage::pour(
    $type ?? 'inconnue',
    $contexte ?? (isset($message) ? ['detail' => (string) $message] : [])
);

if (!headers_sent()) {
    http_response_code($page['statut']);
}

$app = $app ?? null;

$lienAsset = static function (string $chemin, string $typeAsset = 'assets') use ($app): string {
    if ($app instanceof \App\Perso\RouteurPerso) {
        return $typeAsset === 'images' ? $app->images($chemin) : $app->assets($chemin, $typeAsset);
    }
    // Ne jamais instancier le routeur ici : pendant la validation d'extension,
    // sa construction rappellerait cette page (récursion infinie).
    return '/assets/' . ltrim($chemin, '/');
};

$esc = static fn (mixed $valeur): string => htmlspecialchars(
    (string) $valeur,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
$languePage = new \App\Perso\Language();
$lienAccueil = $app instanceof \App\Perso\RouteurPerso ? $app->base_url('') : '/';
?>
<!doctype html>
<html lang="<?= $esc(\App\Perso\Language::langueCourante()); ?>">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $esc($page['titre']); ?> | MabDJULU</title>
  <link rel="icon" type="image/png" sizes="16x16" href="<?= $esc($lienAsset('favicon.png', 'images')); ?>">
  <link rel="stylesheet" type="text/css" href="<?= $esc($lienAsset('css/theme.css')); ?>">
  <style>
    body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: #f5f6f8; color: #1f2933; margin: 0; }
    .page-erreur { max-width: 40rem; margin: 8vh auto; background: #fff; border-radius: .5rem; padding: 2rem; box-shadow: 0 0 1.5rem rgba(0, 0, 0, .08); }
    .page-erreur h1 { margin-top: 0; font-size: 1.5rem; }
    .page-erreur .code { color: #8a94a6; font-weight: 600; }
    .page-erreur .details { margin-top: 1.5rem; padding: .75rem; background: #f1f3f5; border-radius: .25rem; font-size: .875rem; white-space: pre-wrap; overflow-wrap: anywhere; }
    .page-erreur a { color: #2563eb; }
  </style>
</head>

<body>
  <main class="page-erreur">
    <p class="code"><?= (int) $page['statut']; ?></p>
    <h1><?= $esc($page['titre']); ?></h1>
    <p><?= $esc($page['message']); ?></p>

    <?php if ($page['details'] !== null): ?>
      <p class="details"><strong><?= $esc($languePage->laLang('erreur_page_details_developpement')); ?></strong><br><?= $esc($page['details']); ?></p>
    <?php endif; ?>

    <p><a href="<?= $esc($lienAccueil); ?>"><?= $esc($languePage->laLang('erreur_page_retour_accueil')); ?></a></p>
  </main>
</body>

</html>
