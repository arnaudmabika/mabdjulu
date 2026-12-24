<?php
/**
 * Rendu de la pagination (fragment thémable).
 *
 * Variables attendues : $totalPages, $currentPage, $range, $prev, $next,
 * $urls (numéro de page => URL déjà construite).
 */
$esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$precedent = function_exists('laLang') ? laLang('pagination_precedent') : 'Précédent';
$suivant = function_exists('laLang') ? laLang('pagination_suivant') : 'Suivant';
/** @var int|null $prev */
$prev = $prev ?? null;
/** @var int|null $next */
$next = $next ?? null;
/** @var int $currentPage */
$currentPage = $currentPage ?? 1;
/** @var list<int|string> $range */
$range = $range ?? [];
/** @var array<int, string> $urls */
$urls = $urls ?? [];
?>
<div class="dataTables_paginate paging_simple_numbers">
	<ul class="pagination">
		<?php if ($prev !== null): ?>
		<li class="paginate_button page-item previous">
			<a href="<?= $esc((string) ($urls[$prev] ?? '#')) ?>" class="page-link" aria-label="<?= $esc($precedent) ?>">
				<i class="ion-chevron-left" aria-hidden="true"></i><span class="sr-only"><?= $esc($precedent) ?></span>
			</a>
		</li>
		<?php else: ?>
		<li class="paginate_button page-item previous disabled">
			<a href="#" class="page-link" aria-label="<?= $esc($precedent) ?>">
				<i class="ion-chevron-left" aria-hidden="true"></i><span class="sr-only"><?= $esc($precedent) ?></span>
			</a>
		</li>
		<?php endif; ?>

		<?php foreach ($range as $page): ?>
			<?php if ($page === '...'): ?>
			<li class="paginate_button page-item disabled"><span class="page-link">...</span></li>
			<?php else: ?>
			<li class="paginate_button page-item <?= $page == $currentPage ? 'active' : '' ?>">
				<a href="<?= $esc((string) ($urls[(int) $page] ?? '#')) ?>" class="page-link"><?= (int) $page ?></a>
			</li>
			<?php endif; ?>
		<?php endforeach; ?>

		<?php if ($next !== null): ?>
		<li class="paginate_button page-item next">
			<a href="<?= $esc((string) ($urls[$next] ?? '#')) ?>" class="page-link" aria-label="<?= $esc($suivant) ?>">
				<i class="ion-chevron-right" aria-hidden="true"></i><span class="sr-only"><?= $esc($suivant) ?></span>
			</a>
		</li>
		<?php else: ?>
		<li class="paginate_button page-item next disabled">
			<a href="#" class="page-link" aria-label="<?= $esc($suivant) ?>">
				<i class="ion-chevron-right" aria-hidden="true"></i><span class="sr-only"><?= $esc($suivant) ?></span>
			</a>
		</li>
		<?php endif; ?>
	</ul>
</div>
