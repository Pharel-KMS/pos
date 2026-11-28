<div class="page-head">
	<div>
		<h1>How Did We Do?</h1>
		<p class="subtle">
			<?=e($date)?>
		</p>
	</div>
	<a class="btn btn-secondary" href="
	<?=e(url('/reports'))?>
	">Reports</a>
</div>
<div class="stats">
	<div class="stat">
		<div class="label">Net Sales</div>
		<div class="value">
			<?=e(money($sales))?>
		</div>
	</div>
	<div class="stat">
		<div class="label">Gross Profit</div>
		<div class="value">
			<?=e(money($gross_profit))?>
		</div>
	</div>
	<div class="stat">
		<div class="label">Expenses</div>
		<div class="value">
			<?=e(money($expenses))?>
		</div>
	</div>
	<div class="stat">
		<div class="label">Refunds</div>
		<div class="value">
			<?=e(money($refunds??0))?>
		</div>
	</div>
	<div class="stat">
		<div class="label">Estimated Profit</div>
		<div class="value">
			<?=e(money($estimated_profit))?>
		</div>
	</div>
</div>
<div class="card" style="margin-top:14px">
	<h3>Payments received</h3>
	<?php if(!$methods):?>
	<div class="empty">
		<div class="tick">
			<?=ui_icon('check-circle')?>
		</div>
		No payments for this date.</div>
		<?php else:?>
		<?php foreach($methods as $m):?>
		<div class="split">
			<span>
				<?=e(payment_label($m['method']))?>
			</span>
			<strong>
				<?=e(money($m['total']))?>
			</strong>
		</div>
		<?php endforeach;?>
		<?php endif;?>
	</div>
