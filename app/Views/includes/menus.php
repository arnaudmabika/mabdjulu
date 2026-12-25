<?php
/**
 * Menu principal et en-tête de l'application.
 *
 * Zone personnalisable : ajoutez ici les entrées de votre application.
 * Les liens ne doivent viser que des routes réellement déclarées
 * (contrôleur/méthode) afin d'éviter les liens morts.
 */

$app ??= new \App\Controllers\BaseControllers();
$pageLogin  = (bool) \constant(\App\AppConfigurations::class . '::PAGE_LOGIN');
$connecte   = $pageLogin && \getSess('CONNEXION') === 'oui';
$nomCompte  = trim((string) (\getSess('name_user') ?? ''));
$classePage = strtolower($app->classe());
$langueSession = \App\Perso\Language::langueCourante();

// Messages flash (succès, erreur, erreur de formulaire) affichés une seule fois.
$flashMessages = [];
if (hasFlash('notifs_gritter')) {
	$flashMessages[] = \App\Perso\ErreursPerso::succes((string) getFlash('notifs_gritter'));
}
if (hasFlash('erreur_mix')) {
	$flashMessages[] = (string) getFlash('erreur_mix');
} elseif (hasFlash('notifs_gritter_error')) {
	$flashMessages[] = \App\Perso\ErreursPerso::danger((string) getFlash('notifs_gritter_error'));
}
if (hasFlash('erreur')) {
	$flashMessages[] = (string) getFlash('erreur');
}
?>
<body class="defaut-bg">
	<!-- BARRE LATÉRALE -->
	<div class="sidebar">
		<div class="scrollbar-inner sidebar-wrapper">
			<div class="brand-logo">
				<a href="<?= $app->base_url('accueil'); ?>" class="text-decoration-none">
					<span class="dark-logo" style="font-weight:700;font-size:1.1rem;">
						<?= htmlspecialchars(\App\AppConfigurations::NOM_APPLICATION, ENT_QUOTES, 'UTF-8'); ?>
					</span>
				</a>
			</div>
			<ul class="nav">
				<li class="nav-item <?= $classePage === 'accueil' ? 'active' : ''; ?>">
					<a class="nav-link" href="<?= $app->base_url('accueil'); ?>">
						<i class="dw dw-home"></i>
						<span class="nav-link-text"><?= laLang('accueil'); ?></span>
					</a>
				</li>
				<?php
				// MabDJULU 1.3 : entrées de menu déclarées par les modules actifs.
				if (class_exists(\MabDJULU\ModuleKit\Registre::class)) {
					foreach (\MabDJULU\ModuleKit\Registre::obtenir()->menu() as $entreeModule) {
						if (!$connecte && $pageLogin) {
							continue;
						}
						$routeModule = strtolower((string) strtok($entreeModule['route'], '/'));
						?>
				<li class="nav-item <?= $classePage === $routeModule ? 'active' : ''; ?>">
					<a class="nav-link" href="<?= $app->base_url($entreeModule['route']); ?>">
						<i class="dw dw-menu"></i>
						<span class="nav-link-text"><?= laLang($entreeModule['cle']); ?></span>
					</a>
				</li>
				<?php
					}
				}
				?>
				<?php if ($connecte) { ?>
				<li class="nav-item">
					<form method="post" action="<?= $app->base_url('login/logout'); ?>" style="margin:0;">
						<input type="hidden" name="le__csrf" value="<?= htmlspecialchars(session()->csrfToken(), ENT_QUOTES, 'UTF-8'); ?>" />
						<button type="submit" class="nav-link" style="width:100%;border:0;background:transparent;cursor:pointer;text-align:left;font:inherit;">
							<i class="dw dw-logout"></i>
							<span class="nav-link-text"><?= laLang('deconnexion'); ?></span>
						</button>
					</form>
				</li>
				<?php } elseif ($pageLogin) { ?>
				<li class="nav-item <?= $classePage === 'login' ? 'active' : ''; ?>">
					<a class="nav-link" href="<?= $app->base_url('login'); ?>">
						<i class="dw dw-login"></i>
						<span class="nav-link-text"><?= laLang('connexion'); ?></span>
					</a>
				</li>
				<?php } ?>
				<li class="nav-item">
					<span class="nav-link-text small">
						<a href="<?= $app->base_url('accueil/langue/fr'); ?>" class="<?= $langueSession === 'fr' ? 'font-weight-bold' : ''; ?>"><?= laLang('francais_court'); ?></a>
						|
						<a href="<?= $app->base_url('accueil/langue/en'); ?>" class="<?= $langueSession === 'en' || $langueSession === 'us' ? 'font-weight-bold' : ''; ?>"><?= laLang('anglais_court'); ?></a>
					</span>
				</li>
			</ul>
		</div>
	</div>

	<!-- EN-TÊTE -->
	<div class="header">
		<div class="header-left">
			<div class="menu-icon dw dw-menu" role="button" tabindex="0" aria-label="<?= laLang('menu_afficher'); ?>"></div>
			<div class="header-search">
				<span class="ms-3 fw-semibold"><?= htmlspecialchars((string) ($titre ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
			</div>
		</div>
		<div class="header-right">
			<div class="user-info-dropdown">
				<span class="text-muted small">
					<?= $connecte
						? htmlspecialchars($nomCompte !== '' ? $nomCompte : laLang('utilisateur'), ENT_QUOTES, 'UTF-8')
						: laLang('menu_invite'); ?>
				</span>
			</div>
		</div>
	</div>

	<!-- CONTENU -->
	<div class="main-container">
		<div class="pd-ltr-20">
			<?php foreach ($flashMessages as $flashHtml): ?>
				<div class="flash-notification"><?= $flashHtml ?></div>
			<?php endforeach; ?>
			<div class="min-height-200px">
