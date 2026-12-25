<?php
/**
 * Fragment HTMX du module Messagerie : liste des messages.
 *
 * @var \App\Controllers\BaseControllers $app
 * @var list<array<string, mixed>> $messages
 */
$messages = is_array($messages ?? null) ? $messages : [];
$jeton = session()->csrfToken();
$urlSupprimer = $app->base_url('messagerie/supprimer');
?>
<div class="messagerie-liste">
	<?php if ($messages === []): ?>
	<p class="text-muted small mb-0"><?= laLang('messagerie_aucun'); ?></p>
	<?php else: ?>
	<div class="table-responsive">
		<table class="table table-sm align-middle mb-0">
			<thead>
				<tr>
					<th scope="col"><?= laLang('messagerie_auteur'); ?></th>
					<th scope="col"><?= laLang('messagerie_contenu'); ?></th>
					<th scope="col"><?= laLang('messagerie_date'); ?></th>
					<th scope="col" class="text-end"><?= laLang('actions'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($messages as $message): ?>
				<tr>
					<td><?= htmlspecialchars((string) ($message['auteur'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
					<td><?= htmlspecialchars((string) ($message['contenu'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
					<td class="small text-muted"><?= htmlspecialchars((string) ($message['cree_le'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
					<td class="text-end">
						<form method="post" action="<?= htmlspecialchars($urlSupprimer . '/' . (int) ($message['id'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"
							hx-post="<?= htmlspecialchars($urlSupprimer . '/' . (int) ($message['id'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"
							hx-target="#messagerie-liste" hx-swap="innerHTML" style="margin:0;">
							<input type="hidden" name="le__csrf" value="<?= htmlspecialchars($jeton, ENT_QUOTES, 'UTF-8'); ?>" />
							<button class="btn btn-outline-danger btn-sm" type="submit"><?= laLang('messagerie_supprimer'); ?></button>
						</form>
					</td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php endif; ?>
</div>
