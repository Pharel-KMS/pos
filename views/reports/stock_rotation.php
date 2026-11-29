<?php
/** @var string $start */
/** @var string $end */
/** @var array $rotation */
?>
<div class="container">
  <h2><?= e($title) ?></h2>
  <p class="text-muted">Mesure la vitesse d'écoulement des articles pour distinguer les références à forte demande de celles qui stagnent. Période: <?=e($start)?> à <?=e($end)?>.</p>

  <div class="card scroll-x" style="margin-top:16px">
  <table class="data-table">
    <thead><tr>
      <th>Produit</th><th>Référence</th><th>Unité</th><th>Quantité vendue</th><th>Chiffre d'affaires</th><th>Coût</th><th>Marge</th>
    </tr></thead>
    <tbody>
    <?php if(!empty($rotation)): foreach($rotation as $r): ?>
      <tr>
        <td><?=e($r['product'])?></td>
        <td><?=e($r['sku'] ?: '-')?></td>
        <td><?=e($r['unit'] ?? 'unit')?></td>
        <td><strong><?=e(rtrim(rtrim(number_format((float)$r['qty'],3,'.',''),'0'),'.'))?></strong></td>
        <td><?=e(number_format((float)$r['sales'], 0, ',', ' '))?> FCFA</td>
        <td><?=e(number_format((float)$r['cost'], 0, ',', ' '))?> FCFA</td>
        <td><?=e(number_format((float)$r['margin'], 0, ',', ' '))?> FCFA</td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="7"><div class="empty-state"><strong>Aucune vente sur la période.</strong></div></td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
