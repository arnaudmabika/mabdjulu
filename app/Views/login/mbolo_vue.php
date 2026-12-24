<?php
$titre = $titre ?? \App\AppConfigurations::NOM_APPLICATION;
$app ??= new \App\Controllers\BaseControllers();
$post ??= post();
?><!DOCTYPE html>
<html lang="<?= htmlspecialchars(\App\Perso\Language::langueCourante(), ENT_QUOTES, 'UTF-8'); ?>">
<head>
	<meta charset="utf-8" />
	<title><?= $titre; ?></title>
	<meta content="width=device-width, initial-scale=1.0" name="viewport" />
	<meta content="MabDJULU | Framework PHP orienté développement rapide" name="description" />
	<meta content="Arnaud MABIKA MBOUMBA" name="author" />
	<link rel="shortcut icon" type="image/png" href="<?= $app->images('favicon.png'); ?>" />
	<?php $assetsLogin = dirname(__DIR__, 3) . '/public/assets/'; ?>
	<?php if (is_file($assetsLogin . 'css/theme.css')): ?>
	<link rel="stylesheet" href="<?= $app->assets('css/theme.css'); ?>" />
	<?php endif; ?>
	<style>
		*, *::before, *::after { box-sizing: border-box; }
		body {
			margin: 0;
			min-height: 100vh;
			display: flex;
			align-items: center;
			justify-content: center;
			background: linear-gradient(160deg, #242124 0%, #3a373a 55%, #57889c 130%);
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
		}
		.login-card {
			width: 100%;
			max-width: 420px;
			background: #fff;
			border: none;
			border-radius: .5rem;
			box-shadow: 0 12px 40px rgba(0, 0, 0, .45);
			overflow: hidden;
		}
		.login-card label { color: #212529; }
		.login-card .card-header {
			background: #242124;
			color: #fff;
			text-align: center;
			padding: 1.4rem 1rem;
			border-bottom: none;
		}
		.login-card .card-header .logo {
			font-size: 1.35rem;
			font-weight: 700;
			letter-spacing: .02em;
		}
		.login-card .card-header .logo span { color: #7fb2c6; }
		.login-card .card-header small {
			display: block;
			margin-top: .25rem;
			color: #b9b9b9;
			text-transform: uppercase;
			font-size: .68rem;
			letter-spacing: .14em;
		}
		.login-card .card-body { padding: 2rem 1.75rem; color: #212529; }
				.login-card .form-control { border-radius: .25rem; padding: .6rem .85rem; }
		.login-card .input-group-text { background: #f4f5f7; border-right: 0; }
		/* Repli sans Bootstrap ni Font Awesome (absents) : équivalents des classes
		   utilisées par le formulaire. theme.css ne charge plus aucune image. */
		.login-card .container { width: 100%; max-width: 420px; margin: 0 auto; padding: 1rem; }
		.login-card .row { display: block; }
		.login-card .form-group { margin-bottom: 1rem; }
		.login-card .form-group label { display: block; margin-bottom: .5rem; font-weight: 700; }
		.login-card .input-group { display: flex; align-items: stretch; width: 100%; }
		.login-card .input-group-prepend { display: flex; flex: 0 0 auto; }
		body > .container { width: 100%; max-width: 420px; margin: 0 auto; padding: 1rem; }
		body > .container .row { display: block; }
		.login-card .form-control { flex: 1 1 auto; min-width: 0; width: 100%; font: inherit; color: #212529; background: #fff; border: 1px solid #ced4da; }
		.login-card .form-control:focus { outline: 0; border-color: #86b7d1; box-shadow: 0 0 0 .2rem rgba(87, 136, 156, .25); }
		.login-card .btn { display: inline-block; font: inherit; text-align: center; vertical-align: middle; cursor: pointer; border: 1px solid transparent; }
		.login-card .btn-block { display: block; width: 100%; }
		.login-card .btn-login { background: #57889c; border-color: #446c7c; color: #fff;
			border-radius: .25rem; padding: .6rem 1rem; font-weight: 600;
		}
		.login-card .btn-login:hover { background: #446c7c; border-color: #38596a; color: #fff; }
		.login-credentials {
			background: #f8f9fa; border: 1px dashed #dee2e6; border-radius: .25rem;
			font-size: .8rem; padding: .55rem .75rem; color: #495057;
		}
		.login-credentials code { color: #446c7c; }
		.login-card .fa::before { display: inline-block; width: 1em; text-align: center; margin-right: .35em; font-style: normal; }
		.login-card .fa-envelope::before { content: "\2709"; }
		.login-card .fa-key::before { content: "\26BF"; }
		.login-card .fa-sign-in::before { content: "\2192"; }
		.login-note { color: rgba(255, 255, 255, .75); text-align: center; margin: 1rem 0 0; font-size: .85rem; }
		.login-langues { color: #fff; font-size: .85rem; }
		.login-langues a { color: #dbe9ef; text-decoration: underline; }
		.login-langues a.font-weight-bold { color: #fff; font-weight: 700; }
	</style>
</head>
<body>
	<div class="container">
		<div class="row justify-content-center">
			<div class="col-12 col-sm-9 col-md-7 col-lg-5">
				<div class="card login-card">
					<div class="card-header">
						<div class="logo"><?= htmlspecialchars(\App\AppConfigurations::NOM_APPLICATION, ENT_QUOTES, 'UTF-8'); ?></div>
						<small><?= laLang('connexion_titre_court'); ?></small>
					</div>
					<div class="card-body">
						<?php if (hasFlash('error_login')): ?>
							<div class="py-2"><?= getFlash('error_login'); ?></div>
						<?php endif; ?>
						<?php
						$form = form();
						$form->ajoutForm('', 'POST', null, '');
						?>
						<div class="form-group mb-3">
							<label class="font-weight-bold" for="emailUser"><?= laLang('connexion_adresse_email'); ?></label>
							<div class="input-group">
								<div class="input-group-prepend">
									<span class="input-group-text" aria-hidden="true"><i class="fa fa-envelope"></i></span>
								</div>
								<input type="email" class="form-control" id="emailUser" name="emailUser"
									placeholder="<?= laLang('connexion_email_exemple'); ?>" required autofocus
									value="<?= secure($post->get('emailUser')); ?>" />
							</div>
						</div>
						<div class="form-group mb-4">
							<label class="font-weight-bold" for="passwordUser"><?= laLang('mot_de_passe'); ?></label>
							<div class="input-group">
								<div class="input-group-prepend">
									<span class="input-group-text" aria-hidden="true"><i class="fa fa-key"></i></span>
								</div>
								<input type="password" class="form-control" id="passwordUser" name="passwordUser"
									placeholder="<?= laLang('connexion_mot_de_passe_exemple'); ?>" required minlength="6" />
							</div>
						</div>
						<button type="submit" name="seConnecter" value="1" class="btn btn-login btn-block">
							<i class="fa fa-sign-in"></i>&nbsp; <?= laLang('connecter'); ?>
						</button>
						<?php $form->afficherForm(); ?>
					</div>
				</div>
				<p class="login-note">
					<?= htmlspecialchars(\App\AppConfigurations::NOM_APPLICATION, ENT_QUOTES, 'UTF-8'); ?> — framework PHP
				</p>
				<?php $langueCourante = \App\Perso\Language::langueCourante(); ?>
				<p class="text-center login-langues mt-2 mb-0">
					<a href="<?= $app->base_url('login/langue/fr'); ?>" class="<?= $langueCourante === 'fr' ? 'font-weight-bold' : ''; ?>"><?= laLang('francais_court'); ?></a>
					|
					<a href="<?= $app->base_url('login/langue/en'); ?>" class="<?= $langueCourante === 'en' || $langueCourante === 'us' ? 'font-weight-bold' : ''; ?>"><?= laLang('anglais_court'); ?></a>
				</p>
			</div>
		</div>
	</div>
</body>
</html>
