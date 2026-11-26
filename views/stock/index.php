<?php
$total=count($stock); $out=0; $low=0; $ok=0;
foreach($stock as $s){$qty=(float)$s['qty'];$threshold=(float)$s['low_stock_threshold'];if($qty<=0)$out++;elseif($qty<=$threshold)$low++;else$ok++;}
$locationName=''; foreach($locations as $l){if((int)$l['id']===$location){$locationName=$l['name'];break;}}
?>
<div class="page-head"><div><div class="eyebrow">What stock needs attention?</div><h1>Stock</h1><p class="subtle"><?=e($locationName ?: 'Stock place')?> · <?=e($total)?> tracked product<?=($total===1?'':'s')?></p></div></div>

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

<form class="card stock-filter-card" method="get" action="<?=e(base_url('index.php'))?>">
  <input type="hidden" name="route" value="/stock">
  <div class="stock-filter-row">
    <div class="field"><label>Stock place</label><select name="location" data-auto-submit><?php foreach($locations as $l):?><option value="<?=e($l['id'])?>" <?=$location==(int)$l['id']?'selected':''?>><?=e($l['name'])?></option><?php endforeach;?></select></div>
    <div class="field stock-search-field"><label>Find a product</label><div class="stock-search-actions"><input name="q" value="<?=e($q)?>" placeholder="Name, SKU or barcode"><button class="btn btn-secondary" type="submit"><?=ui_icon('search')?><span>SEARCH</span></button><button type="button" class="btn btn-secondary" data-open-scanner data-scan-action="focus-product"><?=ui_icon('scan')?><span>SCAN</span></button></div></div>
  </div>
</form>

<div class="card scroll-x stock-simple-table" style="margin-top:12px">
<table class="data-table"><thead><tr><th>Product</th><th>Available</th><th>Status</th><th>What do you want to do?</th></tr></thead><tbody>
<?php if(!$stock):?><tr><td colspan="4"><div class="empty-state"><strong>No products found.</strong><div class="muted">Try another search or add a product.</div></div></td></tr><?php endif;?>
<?php foreach($stock as $s):?><?php $qty=(float)$s['qty'];$isOut=$qty<=0;$isLow=!$isOut && $qty<=(float)$s['low_stock_threshold'];$status=$isOut?'OUT OF STOCK':($isLow?'LOW STOCK':'OK');$statusClass=$isOut?'red':($isLow?'orange':'green');?>
<tr data-product-row="<?=e($s['id'])?>">
  <td><div class="stock-product-cell"><?php if(!empty($s['image_path'])):?><img src="<?=e(product_image_url($s['image_path']))?>" alt=""><?php else:?><span class="stock-product-placeholder"><?=ui_icon('package')?></span><?php endif;?><div><strong><?=e($s['name'])?></strong><div class="muted"><?=e($s['sku'] ?: ($s['barcode'] ?: 'No code'))?></div></div></div></td>
  <td><strong class="stock-qty <?=($isOut?'negative':'')?>"><?=e(rtrim(rtrim(number_format($qty,3,'.',''),'0'),'.'))?> <?=e($s['unit'])?></strong><div class="muted">Low alert: <?=e(rtrim(rtrim(number_format((float)$s['low_stock_threshold'],3,'.',''),'0'),'.'))?> <?=e($s['unit'])?></div></td>
  <td><span class="badge <?=$statusClass?>"><?=e($status)?></span></td>
  <td><div class="stock-row-actions"><a class="btn btn-sm btn-primary" href="<?=e(url('/stock/count?location='.$location.'&product='.$s['id']))?>">COUNT</a><a class="btn btn-sm btn-secondary" href="<?=e(url('/stock/transfer?from='.$location.'&product='.$s['id']))?>">MOVE</a><details class="stock-correction"><summary>Correction</summary><form method="post" action="<?=e(url('/stock/adjust'))?>"><?=csrf_field()?><input type="hidden" name="product_id" value="<?=e($s['id'])?>"><input type="hidden" name="location_id" value="<?=e($location)?>"><input type="number" step="0.001" name="qty_delta" placeholder="+ or - qty" required><input name="note" placeholder="Reason"><button class="btn btn-sm btn-secondary">SAVE</button></form></details></div></td>
</tr><?php endforeach;?></tbody></table>
</div>
