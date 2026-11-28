<div class="page-head">
	<div>
		<div class="eyebrow">Recipe Stock</div>
		<h1>
			<?=e($product['name'])?>
			</h1>
			<p class="subtle">Selling this menu item deducts these ingredients automatically.</p>
		</div>
		<a class="btn btn-secondary" href="
		<?=e(url('/products'))?>
		">Products</a>
	</div>
	<div class="grid grid-2">
		<form class="card" method="post" action="
		<?=e(url('/products/recipe/add'))?>
		">
		<?=csrf_field()?>
		<input type="hidden" name="menu_product_id" value="
		<?=e($product['id'])?>
		">
		<div class="field">
			<label>Ingredient</label>
			<select name="ingredient_product_id" required>
				<?php foreach($ingredients as $i):?>
				<option value="
				<?=e($i['id'])?>
				">
				<?=e($i['name'])?>
				(
				<?=e($i['unit'])?>
				)</option>
				<?php endforeach;?>
			</select>
		</div>
		<div class="field">
			<label>Quantity used per sale</label>
			<input type="number" step="0.001" name="quantity_required" required></div>
			<button class="btn btn-primary btn-block" style="margin-top:12px">ADD INGREDIENT</button>
		</form>
		<div class="card list">
			<?php foreach($recipe as $r):?>
			<div class="list-row">
				<div>
					<strong>
						<?=e($r['ingredient_name'])?>
					</strong>
					<div class="muted">
						<?=e($r['quantity_required'])?>
						<?=e($r['unit'])?>
						per sale</div>
					</div>
					<form method="post" action="
					<?=e(url('/products/recipe/remove'))?>
					">
					<?=csrf_field()?>
					<input type="hidden" name="id" value="
					<?=e($r['id'])?>
					">
					<button class="btn btn-sm btn-danger">REMOVE</button>
				</form>
			</div>
			<?php endforeach;?>
			<?php if(!$recipe):?>
			<div class="empty">No recipe yet. Stock will deduct the menu item itself if stock tracking is on.</div>
			<?php endif;?>
		</div>
	</div>
