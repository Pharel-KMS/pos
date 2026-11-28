<div class="page-head">
	<div>
		<div class="eyebrow">Products</div>
		<h1>Categories</h1>
		<p class="subtle">Create simple groups such as FOOD, DRINKS, GROCERIES or HOUSEHOLD. They automatically become filters on the Sell/POS page.</p>
	</div>
	<a class="btn btn-secondary" href="
	<?=e(url('/products'))?>
	">PRODUCTS</a>
</div>
<div class="grid grid-2">
	<form class="card" method="post" action="
	<?=e(url('/categories/save'))?>
	">
	<?=csrf_field()?>
	<h3>
		<?=ui_icon('tag')?>
		Add Category</h3>
		<div class="field">
			<label>Category name</label>
			<input name="name" required placeholder="Example: Drinks">
			<small class="field-help">This is the only required field.</small>
		</div>
		<div class="field">
			<label>French name</label>
			<input name="name_fr" placeholder="Example: Boissons">
			<small class="field-help">Optional, but useful when staff use French.</small>
		</div>
		<details class="product-advanced">
			<summary>
				<?=ui_icon('sliders')?>
				Routing options</summary>
				<div class="field">
					<label>Business use</label>
					<select name="business_scope">
						<option value="both">Both</option>
						<option value="retail">Shop / Supermarket</option>
						<option value="hospitality">Bar / Restaurant</option>
					</select>
					<small class="field-help">For normal shop categories, leave this on Both.</small>
				</div>
				<div class="field">
					<label>Where should items go?</label>
					<select name="destination">
						<option value="none">No preparation needed</option>
						<option value="bar">Bar</option>
						<option value="kitchen">Kitchen</option>
						<option value="hookah">Hookah Station</option>
					</select>
					<small class="field-help">Hospitality routing only. Example: Food â†’ Kitchen, Drinks â†’ Bar.</small>
				</div>
			</details>
			<button class="btn btn-primary btn-block" style="margin-top:12px">CREATE CATEGORY</button>
		</form>
		<div class="card">
			<h3>Your Categories</h3>
			<?php if(!$categories):?>
			<div class="empty">
				<div class="tick">
					<?=ui_icon('tag')?>
				</div>
				<strong>No categories yet.</strong>
				<p class="muted">Create FOOD or DRINKS to start.</p>
			</div>
			<?php else:?>
			<div class="list">
				<?php foreach($categories as $c):?>
				<div class="list-row">
					<div>
						<strong>
							<?=e($c['name'])?>
						</strong>
						<?php if(!empty($c['name_fr'])):?>
						<div class="muted">
							<?=e($c['name_fr'])?>
						</div>
						<?php endif;?>
						<div class="muted">
							<?=e(ucfirst($c['business_scope']))?>
							Â·
							<?=e($c['destination']==='none'?'No preparation':ucfirst($c['destination']))?>
						</div>
					</div>
					<span class="badge
					<?=!empty($c['is_active'])?'green':'orange'?>
					">
					<?=!empty($c['is_active'])?'ACTIVE':'OFF'?>
				</span>
			</div>
			<?php endforeach;?>
		</div>
		<?php endif;?>
	</div>
</div>
