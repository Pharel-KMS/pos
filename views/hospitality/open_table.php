<div class="page-head">
	<div>
		<div class="eyebrow">
			<?=e($table['area'])?>
		</div>
		<h1>
			<?=e($table['name'])?>
			</h1>
			<p class="subtle">
				<?=e($table['seats'])?>
				seats Â· Start a new table?</p>
			</div>
			<a class="btn btn-secondary" href="
			<?=e(url('/tables'))?>
			">BACK</a>
		</div>
		<form class="card form-card" method="post" action="
		<?=e(url('/tables/open'))?>
		">
		<?=csrf_field()?>
		<input type="hidden" name="table_id" value="
		<?=e($table['id'])?>
		">
		<div class="field">
			<label>Guests</label>
			<input type="number" name="guests" min="1" max="30" value="
			<?=e($table['seats'])?>
			"></div>
			<div class="field">
				<label>Customer</label>
				<select name="customer_id">
					<option value="">Walk-in Guest</option>
					<?php foreach($customers as $c):?>
					<option value="
					<?=e($c['id'])?>
					">
					<?=e($c['name'])?>
					<?=!empty($c['phone'])?' Â· '.e($c['phone']):''?>
				</option>
				<?php endforeach;?>
			</select>
		</div>
		<?php if(in_array(current_user()['role']??'', ['admin','manager'],true) && $waiters):?>
		<div class="field">
			<label>Waiter</label>
			<select name="waiter_id">
				<option value="">Me</option>
				<?php foreach($waiters as $w):?>
				<option value="
				<?=e($w['id'])?>
				">
				<?=e($w['name'])?>
			</option>
			<?php endforeach;?>
		</select>
	</div>
	<?php endif;?>
	<button class="btn btn-primary btn-block" style="margin-top:16px">OPEN TABLE</button>
</form>
