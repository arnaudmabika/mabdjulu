<?php
/**
 * Vue principale du module Messagerie.
 * Bootstrap 5 + HTMX + CSS : aucun build JavaScript.
 */
$assetHtmx = dirname(__DIR__, 3) . '/public/assets/js/htmx.min.js';
$urlEnvoyer = $app->base_url('messagerie/envoyer');
$urlListe = $app->base_url('messagerie/liste');
$jeton = session()->csrfToken();
?>
<div class="page-header">
	<h2 class="h4 mb-1"><?= laLang('messagerie_titre'); ?></h2>
	<p class="text-muted mb-0"><?= laLang('messagerie_intro'); ?></p>
</div>

<?php if (is_file($assetHtmx)): ?>
<script src="<?= $app->assets('js/htmx.min.js'); ?>" defer></script>
<?php endif; ?>

<div class="card-box pd-20 mb-20 messagerie-module">
	<form class="messagerie-form mb-3" method="post" action="<?= htmlspecialchars($urlEnvoyer, ENT_QUOTES, 'UTF-8'); ?>"
		hx-post="<?= htmlspecialchars($urlEnvoyer, ENT_QUOTES, 'UTF-8'); ?>"
		hx-target="#messagerie-liste" hx-swap="innerHTML">
		<input type="hidden" name="le__csrf" value="<?= htmlspecialchars($jeton, ENT_QUOTES, 'UTF-8'); ?>" />
		<div class="row">
			<div class="col-md-4 mb-2">
				<label class="form-label small" for="messagerie-auteur"><?= laLang('messagerie_auteur'); ?></label>
				<input class="form-control" type="text" id="messagerie-auteur" name="auteur" maxlength="120"
					value="<?= htmlspecialchars((string) (getSess('name_user') ?? ''), ENT_QUOTES, 'UTF-8'); ?>" />
			</div>
			<div class="col-md-8 mb-2">
				<label class="form-label small" for="messagerie-contenu"><?= laLang('messagerie_contenu'); ?></label>
				<input class="form-control" type="text" id="messagerie-contenu" name="contenu" maxlength="2000" required />
			</div>
		</div>
		<button class="btn btn-primary btn-sm" type="submit"><?= laLang('messagerie_envoyer'); ?></button>
	</form>

	<div id="messagerie-liste" hx-get="<?= htmlspecialchars($urlListe, ENT_QUOTES, 'UTF-8'); ?>" hx-trigger="load" hx-swap="innerHTML">
		<?php require __DIR__ . '/liste_vue.php'; ?>
	</div>
</div>
