<div class="page-head">
	<div>
		<h1>Vouchers</h1>
	</div>
</div>
<div class="grid grid-2">
	<form class="card" method="post" action="
	<?=e(url('/vouchers/create'))?>
	">
	<?=csrf_field()?>
	<h3>Create Gift Voucher</h3>
	<div class="field">
		<label>Code (leave blank for automatic)</label>
		<input name="voucher_code"></div>
		<div class="field">
			<label>Value</label>
			<input type="number" min="1" name="value" required></div>
			<div class="field">
				<label>Customer (optional)</label>
				<select name="customer_id">
					<option value="">Any holder</option>
					<?php foreach($customers as $c):?>
					<option value="
					<?=e($c['id'])?>
					">
					<?=e($c['name'])?>
				</option>
				<?php endforeach;?>
			</select>
		</div>
		<div class="field">
			<label>Expires</label>
			<input type="date" name="expiry_date"></div>
			<button class="btn btn-primary btn-block" style="margin-top:12px">CREATE VOUCHER</button>
		</form>
		<div class="card list">
			<?php foreach($vouchers as $v):?>
			<div class="list-row">
				<div>
					<strong>
						<?=e($v['voucher_code'])?>
					</strong>
					<div class="muted">
						<?=e($v['customer_name']??'Bearer')?>
						Â·
						<?=e(ucfirst($v['status']))?>
					</div>
				</div>
				<div>
					<strong>
						<?=e(money($v['remaining_value']))?>
					</strong>
					<div class="muted">of
					<?=e(money($v['initial_value']))?>
				</div>
				<div class="actions" style="margin-top:6px">
					<a class="btn btn-sm btn-secondary" href="
					<?=e(url('/vouchers/print/'.$v['id']))?>
					">PRINT</a>
					<?php if(in_array($v['status'],['active','partial'],true)):?>
					<form method="post" action="
					<?=e(url('/vouchers/cancel'))?>
					">
					<?=csrf_field()?>
					<input type="hidden" name="id" value="
					<?=$v['id']?>
					">
					<button class="btn btn-sm btn-danger">CANCEL</button>
				</form>
				<?php endif;?>
			</div>
		</div>
	</div>
	<?php endforeach;?>
</div>
</div>
