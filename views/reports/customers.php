<div class="page-head">
	<div>
		<h1>How Are Customers?</h1>
	</div>
</div>
<div class="stat">
	<div class="label">Outstanding Debt</div>
	<div class="value">
		<?=e(money($debt))?>
	</div>
</div>
<div class="card scroll-x" style="margin-top:14px">
	<table class="data-table">
		<thead>
			<tr>
				<th>Customer</th>
				<th>Total spent</th>
				<th>Loyalty</th>
				<th>Last visit</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach($top as $c):?>
			<tr>
				<td>
					<?=e($c['name'])?>
					<div class="muted">
						<?=e($c['phone']??'')?>
					</div>
				</td>
				<td>
					<?=e(money($c['total_spent']))?>
				</td>
				<td>
					<?=e($c['loyalty_points'])?>
					pts</td>
					<td>
						<?=e($c['last_visit_at']??'New')?>
					</td>
				</tr>
				<?php endforeach;?>
			</tbody>
		</table>
	</div>
