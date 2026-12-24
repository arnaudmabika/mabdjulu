<div class="page-header">
	<div class="row">
		<div class="col-md-12">
			<h2 class="h4 mb-1"><?= laLang('bienvenue'); ?></h2>
			<p class="text-muted mb-0">
				<?= laLang('accueil_application_prete'); ?>
			</p>
		</div>
	</div>
</div>

<div class="row cartes-accueil">
	<div class="col-md-3 mb-20">
		<div class="card-box pd-20 h-100">
			<h3 class="h6 mb-2"><?= laLang('accueil_controleurs'); ?></h3>
			<p class="text-muted small mb-0">
				<?= laLang('accueil_controleurs_texte'); ?>
			</p>
		</div>
	</div>
	<div class="col-md-3 mb-20">
		<div class="card-box pd-20 h-100">
			<h3 class="h6 mb-2"><?= laLang('accueil_vues'); ?></h3>
			<p class="text-muted small mb-0">
				<?= laLang('accueil_vues_texte'); ?>
			</p>
		</div>
	</div>
	<div class="col-md-3 mb-20">
		<div class="card-box pd-20 h-100">
			<h3 class="h6 mb-2"><?= laLang('accueil_modeles'); ?></h3>
			<p class="text-muted small mb-0">
				<?= laLang('accueil_modeles_texte'); ?>
			</p>
		</div>
	</div>
	<div class="col-md-3 mb-20">
		<div class="card-box pd-20 h-100">
			<h3 class="h6 mb-2"><?= laLang('accueil_base_de_donnees'); ?></h3>
			<p class="text-muted small mb-0">
				<?= laLang('accueil_base_texte'); ?>
			</p>
		</div>
	</div>
</div>

<div class="card-box pd-20 mb-30">
	<h3 class="h6 mb-3"><?= laLang('accueil_demarrer'); ?></h3>
	<ul class="mb-0 small">
		<li><strong><?= laLang('accueil_creer_tout'); ?></strong><code>php mabika create all:Nom-du-controleur</code></li>
		<li><?= laLang('accueil_creer_migration'); ?><code>php mabika create migration:NomDeLaMigration</code></li>
		<li><?= laLang('accueil_appliquer_migrations'); ?><code>php mabika migrate</code> puis <code>php mabika app</code></li>
		<li><?= laLang('accueil_configurer_url'); ?><code>app/AppConfigurations.php</code></li>
	</ul>
</div>
