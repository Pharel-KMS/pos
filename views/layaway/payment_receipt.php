<!doctype html>
<html lang="
<?=e(language())?>
">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>
		<?=e($batch['batch_code'])?>
		Â·
		<?=e(setting('business_name','Smart POS'))?>
	</title>
	<link rel="icon" href="
	<?=e(asset('icons/favicon-32.png'))?>
	">
	<link rel="stylesheet" href="
	<?=e(asset('css/style.css?v=1'))?>
	">
	<style>body{background:#fff}.receipt-sheet{max-width:760px;margin:20px auto;padding:24px}.receipt-brand{display:flex;gap:14px;align-items:center}.receipt-brand img{width:68px;height:68px;object-fit:contain}.receipt-sheet table{width:100%;border-collapse:collapse;margin-top:14px}.receipt-sheet th,.receipt-sheet td{padding:9px;border-bottom:1px solid #ddd;text-align:left}.no-print{margin:15px auto;max-width:760px}@media print{.no-print{display:none}.receipt-sheet{margin:0;max-width:none}}</style>
</head>
<body>
	<div class="no-print">
		<button class="btn btn-primary" onclick="window.print()">PRINT RECEIPT</button>
	</div>
	<main class="receipt-sheet">
		<div class="receipt-brand">
			<?php if($logo=business_logo_url()):?>
			<img src="
			<?=e($logo)?>
			" alt="Company logo">
			<?php endif;?>
			<div>
				<h1>
					<?=e(setting('business_name','Smart POS'))?>
					</h1>
					<div>Smart POS</div>
					<strong>LAYAWAY PAYMENT RECEIPT</strong>
					<div>Pay Small Small &amp; Collect Later</div>
				</div>
			</div>
			<hr>
			<div class="grid grid-2">
				<div>
					<strong>Customer</strong>
					<br>
					<?=e($plan['customer_name'])?>
					<br>
					<?=e($plan['customer_phone']??'')?>
				</div>
				<div>
					<strong>Plan</strong>
					<br>
					<?=e($plan['plan_code'])?>
					<br>
					<span class="muted">
						<?=e($batch['batch_code'])?>
						Â·
						<?=e($batch['created_at'])?>
					</span>
				</div>
			</div>
			<h2>Payment</h2>
			<table>
				<thead>
					<tr>
						<th>Method</th>
						<th>Amount applied</th>
						<th>Tendered</th>
						<th>Reference</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach($payments as $p):?>
					<tr>
						<td>
							<?=e(payment_label($p['method']))?>
						</td>
						<td>
							<?=e(money($p['amount']))?>
						</td>
						<td>
							<?=e(money($p['tendered_amount']))?>
						</td>
						<td>
							<?=e($p['reference']??'')?>
						</td>
					</tr>
					<?php endforeach;?>
				</tbody>
			</table>
			<?php if((float)$batch['change_amount']>0):?>
			<div class="split">
				<span>Change returned</span>
				<strong>
					<?=e(money($batch['change_amount']))?>
					Â·
					<?=e(payment_label($batch['change_method']??'cash'))?>
				</strong>
			</div>
			<?php endif;?>
			<div class="payment-summary">
				<div class="split">
					<span>Layaway total</span>
					<strong>
						<?=e(money($plan['total_amount']))?>
					</strong>
				</div>
				<div class="split">
					<span>Paid through this receipt</span>
					<strong>
						<?=e(money($paidThrough))?>
					</strong>
				</div>
				<div class="split">
					<span>Balance after this payment</span>
					<strong>
						<?=e(money($balanceAfter))?>
					</strong>
				</div>
			</div>
			<div class="callout warning">
				<strong>COLLECTION RULE</strong>
				<br>The products stay with the shop until the layaway is fully paid. This receipt does not authorize product collection unless Smart POS shows READY FOR COLLECTION.</div>
				<p class="muted">Received by:
				<?=e($batch['received_by_name'])?>
			</p>
			<div class="standalone-credit">
				<span>Â©
				<?=e(date('Y'))?>
				Smart POS.
				<?=language()==='fr'?'Tous droits rÃ©servÃ©s.':'All rights reserved.'?>
			</span>
			<span>
				<?=language()==='fr'?'DÃ©veloppÃ© par':'Developed by'?>
			</span>
		</div>
	</main>
</body>
</html>
