<?php
$total=count($stock); $out=0; $low=0; $ok=0;
foreach($stock as $s){$qty=(float)$s['qty'];$threshold=(float)$s['low_stock_threshold'];if($qty<=0)$out++;elseif($qty<=$threshold)$low++;else$ok++;}
$locationName=''; foreach($locations as $l){if((int)$l['id']===$location){$locationName=$l['name'];break;}}
?>
<div class="page-head"><div><div class="eyebrow">What stock needs attention?</div><h1>Stock</h1><p class="subtle"><?=e($locationName ?: 'Stock place')?> · <?=e($total)?> tracked product<?=($total===1?'':'s')?></p></div></div>

<!-- Sélecteur de vue d'affichage -->
<div class="card view-selector-card" style="margin-top:12px">
  <form method="get" action="<?=e(base_url('index.php'))?>" class="view-selector-form">
    <input type="hidden" name="route" value="/stock">
    <input type="hidden" name="location" value="<?=e($location)?>">
    <?php if($q!==''):?><input type="hidden" name="q" value="<?=e($q)?>"><?php endif;?>
    <div class="view-selector-tabs">
      <label class="view-tab <?=($view==='matrix'?'active':'')?>">
        <input type="radio" name="view" value="matrix" <?=($view==='matrix'?'checked':'')?>>
        <span><?=ui_icon('table')?> Matrice</span>
      </label>
      <label class="view-tab <?=($view==='table'?'active':'')?>">
        <input type="radio" name="view" value="table" <?=($view==='table'?'checked':'')?>>
        <span><?=ui_icon('list')?> Tableau</span>
      </label>
      <label class="view-tab <?=($view==='cards'?'active':'')?>">
        <input type="radio" name="view" value="cards" <?=($view==='cards'?'checked':'')?>>
        <span><?=ui_icon('image')?> Cartes</span>
      </label>
      <label class="view-tab <?=($view==='tree'?'active':'')?>">
        <input type="radio" name="view" value="tree" <?=($view==='tree'?'checked':'')?>>
        <span><?=ui_icon('menu')?> Arborescence</span>
      </label>
    </div>
  </form>
</div>

<div class="stock-work-grid">
  <a class="stock-work" href="<?=e(url('/purchases/new'))?>"><?=ui_icon('download')?><span><strong>Receive Stock</strong><small>Add stock that arrived from a supplier.</small></span></a>
  <a class="stock-work" href="<?=e(url('/stock/count?location='.$location))?>"><?=ui_icon('check-circle')?><span><strong>Count Stock</strong><small>Enter what you physically see on the shelf or in store.</small></span></a>
  <a class="stock-work" href="<?=e(url('/stock/transfer'))?>"><?=ui_icon('repeat')?><span><strong>Move Stock</strong><small>Move products between store, shop, bar or kitchen.</small></span></a>
  <a class="stock-work" href="<?=e(url('/stock/loss'))?>"><?=ui_icon('alert-triangle')?><span><strong>Loss / Breakage</strong><small>Record damaged, wasted or complimentary stock.</small></span></a>
  <a class="stock-work" href="<?=e(url('/products'))?>"><?=ui_icon('package')?><span><strong>Products</strong><small>Add products, pictures, prices and product codes.</small></span></a>
  <a class="stock-work" href="<?=e(url('/reports/stock'))?>"><?=ui_icon('bar-chart')?><span><strong>Stock Reports</strong><small>See stock value, movement, shortages and low stock.</small></span></a>
</div>

<div class="stock-summary-grid">
  <div class="stock-summary danger"><small>OUT OF STOCK</small><strong><?=e($out)?></strong></div>
  <div class="stock-summary warning"><small>LOW STOCK</small><strong><?=e($low)?></strong></div>
  <div class="stock-summary success"><small>STOCK OK</small><strong><?=e($ok)?></strong></div>
</div>

<form class="card stock-filter-card" method="get" action="<?=e(base_url('index.php'))?>" style="margin-top:12px">
  <input type="hidden" name="route" value="/stock">
  <div class="stock-filter-row">
    <div class="field"><label>Stock place</label><select name="location" data-auto-submit><?php foreach($locations as $l):?><option value="<?=e($l['id'])?>" <?=$location==(int)$l['id']?'selected':''?>><?=e($l['name'])?></option><?php endforeach;?></select></div>
    <div class="field stock-search-field"><label>Find a product</label><div class="stock-search-actions"><input name="q" value="<?=e($q)?>" placeholder="Name, SKU or barcode"><button class="btn btn-secondary" type="submit"><?=ui_icon('search')?><span>SEARCH</span></button><button type="button" class="btn btn-secondary" data-open-scanner data-scan-action="focus-product"><?=ui_icon('scan')?><span>SCAN</span></button></div></div>
  </div>
</form>

<?php if ($view === 'matrix'): ?>
  <!-- Vue Matrice : couleurs x tailles -->
  <div class="card stock-matrix-view" style="margin-top:12px">
    <div class="section-title">Vue Matrice — Couleurs × Tailles</div>
    <div class="matrix-scroll">
    <table class="data-table matrix-table">
      <thead>
        <tr>
          <th>Couleur / Qualité</th>
          <?php foreach($lengths as $len):?><th class="matrix-size"><?=e($len['name'])?></th><?php endforeach;?>
        </tr>
      </thead>
      <tbody>
      <?php
      // Grouper par couleur
      $byColor = [];
      foreach($stock as $s) {
        $cid = (int)($s['color_id'] ?? 0);
        if (!isset($byColor[$cid])) $byColor[$cid] = [];
        $byColor[$cid][(int)($s['length_id'] ?? 0)] = $s;
      }
      foreach($colors as $color):
        $cid = (int)$color['id'];
        $row = $byColor[$cid] ?? [];
        $qtyTotal = 0;
        foreach($row as $s) $qtyTotal += (float)($s['qty'] ?? 0);
      ?>
        <tr>
          <td class="matrix-color-cell">
            <div class="matrix-color-swatch" style="background:<?=e($color['hex_code'] ?? '#ccc')?>;"></div>
            <?=e($color['name_pos'])?> (<?=e($color['usinier_code'])?>)
          </td>
          <?php foreach($lengths as $len):?>
            <td class="matrix-cell" data-product="<?=e(isset($row[(int)$len['id']]) ? $row[(int)$len['id']]['id'] : '')?>">
              <?php if(isset($row[(int)$len['id']])):?>
                <span class="matrix-qty"><?=e(rtrim(rtrim(number_format((float)$row[(int)$len['id']]['qty'],3,'.',''),'0'),'.'))?></span>
                <small class="matrix-sku"><?=e($row[(int)$len['id']]['sku'] ?: '-')?></small>
              <?php else:?>
                <span class="matrix-empty">—</span>
              <?php endif;?>
            </td>
          <?php endforeach;?>
        </tr>
      <?php endforeach;?>
      </tbody>
    </table>
    </div>
  </div>
<?php elseif ($view === 'cards'): ?>
  <!-- Vue Cartes Visuelles -->
  <div class="card stock-cards-view" style="margin-top:12px">
    <div class="section-title">Vue Cartes Visuelles — Vente au comptoir</div>
    <div class="cards-grid">
    <?php foreach($stock as $s):?>
      <?php $qty=(float)$s['qty'];$isOut=$qty<=0;$isLow=!$isOut && $qty<=(float)$s['low_stock_threshold'];?>
      <div class="stock-card">
        <?php if(!empty($s['image_path'])):?><img src="<?=e(product_image_url($s['image_path']))?>" alt=""><?php else:?><span class="stock-card-placeholder"><?=ui_icon('package')?></span><?php endif;?>
        <div class="stock-card-body">
          <strong><?=e($s['name'])?></strong>
          <div class="stock-card-meta small muted">
            <?php if($s['sku']):?><?=e($s['sku'])?><?php endif;?>
            <?php if($s['barcode'] && !$s['sku']):?><?=e($s['barcode'])?><?php endif;?>
          </div>
          <div class="stock-card-qty <?=$isOut?'negative':($isLow?'warning':'')?>">
            <?=e(rtrim(rtrim(number_format($qty,3,'.',''),'0'),'.'))?> <?=e($s['unit'])?>
          </div>
          <?php if($isOut):?><span class="stock-card-badge bg-danger">Rupture</span><?php elseif($isLow):?><span class="stock-card-badge bg-warning">Seuil d'alerte</span><?php endif;?>
        </div>
        <a class="btn btn-sm btn-primary" href="<?=e(url('/stock/count?location=$location&product='.$s['id']))?>">COUNT</a>
      </div>
    <?php endforeach;?>
    </div>
    <?php if(!$stock):?><div class="empty-state"><strong>No products found.</strong></div><?php endif;?>
  </div>
<?php elseif ($view === 'tree'): ?>
  <!-- Vue Arborescente 4 niveaux -->
  <div class="card stock-tree-view" style="margin-top:12px">
    <div class="section-title">Vue Arborescente — Exploration par gamme</div>
    <div class="tree-scroll">
    <?php
    $byQuality = [];
    foreach($stock as $s) {
      $qid = (int)($s['quality_id'] ?? 0);
      if (!isset($byQuality[$qid])) $byQuality[$qid] = [];
      $byQuality[$qid][] = $s;
    }
    foreach($qualities as $qual):
      $qid = (int)$qual['id'];
      $rows = $byQuality[$qid] ?? [];
      if (empty($rows)) continue;
    ?>
    <div class="tree-node">
      <div class="tree-level tree-level-1">
        <span class="tree-expander">▶</span>
        <strong class="tree-label"><?=e($qual['name'])?></strong>
        <span class="tree-count"><?=count($rows)?> ref(s)</span>
      </div>
      <div class="tree-children" style="display:none">
      <?php
      $byLength = [];
      foreach($rows as $r) { $lid=(int)($r['length_id']??0); if(!isset($byLength[$lid])) $byLength[$lid]=[]; $byLength[$lid][]=$r; }
      foreach($lengths as $len):
        $lid=(int)$len['id'];
        $lrows=$byLength[$lid]??[];
        if(empty($lrows)) continue;
      ?>
        <div class="tree-level tree-level-2">
          <span class="tree-expander">▶</span>
          <strong class="tree-label"><?=e($len['name'])?></strong>
          <span class="tree-count"><?=count($lrows)?> ref(s)</span>
        </div>
        <div class="tree-children" style="display:none">
        <?php
        $byLace = [];
        foreach($lrows as $r) { $tid=(int)($r['lace_type_id']??0); if(!isset($byLace[$tid])) $byLace[$tid]=[]; $byLace[$tid][]=$r; }
        foreach($laceTypes as $lt):
          $tid=(int)$lt['id'];
          $trows=$byLace[$tid]??[];
          if(empty($trows)) continue;
        ?>
          <div class="tree-level tree-level-3">
            <span class="tree-expander">▶</span>
            <strong class="tree-label"><?=e($lt['name'])?></strong>
            <span class="tree-count"><?=count($trows)?> ref(s)</span>
          </div>
          <div class="tree-children" style="display:none">
          <?php
          $byColor = [];
          foreach($trows as $r) { $cid=(int)($r['color_id']??0); if(!isset($byColor[$cid])) $byColor[$cid]=[]; $byColor[$cid][]=$r; }
          foreach($colors as $col):
            $cid=(int)$col['id'];
            $crows=$byColor[$cid]??[];
            if(empty($crows)) continue;
          ?>
            <div class="tree-level tree-level-4 tree-leaf">
              <span class="tree-color-swatch" style="background:<?=e($col['hex_code'] ?? '#ccc')?>;"></span>
              <strong class="tree-label"><?=e($col['name_pos'])?> (<?=e($col['usinier_code'])?>)</strong>
              <span class="tree-count">
                <?php
                $totalQty=0; foreach($crows as $cr) $totalQty += (float)($cr['qty']??0);
                echo e(rtrim(rtrim(number_format($totalQty,3,'.',''),'0'),'.')).' '.e($crows[0]['unit']);
                ?>
              </span>
            </div>
          <?php endforeach;?>
          </div>
        <?php endforeach;?>
        </div>
      <?php endforeach;?>
      </div>
    </div>
    <?php endforeach;?>
    </div>
  </div>
<?php else: ?>
  <!-- Vue Tableau Analytique (défaut) -->
  <div class="card scroll-x stock-simple-table" style="margin-top:12px">
  <table class="data-table"><thead><tr><th>Product</th><th>Quality</th><th>Size</th><th>Lace</th><th>Color</th><th>Available</th><th>Status</th><th>What do you want to do?</th></tr></thead><tbody>
  <?php if(!$stock):?><tr><td colspan="8"><div class="empty-state"><strong>No products found.</strong><div class="muted">Try another search or add a product.</div></div></td></tr><?php endif;?>
  <?php foreach($stock as $s):?><?php
    $qty=(float)$s['qty'];$isOut=$qty<=0;$isLow=!$isOut && $qty<=(float)$s['low_stock_threshold'];$status=$isOut?'OUT OF STOCK':($isLow?'LOW STOCK':'OK');$statusClass=$isOut?'red':($isLow?'orange':'green');
    $qName='-'; $lName='-'; $ltName='-'; $cName='-';
    foreach($qualities as $q){if((int)$q['id']===(int)($s['quality_id']??0)){$qName=e($q['name']);break;}}
    foreach($lengths as $len){if((int)$len['id']===(int)($s['length_id']??0)){$lName=e($len['name']);break;}}
    foreach($laceTypes as $lt){if((int)$lt['id']===(int)($s['lace_type_id']??0)){$ltName=e($lt['name']);break;}}
    foreach($colors as $col){if((int)$col['id']===(int)($s['color_id']??0)){$cName=e($col['name_pos']).' ('.e($col['usinier_code']).')';break;}}
  ?>
  <tr data-product-row="<?=e($s['id'])?>">
    <td><div class="stock-product-cell"><?php if(!empty($s['image_path'])):?><img src="<?=e(product_image_url($s['image_path']))?>" alt=""><?php else:?><span class="stock-product-placeholder"><?=ui_icon('package')?></span><?php endif;?><div><strong><?=e($s['name'])?></strong><div class="muted"><?=e($s['sku'] ?: ($s['barcode'] ?: 'No code'))?></div></div></div></td>
    <td><?= $qName ?></td>
    <td><?= $lName ?></td>
    <td><?= $ltName ?></td>
    <td><?= $cName ?></td>
    <td><strong class="stock-qty <?=($isOut?'negative':'')?>"><?=e(rtrim(rtrim(number_format($qty,3,'.',''),'0'),'.'))?> <?=e($s['unit'])?></strong></td>
    <td><span class="badge <?=$statusClass?>"><?=e($status)?></span></td>
    <td><div class="stock-row-actions"><a class="btn btn-sm btn-primary" href="<?=e(url('/stock/count?location=$location&product='.$s['id']))?>">COUNT</a><a class="btn btn-sm btn-secondary" href="<?=e(url('/stock/transfer?from=$location&product='.$s['id']))?>">MOVE</a><details class="stock-correction"><summary>Correction</summary><form method="post" action="<?=e(url('/stock/adjust'))?>"><?=csrf_field()?><input type="hidden" name="product_id" value="<?=e($s['id'])?>"><input type="hidden" name="location_id" value="<?=e($location)?>"><input type="number" step="0.001" name="qty_delta" placeholder="+ or - qty" required><input name="note" placeholder="Reason"><button class="btn btn-sm btn-secondary">SAVE</button></form></details></div></td>
  </tr>
  <?php endforeach;?></tbody></table>
  </div>
<?php endif;?>

<script>
// Tree view expanders
document.querySelectorAll('.tree-expander').forEach(function(el){
  el.addEventListener('click',function(e){
    e.stopPropagation();
    var parent=el.closest('.tree-node');
    var children=parent.querySelector('.tree-children');
    if(children){ children.style.display = children.style.display==='none' ? 'block' : 'none'; el.textContent = children.style.display==='none' ? '▶' : '▼'; }
  });
});
</script>
