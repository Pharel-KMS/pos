<?php
/** @var int $days */
/** @var array $dormant */
?>
<div class="container">
  <h2><?= e($title) ?></h2>
  <p class="text-muted">Répertorie les références sans aucune vente sur la période définie (<?=e($days)?> jours par défaut). Permet d'identifier les actions promotionnelles ciblées.</p>

  <form class="card filter-card" method="get" action="<?=e(base_url('index.php'))?>" style="margin-top:16px">
    <input type="hidden" name="route" value="/reports/stock-dormant">
    <div class="filter-row">
      <div class="field"><label>Jours sans vente</label><input type="number" name="days" value="<?=e($days)?>" min="1"></div>
      <button class="btn btn-primary" type="submit"><?=ui_icon('search')?> Filtrer</button>
    </div>
  </form>

  <div class="card scroll-x" style="margin-top:12px">
  <table class="data-table">
    <thead><tr>
      <th>Produit</th><th>Référence</th><th>Qualité</th><th>Taille</th><th>Lace</th><th>Couleur</th><th>Quantité</th><th>Valeur coût</th><th>Jours sans vente</th>
    </tr></thead>
    <tbody>
    <?php if(!empty($dormant)): foreach($dormant as $r): ?>
      <tr>
        <td><?=e($r['name'])?></td>
        <td><?=e($r['sku'] ?: '-')?></td>
        <td><?=e($r['quality'] ?? '-')?></td>
        <td><?=e($r['length'] ?? '-')?></td>
        <td><?=e($r['lace_type'] ?? '-')?></td>
        <td><span class="color-swatch" style="background:<?=e($r['hex_code'] ?? '#ccc')?>"></span> <?=e($r['color'] ?? '-')?></td>
        <td><strong><?=e(rtrim(rtrim(number_format((float)$r['qty'],3,'.',''),'0'),'.'))?> <?=e($r['unit'])?></strong></td>
        <td><?=e(number_format((float)$r['cost_value'], 0, ',', ' '))?> FCFA</td>
        <td><?=e((int)$r['days_no_sale'])?> jours</td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="9"><div class="empty-state"><strong>Aucun stock dormant.</strong></div></td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
