<?php if (($pg['pages'] ?? 1) > 1): ?>
<nav class="pagination">
  <?php for ($i = 1; $i <= $pg['pages']; $i++): ?>
    <?php if ($i == 1 || $i == $pg['pages'] || abs($i - $pg['page']) <= 2): ?><a href="<?= e(page_link($i)) ?>" class="<?= $i == $pg['page'] ? 'active' : '' ?>"><?= $i ?></a>
    <?php elseif (abs($i - $pg['page']) == 3): ?><span>…</span><?php endif; ?>
  <?php endfor; ?>
</nav>
<?php endif; ?>
<p class="muted small center"><?= (int)($pg['total'] ?? 0) ?> élément(s)</p>
