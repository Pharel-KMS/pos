<div class="page-head">
	<div>
		<h1>Does Cash Balance?</h1>
		<p class="subtle">Shift reconciliation plus current money accounts.</p>
	</div>
</div>
<?php if(!empty($accounts)):?>
<div class="grid grid-3" style="margin-bottom:14px">
	<?php foreach($accounts as $a):?>
	<div class="stat">
		<div class="label">
			<?=e($a['name'])?>
			Â·
			<?=e(payment_label($a['payment_method']))?>
		</div>
		<div class="value">
			<?=e(money($a['balance']))?>
		</div>
	</div>
	<?php endforeach;?>
</div>
<?php endif;?>
<div class="card scroll-x">
	<table class="data-table">
		<thead>
			<tr>
				<th>Shift</th>
				<th>User</th>
				<th>Status</th>
				<th>Expected</th>
				<th>Counted</th>
				<th>Difference</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach($shifts as $s):?>
			<tr>
				<td>
					<a href="
					<?=e(url('/shifts/'.$s['id']))?>
					">
					<strong>
						<?=e($s['shift_code'])?>
					</strong>
				</a>
				<div class="muted">
					<?=e($s['opened_at'])?>
				</div>
			</td>
			<td>
				<?=e($s['user_name'])?>
			</td>
			<td>
				<?=e(strtoupper($s['status']))?>
			</td>
			<td>
				<?=e(money($s['expected_cash']??0))?>
			</td>
			<td>
				<?=e(money($s['counted_cash']??0))?>
			</td>
			<td>
				<strong>
					<?=e(money($s['difference_cash']??0))?>
				</strong>
			</td>
		</tr>
		<?php endforeach;?>
	</tbody>
</table>
</div>
