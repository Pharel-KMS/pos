<?php
/** @var string $start */
/** @var string $end */
/** @var array $counts */
/** @var float $totalDiff */
?>
<div class="container">
  <h2><?= e($title) ?></h2>
  <p class="text-muted">Confrontation du stock théorique enregistré dans le POS avec le comptage physique réel. Période: <?=e($start)?> à <?=e($end)?>.</p>

  <div class="row">
    <div class="col-md-3"><div class="card stat-card"><div class="card-body"><div class="small text-muted">Écart total (valeur)</div><div class="h3 text-<?=(float)$totalDiff<0?'danger':((float)$totalDiff>0?'success':'muted')?>"><?=e(number_format((float)$totalDiff, 0, ',', ' '))?> FCFA</div></div></div></div>
  </div>

  <div class="card scroll-x" style="margin-top:16px">
  <table class="data-table">
    <thead><tr>
      <th>Date</th><th>Produit</th><th>Lieu</th><th>Théorique</th><th>Compté</th><th>Écart</th><th>Valeur écart</th><th>Compté par</th>
    </tr></thead>
    <tbody>
    <?php if(!empty($counts)): foreach($counts as $r): ?>
      <tr>
        <td><?=e($r['created_at'])?></td>
        <td><?=e($r['product'])?> (<?=e($r['sku'] ?: '-')?>)</td>
        <td><?=e($r['location'])?></td>
        <td><?=e(rtrim(rtrim(number_format((float)$r['expected_qty'],3,'.',''),'0'),'.'))?></td>
        <td><?=e(rtrim(rtrim(number_format((float)$r['counted_qty'],3,'.',''),'0'),'.'))?></td>
        <td class="<?=(float)$r['difference_qty']>0?'text-success':((float)$r['difference_qty']<0?'text-danger':'')?>">
          <?=e(rtrim(rtrim(number_format((float)$r['difference_qty'],3,'.',''),'0'),'.'))?>
        </td>
        <td><?=e(number_format((float)$r['value_difference'], 0, ',', ' '))?> FCFA</td>
        <td><?=e($r['counted_by'])?></td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="8"><div class="empty-state"><strong>Aucun comptage sur la période.</strong></div></td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
