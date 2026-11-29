<?php
/** @var array $locations */
/** @var int $location */
/** @var string $q */
/** @var array $onHand */
/** @var array $valuation */
?>
<div class="container">
  <h2><?= e($title) ?></h2>
  <p class="text-muted">Photographie instantanée des quantités physiquement présentes et de la valeur financière immobilisée.</p>

  <div class="row">
    <div class="col-md-3"><div class="card stat-card"><div class="card-body"><div class="small text-muted">Valeur coût stock</div><div class="h3"><?= number_format((float)($valuation['cost'] ?? 0), 0, ',', ' ') ?> FCFA</div></div></div></div>
    <div class="col-md-3"><div class="card stat-card"><div class="card-body"><div class="small text-muted">Valeur de vente potentielle</div><div class="h3"><?= number_format((float)($valuation['retail'] ?? 0), 0, ',', ' ') ?> FCFA</div></div></div></div>
    <div class="col-md-3"><div class="card stat-card"><div class="card-body"><div class="small text-muted">Quantité totale en pièces</div><div class="h3"><?= number_format((float)($valuation['qty'] ?? 0), 0, ',', ' ') ?></div></div></div></div>
    <div class="col-md-3"><div class="card stat-card"><div class="card-body"><div class="small text-muted">Références en stock</div><div class="h3"><?= e(count($onHand)) ?></div></div></div></div>
  </div>

  <form class="card filter-card" method="get" action="<?=e(base_url('index.php'))?>" style="margin-top:16px">
    <input type="hidden" name="route" value="/reports/stock-state">
    <div class="filter-row">
      <div class="field"><label>Stock place</label><select name="location"><?php foreach($locations as $l):?><option value="<?=e($l['id'])?>" <?=$location==(int)$l['id']?'selected':''?>><?=e($l['name'])?></option><?php endforeach;?></select></div>
      <div class="field"><label>Recherche</label><input name="q" value="<?=e($q)?>" placeholder="Nom, SKU, couleur, taille…"></div>
      <button class="btn btn-primary" type="submit"><?=ui_icon('search')?> Filtrer</button>
    </div>
  </form>

  <div class="card scroll-x" style="margin-top:12px">
  <table class="data-table">
    <thead><tr>
      <th>Lieu</th><th>Produit</th><th>Qualité</th><th>Taille</th><th>Lace</th><th>Couleur</th><th>Disponible</th><th>Coût unitaire</th><th>Valeur coût</th><th>Valeur vente</th>
    </tr></thead>
    <tbody>
    <?php if(!empty($onHand)): foreach($onHand as $r): ?>
      <tr>
        <td><?=e($r['location'])?></td>
        <td><?=e($r['product'])?></td>
        <td><?=e($r['quality'] ?? '-')?></td>
        <td><?=e($r['length'] ?? '-')?></td>
        <td><?=e($r['lace_type'] ?? '-')?></td>
        <td><span class="color-swatch" style="background:<?=e($r['hex_code'] ?? '#ccc')?>"></span> <?=e($r['color'] ?? '-')?></td>
        <td><strong><?=e(rtrim(rtrim(number_format((float)$r['qty'],3,'.',''),'0'),'.'))?> <?=e($r['unit'])?></strong></td>
        <td><?=e(number_format((float)$r['cost_price'], 0, ',', ' '))?> FCFA</td>
        <td><?=e(number_format((float)$r['cost_value'], 0, ',', ' '))?> FCFA</td>
        <td><?=e(number_format((float)$r['retail_value'], 0, ',', ' '))?> FCFA</td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="10"><div class="empty-state"><strong>Aucun produit en stock.</strong></div></td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
