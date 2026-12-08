<?php
/** Pagination. Variables : $page, $pages, $lien (fonction int => adresse). */
if ($pages <= 1) {
    return;
}
$debut = max(1, $page - 2);
$fin = min($pages, $page + 2);
?>
<nav class="pagination" aria-label="Pages">
  <?php if ($page > 1): ?><a href="<?= e($lien($page - 1)) ?>" aria-label="Page précédente"><?= icon('arrow-left', 16) ?></a><?php endif; ?>
  <?php if ($debut > 1): ?><a href="<?= e($lien(1)) ?>">1</a><?php if ($debut > 2): ?><span>…</span><?php endif; ?><?php endif; ?>
  <?php for ($i = $debut; $i <= $fin; $i++): ?>
    <?php if ($i === $page): ?><span class="is-current" aria-current="page"><?= $i ?></span>
    <?php else: ?><a href="<?= e($lien($i)) ?>"><?= $i ?></a><?php endif; ?>
  <?php endfor; ?>
  <?php if ($fin < $pages): ?><?php if ($fin < $pages - 1): ?><span>…</span><?php endif; ?><a href="<?= e($lien($pages)) ?>"><?= $pages ?></a><?php endif; ?>
  <?php if ($page < $pages): ?><a href="<?= e($lien($page + 1)) ?>" aria-label="Page suivante"><?= icon('arrow-right', 16) ?></a><?php endif; ?>
</nav>
