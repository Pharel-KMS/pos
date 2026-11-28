<div class="page-head">
	<div>
		<div class="eyebrow">Stock</div>
		<h1>Stock Places</h1>
		<p class="subtle">Store, warehouse, shop floor, bar and kitchen locations share one stock engine.</p>
	</div>
</div>
<a class="btn btn-secondary" href="
<?=e(url('/stock'))?>
">BACK TO STOCK</a>
</div>
<div class="grid grid-2">
	<form class="card" method="post" action="
	<?=e(url('/stock/locations'))?>
	">
	<?=csrf_field()?>
	<h3>Add stock place</h3>
	<div class="field">
		<label>Name</label>
		<input name="name" placeholder="Warehouse 2" required></div>
		<div class="field">
			<label>Type</label>
			<select name="location_type">
				<option value="warehouse">Warehouse</option>
				<option value="store">Store</option>
				<option value="shop">Shop Floor</option>
				<option value="bar">Bar</option>
				<option value="kitchen">Kitchen</option>
			</select>
		</div>
		<label class="check-row">
			<span>Default checkout stock place</span>
			<input type="checkbox" name="is_default"></label>
			<button class="btn btn-primary btn-block">ADD STOCK PLACE</button>
		</form>
		<div class="card">
			<h3>Current places</h3>
			<div class="list">
				<?php foreach($locations as $l):?>
				<div class="list-row">
					<div>
						<strong>
							<?=e($l['name'])?>
						</strong>
						<div class="muted">
							<?=e(ucfirst($l['location_type']))?>
							<?= $l['is_default']?' Â· Default':'' ?>
						</div>
					</div>
					<span class="badge
					<?= $l['is_active']?'green':'' ?>
					">
					<?= $l['is_active']?'ACTIVE':'INACTIVE' ?>
				</span>
			</div>
			<?php endforeach;?>
		</div>
	</div>
</div>
