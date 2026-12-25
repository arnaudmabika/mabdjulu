<?php
$app ??= new \App\Controllers\BaseControllers();
$assetsPublics = dirname(__DIR__, 3) . '/public/assets/';
$assetExiste = static fn (string $chemin): bool => is_file($assetsPublics . ltrim($chemin, '/'));
$themeComplet = $assetExiste('vendors/styles/core.css');
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(\App\Perso\Language::langueCourante(), ENT_QUOTES, 'UTF-8'); ?>">
<head>
	<meta charset="utf-8" />
	<title><?= htmlspecialchars((string) ($titre ?? \App\AppConfigurations::NOM_APPLICATION), ENT_QUOTES, 'UTF-8'); ?></title>
	<meta content="width=device-width, initial-scale=1.0" name="viewport" />
	<meta name="description" content="<?= htmlspecialchars(\App\AppConfigurations::NOM_APPLICATION, ENT_QUOTES, 'UTF-8'); ?> — framework PHP" />
	<link rel="shortcut icon" type="image/png" href="<?= $app->images('favicon.png'); ?>" />
	<!-- Styles du thème -->
	<?php foreach (['vendors/styles/core.css', 'vendors/styles/icon-font.min.css', 'vendors/styles/style.min.css', 'src/plugins/bootstrap/bootstrap.min.css'] as $feuille): ?>
		<?php if ($assetExiste($feuille)): ?>
	<link rel="stylesheet" href="<?= $app->assets($feuille); ?>" />
		<?php endif; ?>
	<?php endforeach; ?>
	<!-- Zone personnalisable : styles propres à l'application -->
	<?php if ($assetExiste('css/theme.css')): ?>
	<link rel="stylesheet" href="<?= $app->assets('css/theme.css'); ?>" />
	<?php endif; ?>
	<?php if (class_exists(\MabDJULU\ModuleKit\Registre::class)): ?>
		<?php foreach (\MabDJULU\ModuleKit\Registre::obtenir()->styles() as $feuilleModule): ?>
			<?php
			// styles() renvoie « assets/modules/{nom}/... » : chemin relatif à public/.
			$cheminModule = ltrim((string) $feuilleModule, '/');
			$relatifAssets = str_starts_with($cheminModule, 'assets/') ? substr($cheminModule, 7) : $cheminModule;
			?>
			<?php if ($assetExiste($relatifAssets)): ?>
	<link rel="stylesheet" href="<?= $app->assets($relatifAssets); ?>" />
			<?php endif; ?>
		<?php endforeach; ?>
	<?php endif; ?>
	<?php if (!$themeComplet): ?>
	<!-- Styles de repli : le thème complet (vendors/styles) n'est pas installé. -->
	<style>
		* { box-sizing: border-box; }
		body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: #f2f4f7; color: #1f2933; }
		.sidebar { position: fixed; top: 0; left: 0; bottom: 0; width: 220px; background: #242124; color: #fff; overflow-y: auto; }
		.sidebar .brand-logo { padding: 18px 16px; border-bottom: 1px solid rgba(255, 255, 255, .1); }
		.sidebar .brand-logo a { color: #fff; text-decoration: none; }
		.sidebar ul.nav { list-style: none; margin: 0; padding: 10px 0; }
		.sidebar .nav-item { margin: 0; }
		.sidebar .nav-link { display: flex; align-items: center; gap: 8px; padding: 10px 16px; color: #d9d9d9; text-decoration: none; }
		.sidebar .nav-link:hover, .sidebar .nav-item.active .nav-link { background: #3a373a; color: #fff; }
		.sidebar .nav-link i { display: inline-block; font-style: normal; width: 1.2em; text-align: center; flex: none; }
		.sidebar .dw-home::before { content: "\2302"; }
		.sidebar .dw-logout::before { content: "\23CB"; }
		.sidebar .dw-login::before { content: "\2192"; }
		.sidebar .nav-item > .nav-link-text { display: block; padding: 10px 16px; border-top: 1px solid rgba(255, 255, 255, .12); margin-top: 8px; }
		.sidebar .nav-link-text a { color: #7fb2c6; }
		.sidebar .font-weight-bold { color: #fff; font-weight: 700; }
		.header { margin-left: 220px; min-height: 56px; background: #fff; border-bottom: 1px solid #d7dce2; box-shadow: 0 1px 4px rgba(0, 0, 0, .08); display: flex; align-items: center; justify-content: space-between; padding: 0 20px; position: sticky; top: 0; z-index: 10; }
		.header-left, .header-right { display: flex; align-items: center; gap: 12px; }
		.menu-icon { display: none; }
		.main-container { margin-left: 220px; padding: 20px; }
		.footer-wrap { margin-top: 20px; color: #6b7280; font-size: .85rem; }
		.page-header { margin-bottom: 16px; }
		.row { display: flex; flex-wrap: wrap; gap: 16px; align-items: stretch; }
		.col-md-3, .col-md-4 { flex: 1 1 170px; display: flex; }
		@media (min-width: 900px) {
			.row.cartes-accueil { flex-wrap: nowrap; }
			.row.cartes-accueil .col-md-3 { flex-basis: 0; min-width: 0; }
		}
		.col-md-3 > .card-box, .col-md-4 > .card-box { flex: 1; }
		.col-md-12 { flex: 1 1 100%; }
		.card-box { background: #fff; border: 1px solid #e1e5ea; border-radius: 8px; padding: 16px 18px; box-shadow: 0 1px 3px rgba(0, 0, 0, .05); }
		.h4 { font-size: 1.25rem; margin: 0 0 4px; }
		.h6 { font-size: 1rem; margin: 0 0 8px; }
		.text-muted { color: #6b7280; }
		.small { font-size: .875rem; }
		.mb-0 { margin-bottom: 0; } .mb-1 { margin-bottom: 4px; } .mb-2 { margin-bottom: 8px; }
		.mb-3 { margin-bottom: 12px; } .mb-20 { margin-bottom: 20px; } .mb-30 { margin-bottom: 30px; }
		.pd-20 { padding: 20px; }
		.pd-ltr-20 { padding: 0; }
		.h-100 { height: 100%; }
		.fw-semibold { font-weight: 600; }
		.ms-3 { margin-left: 1rem; }
		.text-decoration-none { text-decoration: none; }
		.min-height-200px { min-height: 200px; }
		.flash-notification { margin-bottom: 16px; }
		.alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 12px; }
		.alert-danger { background: #fde8e8; border: 1px solid #f5c2c2; color: #842029; }
		.alert-success { background: #e6f4ea; border: 1px solid #a3d9b1; color: #1e5c2e; }
		.alert-warning { background: #fff4d6; border: 1px solid #ffe08a; color: #7a5a00; }
		code { background: #eef1f4; padding: 1px 5px; border-radius: 3px; }
		@media (max-width: 600px) {
			.col-md-3, .col-md-4 { flex-basis: 100%; }
		}
		@media (max-width: 760px) {
			.sidebar { position: static; width: auto; }
			.header, .main-container { margin-left: 0; }
		}
	</style>
	<?php endif; ?>
	<?php if (defined('PARTICULARITE_PAGE_HAUT')) { echo PARTICULARITE_PAGE_HAUT; } ?>
</head>
