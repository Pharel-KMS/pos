<!doctype html>
<html lang="
<?=e(language())?>
">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>
		<?=e($plan['plan_code'])?>
		Â·
		<?=e(setting('business_name','Smart POS'))?>
	</title>
	<link rel="icon" href="
	<?=e(asset('icons/favicon-32.png'))?>
	">
	<link rel="stylesheet" href="
	<?=e(asset('css/style.css?v=1'))?>
	">
	<style>body{background:#fff}.print-sheet{max-width:820px;margin:20px auto;padding:24px}.print-brand{display:flex;gap:14px;align-items:center}.print-brand img{width:72px;height:72px;object-fit:contain}.print-sheet table{width:100%;border-collapse:collapse;margin-top:14px}.print-sheet th,.print-sheet td{padding:9px;border-bottom:1px solid #ddd;text-align:left}.signature-grid{display:grid;grid-template-columns:1fr 1fr;gap:40px;margin-top:50px}.sig{border-top:1px solid #222;padding-top:6px}.no-print{margin:15px auto;max-width:820px}@media print{.no-print{display:none}.print-sheet{margin:0;max-width:none}}</style>
</head>
<body>
	<div class="no-print">
		<button class="btn btn-primary" onclick="window.print()">PRINT</button>
	</div>
	<main class="print-sheet">
		<div class="print-brand">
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
					<strong>LAYAWAY PAYMENT</strong>
					<div>Pay Small Small &amp; Collect Later</div>
				</div>
			</div>
			<hr>
			<div class="grid grid-2">
				<div>
					<strong>Plan</strong>
					<br>
					<?=e($plan['plan_code'])?>
					<br>
					<span class="muted">
						<?=e($plan['sale_code'])?>
					</span>
				</div>
				<div>
					<strong>Customer</strong>
					<br>
					<?=e($plan['customer_name'])?>
					<br>
					<?=e($plan['customer_phone']??'')?>
					<br>
					<?=e($plan['customer_email']??'')?>
				</div>
			</div>
			<h2>Reserved Products</h2>
			<table>
				<thead>
					<tr>
						<th>Product</th>
						<th>Qty</th>
						<th>Price</th>
						<th>Total</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach($items as $r):?>
					<tr>
						<td>
							<?=e($r['product_name'])?>
						</td>
						<td>
							<?=e(format_qty($r['qty']).' '.($r['unit']??'unit'))?>
						</td>
						<td>
							<?=e(money($r['unit_price']))?>
						</td>
						<td>
							<?=e(money($r['line_total']))?>
						</td>
					</tr>
					<?php endforeach;?>
				</tbody>
			</table>
			<div class="payment-summary">
				<div class="split">
					<span>Total</span>
					<strong>
						<?=e(money($plan['total_amount']))?>
					</strong>
				</div>
				<div class="split">
					<span>Paid</span>
					<strong>
						<?=e(money($plan['paid_amount']))?>
					</strong>
				</div>
				<div class="split">
					<span>Balance</span>
					<strong>
						<?=e(money($plan['balance_amount']))?>
					</strong>
				</div>
				<div class="split">
					<span>Planned installment</span>
					<strong>
						<?=e(money($plan['planned_installment_amount']))?>
						Â·
						<?=e(smartpos_translate_phrase(ucwords(str_replace('biweekly','every 2 weeks',$plan['frequency'])),language()))?>
					</strong>
				</div>
				<div class="split">
					<span>Next payment</span>
					<strong>
						<?=e($plan['next_due_date']?:'â€”')?>
					</strong>
				</div>
			</div>
			<div class="callout warning">
				<strong>COLLECTION RULE</strong>
				<br>The products remain with the shop while payments are being made. The customer may collect the products only after the full balance has been paid and Smart POS shows READY FOR COLLECTION.</div>
				<h2>Payments Received</h2>
				<table>
					<thead>
						<tr>
							<th>Date</th>
							<th>Method</th>
							<th>Amount</th>
							<th>Reference</th>
							<th>Received by</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach($payments as $p):?>
						<tr>
							<td>
								<?=e($p['created_at'])?>
							</td>
							<td>
								<?=e(payment_label($p['method']))?>
							</td>
							<td>
								<?=e(money($p['amount']))?>
							</td>
							<td>
								<?=e($p['reference']??'')?>
							</td>
							<td>
								<?=e($p['received_by_name'])?>
							</td>
						</tr>
						<?php endforeach;?>
					</tbody>
				</table>
				<div class="signature-grid">
					<div class="sig">Customer signature</div>
					<div class="sig">Authorized staff signature</div>
				</div>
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
