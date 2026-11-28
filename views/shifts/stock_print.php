<!doctype html>
<html>
	<head>
		<link rel="icon" type="image/png" sizes="32x32" href="
		<?=e(asset('icons/favicon-32.png'))?>
		">
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width,initial-scale=1">
		<title>Shift Stock
		<?=e($shift['shift_code'])?>
	</title>
	<link rel="stylesheet" href="
	<?=e(asset('css/style.css?v=1'))?>
	">
	<style>@media print{.no-print{display:none!important}body{background:#fff}.card{box-shadow:none;border:0;padding:0}.workspace{padding:0}}</style>
</head>
<body>
	<main class="workspace">
		<div class="card">
			<div class="split">
				<div>
					<?php if($logo=business_logo_url()):?>
					<img class="receipt-logo" src="
					<?=e($logo)?>
					" alt="Company logo" style="margin:0 0 8px;width:52px;height:52px;object-fit:contain">
					<?php endif;?>
					<h1>
						<?=e(setting('business_name','Smart POS'))?>
						</h1>
						<h2>Shift Stock â€”
						<?=e($shift['shift_code'])?>
						</h2>
						<p>
							<?=e($shift['user_name'])?>
							Â·
							<?=e($shift['opened_at'])?>
							â†’
							<?=e($shift['closed_at']??'OPEN')?>
						</p>
					</div>
					<button class="btn btn-primary no-print" onclick="print()">PRINT</button>
				</div>
				<p class="muted">Opening stock is fixed at shift start. Expected closing equals opening stock plus all stock movements recorded during the shift window.</p>
				<div class="scroll-x">
					<table class="data-table">
						<thead>
							<tr>
								<th>Location</th>
								<th>Product</th>
								<th>Opening</th>
								<th>Purchased</th>
								<th>Sold/Used</th>
								<th>Returns</th>
								<th>Losses</th>
								<th>Other</th>
								<th>Expected Close</th>
								<th>Physical Count</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach($stock as $r):?>
							<tr>
								<td>
									<?=e($r['location_name'])?>
								</td>
								<td>
									<?=e($r['product_name'])?>
								</td>
								<td>
									<?=e($r['opening_qty'].' '.$r['unit'])?>
								</td>
								<td>
									<?=e($r['purchases'])?>
								</td>
								<td>
									<?=e($r['sold'])?>
								</td>
								<td>
									<?=e($r['returned'])?>
								</td>
								<td>
									<?=e($r['losses'])?>
								</td>
								<td>
									<?=e($r['other_movement'])?>
								</td>
								<td>
									<?=e($r['expected_closing'])?>
								</td>
								<td>
									<?=e($r['counted_closing']===null?'â€”':$r['counted_closing'])?>
								</td>
							</tr>
							<?php endforeach;?>
						</tbody>
					</table>
				</div>
			</div>
		</main>
	</body>
</html>
