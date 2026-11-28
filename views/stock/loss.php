<div class="page-head">
	<div>
		<h1>Wastage / Breakage</h1>
		<p class="subtle">Record where stock went, including complimentary items.</p>
	</div>
</div>
<div class="grid grid-2">
	<form class="card" method="post" action="
	<?=e(url('/stock/loss'))?>
	">
	<?=csrf_field()?>
	<div class="field">
		<label>Type</label>
		<select name="loss_type">
			<option value="wastage">Wastage</option>
			<option value="breakage">Breakage</option>
			<option value="complimentary">Complimentary</option>
		</select>
	</div>
	<div class="field">
		<label>Stock place</label>
		<select name="location_id">
			<?php foreach($locations as $l):?>
			<option value="
			<?=e($l['id'])?>
			">
			<?=e($l['name'])?>
		</option>
		<?php endforeach;?>
	</select>
</div>
<div class="field" data-scan-scope>
	<label>Product</label>
	<div class="actions">
		<select name="product_id" id="lossProduct" style="flex:1">
			<?php foreach($products as $p):?>
			<option value="
			<?=e($p['id'])?>
			">
			<?=e($p['name'])?>
		</option>
		<?php endforeach;?>
	</select>
	<button class="btn btn-secondary" type="button" data-open-scanner data-scan-action="select-product" data-product-select="#lossProduct">SCAN</button>
</div>
</div>
<div class="field">
	<label>Quantity</label>
	<input type="number" step="0.001" min="0.001" name="qty" required></div>
	<div class="field">
		<label>Reason</label>
		<textarea name="reason"></textarea>
	</div>
	<button class="btn btn-primary btn-block">RECORD LOSS</button>
</form>
<div class="card list">
	<?php foreach($losses as $l):?>
	<div class="list-row">
		<div>
			<strong>
				<?=e($l['product_name'])?>
				Â·
				<?=e($l['qty'])?>
			</strong>
			<div class="muted">
				<?=e(ucfirst($l['loss_type']))?>
				Â·
				<?=e($l['location_name'])?>
				Â·
				<?=e($l['reason']??'')?>
			</div>
		</div>
		<span class="badge orange">
			<?=e($l['created_at'])?>
		</span>
	</div>
	<?php endforeach;?>
</div>
</div>
