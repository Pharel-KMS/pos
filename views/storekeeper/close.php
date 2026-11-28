<div class="page-head">
	<div>
		<div class="eyebrow">
			<?=e($shift['stock_shift_code'])?>
			Â·
			<?=e($shift['location_name'])?>
		</div>
		<h1>Physical Closing Count</h1>
		<p class="subtle">Count what is physically present. System-expected quantities are hidden until management reconciliation.</p>
	</div>
	<a class="btn btn-secondary" href="
	<?=e(url('/storekeeper'))?>
	">BACK</a>
</div>
<div class="callout warning">
	<strong>Do not guess.</strong>
	Count the real stock on shelves, in crates, bottles, packs or other units. Management will compare your physical count with the movement ledger after you submit.</div>
	<form method="post" action="
	<?=e(url('/storekeeper/shift/close'))?>
	" style="margin-top:14px">
	<?=csrf_field()?>
	<div class="stock-close-grid">
		<?php foreach($items as $p):?>
		<div class="card stock-count-card">
			<div class="stock-count-product">
				<?php if(!empty($p['image_path'])):?>
				<img src="
				<?=e(product_image_url($p['image_path']))?>
				" alt="">
				<?php else:?>
				<img src="
				<?=e(asset('images/product-placeholder.svg'))?>
				" alt="">
				<?php endif;?>
				<div>
					<strong>
						<?=e($p['name'])?>
					</strong>
					<div class="muted">Count in
					<?=e($p['unit'])?>
				</div>
			</div>
		</div>
		<div class="field">
			<label>Physical quantity</label>
			<input type="number" name="counted[
			<?=e($p['id'])?>
			]" min="0" step="0.001" inputmode="decimal" required placeholder="0"></div>
		</div>
		<?php endforeach;?>
	</div>
	<?php if(!$items):?>
	<div class="empty">No stock-tracked products exist. You can still close the shift.</div>
	<?php endif;?>
	<div class="card form-card" style="margin-top:14px">
		<div class="field">
			<label>Closing note</label>
			<textarea name="note" placeholder="Explain breakage, supplier issues, stock moved late, count problems or anything management should know."></textarea>
		</div>
		<button class="btn btn-primary btn-block" data-confirm="Submit these physical counts and close your stock shift?">SUBMIT COUNTS & CLOSE SHIFT</button>
	</div>
</form>
