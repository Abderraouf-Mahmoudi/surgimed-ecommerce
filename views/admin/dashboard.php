<?php $max = max(1, max(array_column($chart, 't'))); ?>
<div class="kpis">
  <div class="kpi"><span class="kpi-ico c1"><?= icon('cash') ?></span><div><small>Chiffre d'affaires (30 j)</small><strong><?= money($stats['revenue']) ?></strong></div></div>
  <div class="kpi"><span class="kpi-ico c2"><?= icon('cart') ?></span><div><small>Commandes (30 j)</small><strong><?= $stats['orders'] ?></strong></div></div>
  <div class="kpi"><span class="kpi-ico c3"><?= icon('doc') ?></span><div><small>Demandes de devis (30 j)</small><strong><?= $stats['quotes'] ?></strong></div></div>
  <div class="kpi"><span class="kpi-ico c4"><?= icon('users') ?></span><div><small>Clients inscrits</small><strong><?= $stats['customers'] ?></strong></div></div>
</div>

<div class="grid-2">
  <div class="panel">
    <div class="panel-head"><h3>Ventes des 30 derniers jours</h3></div>
    <div class="chart" role="img" aria-label="Ventes par jour">
      <?php foreach ($chart as $c): ?>
      <div class="bar" style="--h: <?= round($c['t'] / $max * 100, 1) ?>%" data-tip="<?= e(date('d/m', strtotime($c['d'])) . ' : ' . money($c['t']) . ' (' . $c['n'] . ' cmd)') ?>"><i></i></div>
      <?php endforeach; ?>
    </div>
    <div class="chart-legend"><span><?= date('d/m', strtotime($chart[0]['d'])) ?></span><span>Aujourd'hui</span></div>
  </div>
  <div class="panel">
    <div class="panel-head"><h3>Catalogue</h3><a href="<?= url('admin/produits/nouveau') ?>" class="btn btn-sm btn-outline"><?= icon('plus', 'ico sm') ?> Ajouter</a></div>
    <div class="mini-stats">
      <a href="<?= url('admin/produits') ?>"><strong><?= $stats['products'] ?></strong><span>articles</span></a>
      <a href="<?= url('admin/produits', ['f' => 'promo']) ?>"><strong><?= $stats['on_sale'] ?></strong><span>en promotion</span></a>
      <a href="<?= url('admin/produits', ['f' => 'devis']) ?>"><strong><?= $stats['quote_products'] ?></strong><span>sur devis</span></a>
    </div>
    <h4 class="mt">Les plus consultés</h4>
    <?php foreach ($topProducts as $p): ?>
    <a class="row-link" href="<?= url('admin/produits/' . $p['id']) ?>"><img src="<?= product_main_image($p) ?>" alt=""><span class="grow"><?= e($p['name']) ?></span><em><?= (int)$p['views'] ?> vues</em></a>
    <?php endforeach; ?>
  </div>
</div>

<div class="grid-2">
  <div class="panel">
    <div class="panel-head"><h3>Dernières commandes</h3><a href="<?= url('admin/commandes') ?>">Tout voir →</a></div>
    <?php if ($recentOrders): ?>
    <table class="tbl"><tbody>
      <?php foreach ($recentOrders as $o): [$sl, $sc] = order_status_label($o['status']); ?>
      <tr onclick="location.href='<?= url('admin/commandes/' . $o['id']) ?>'" class="clickable"><td><strong><?= e($o['order_number']) ?></strong><br><small class="muted"><?= e($o['first_name'] . ' ' . $o['last_name']) ?></small></td><td><?= money($o['total']) ?></td><td><span class="pill pill-<?= $sc ?>"><?= $sl ?></span></td></tr>
      <?php endforeach; ?>
    </tbody></table>
    <?php else: ?><p class="muted">Aucune commande pour le moment.</p><?php endif; ?>
  </div>
  <div class="panel">
    <div class="panel-head"><h3>Dernières demandes de devis</h3><a href="<?= url('admin/devis') ?>">Tout voir →</a></div>
    <?php if ($recentQuotes): ?>
    <table class="tbl"><tbody>
      <?php foreach ($recentQuotes as $q): [$ql, $qc] = quote_status_label($q['status']); ?>
      <tr onclick="location.href='<?= url('admin/devis/' . $q['id']) ?>'" class="clickable"><td><strong><?= e($q['name']) ?></strong><br><small class="muted"><?= e($q['company'] ?: $q['email']) ?></small></td><td><?= (int)$q['nb'] ?> produit(s)</td><td><span class="pill pill-<?= $qc ?>"><?= $ql ?></span></td></tr>
      <?php endforeach; ?>
    </tbody></table>
    <?php else: ?><p class="muted">Aucune demande pour le moment.</p><?php endif; ?>
  </div>
</div>
