<div class="page-head">
	<div>
		<h1>Purchases</h1>
	</div>
	<a class="btn btn-primary" href="
	<?=e(url('/purchases/new'))?>
	">RECEIVE STOCK</a>
</div>
<div class="card scroll-x">
	<table class="data-table">
		<thead>
			<tr>
				<th>Purchase</th>
				<th>Supplier</th>
				<th>Stock place</th>
				<th>Total</th>
				<th>Date</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach($purchases as $p):?>
			<tr>
				<td>
					<strong>
						<?=e($p['purchase_code'])?>
					</strong>
				</td>
				<td>
					<?=e($p['supplier_name']??'No supplier')?>
				</td>
				<td>
					<?=e($p['location_name'])?>
				</td>
				<td>
					<?=e(money($p['total']))?>
				</td>
				<td>
					<?=e($p['purchase_date'])?>
				</td>
			</tr>
			<?php endforeach;?>
		</tbody>
	</table>
</div>
