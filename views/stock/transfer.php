<div class="page-head">
	<div>
		<h1>Move Stock</h1>
		<p class="subtle">Store â†’ Bar, warehouse â†’ shop, or any enabled stock places.</p>
	</div>
</div>
<form class="card form-card" method="post" action="
<?=e(url('/stock/transfer'))?>
">
<?=csrf_field()?>
<div class="field">
	<label>From</label>
	<?php if(!empty($lockedFrom)):?>
	<?php $fromName='';foreach($locations as $l){if((int)$l['id']===(int)$selectedFrom){$fromName=$l['name'];break;}}?>
	<input value="
	<?=e($fromName)?>
	" disabled>
	<input type="hidden" name="from_location_id" value="
	<?=e($selectedFrom)?>
	">
	<small class="muted">Your open stock shift is assigned to this stock place.</small>
	<?php else:?>
	<select name="from_location_id">
		<?php foreach($locations as $l):?>
		<option value="
		<?=e($l['id'])?>
		"
		<?=($selectedFrom??0)==$l['id']?'selected':''?>
		>
		<?=e($l['name'])?>
	</option>
	<?php endforeach;?>
</select>
<?php endif;?>
</div>
<div class="field">
	<label>To</label>
	<select name="to_location_id">
		<?php foreach($locations as $l):?>
		<option value="
		<?=e($l['id'])?>
		"
		<?=($selectedTo??0)==$l['id']?'selected':''?>
		>
		<?=e($l['name'])?>
	</option>
	<?php endforeach;?>
</select>
</div>
<div class="field" data-scan-scope>
	<label>Product</label>
	<div class="actions">
		<select name="product_id" id="transferProduct" style="flex:1">
			<?php foreach($products as $p):?>
			<option value="
			<?=e($p['id'])?>
			"
			<?=($selectedProduct??0)==$p['id']?'selected':''?>
			>
			<?=e($p['name'])?>
			Â·
			<?=e($p['unit'])?>
		</option>
		<?php endforeach;?>
	</select>
	<button class="btn btn-secondary" type="button" data-open-scanner data-scan-action="select-product" data-product-select="#transferProduct">SCAN</button>
</div>
</div>
<div class="field">
	<label>Quantity</label>
	<input type="number" step="0.001" min="0.001" name="qty" value="
	<?=e(($suggestedQty??0)>0?$suggestedQty:'')?>
	" required></div>
	<div class="field">
		<label>Note</label>
		<input name="note" value="
		<?=($suggestedQty??0)>0?'Smart POS stock suggestion':''?>
		"></div>
		<button class="btn btn-primary btn-block" style="margin-top:14px">MOVE STOCK</button>
	</form>
