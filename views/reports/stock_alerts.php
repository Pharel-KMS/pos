<?php
/** @var float $threshold */
/** @var array $alerts */
?>
<div class="container">
  <h2><?= e($title) ?></h2>
  <p class="text-muted">Surveille les niveaux de stock par rapport aux seuils minimaux paramétrés. Liste de commande fournisseur triée par priorité.</p>

  <form class="card filter-card" method="get" action="<?=e(base_url('index.php'))?>" style="margin-top:16px">
    <input type="hidden" name="route" value="/reports/stock-alerts">
    <div class="filter-row">
      <div class="field"><label>Seuil critique (pièces)</label><input type="number" name="threshold" value="<?=e($threshold)?>" min="0"></div>
      <button class="btn btn-primary" type="submit"><?=ui_icon('alert-triangle')?> Filtrer</button>
    </div>
  </form>

  <div class="card scroll-x" style="margin-top:12px">
  <table class="data-table">
    <thead><tr>
      <th>Produit</th><th>Qualité</th><th>Taille</th><th>Lace</th><th>Couleur</th><th>Lieu</th><th>Disponible</th><th>Coût unitaire</th><th>Priorité</th>
    </tr></thead>
    <tbody>
    <?php if(!empty($alerts)): foreach($alerts as $r): ?>
      <tr>
        <td><strong><?=e($r['name'])?></strong></td>
        <td><?=e($r['quality'] ?? '-')?></td>
        <td><?=e($r['length'] ?? '-')?></td>
        <td><?=e($r['lace_type'] ?? '-')?></td>
        <td><span class="color-swatch" style="background:<?=e($r['hex_code'] ?? '#ccc')?>"></span> <?=e($r['color'] ?? '-')?></td>
        <td><?=e($r['location'])?></td>
        <td><strong class="text-danger"><?=e(rtrim(rtrim(number_format((float)$r['qty'],3,'.',''),'0'),'.'))?> <?=e($r['unit'])?></strong></td>
        <td><?=e(number_format((float)$r['cost_price'], 0, ',', ' '))?> FCFA</td>
        <td><span class="badge badge-danger">URGENT</span></td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="9"><div class="empty-state"><strong>Aucune alerte de rupture.</strong></div></td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
