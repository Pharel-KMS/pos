<!doctype html>
<html>
	<head>
		<link rel="icon" type="image/png" sizes="32x32" href="
		<?=e(asset('icons/favicon-32.png'))?>
		">
		<meta name="viewport" content="width=device-width,initial-scale=1">
		<link rel="stylesheet" href="
		<?=e(asset('css/style.css?v=1'))?>
		">
		<title>Voucher
		<?=e($voucher['voucher_code'])?>
	</title>
</head>
<body>
	<main class="workspace">
		<div class="receipt">
			<?php if($logo=business_logo_url()):?>
			<img class="receipt-logo" src="
			<?=e($logo)?>
			" alt="Company logo">
			<?php endif;?>
			<div style="text-align:center;font-weight:900">
				<?=e(setting('business_name','Smart POS'))?>
			</div>
			<h1>GIFT VOUCHER</h1>
			<p style="text-align:center">
				<strong style="font-size:1.5rem">
					<?=e($voucher['voucher_code'])?>
				</strong>
			</p>
			<hr class="divider">
			<div class="split">
				<span>Original value</span>
				<strong>
					<?=e(money($voucher['initial_value']))?>
				</strong>
			</div>
			<div class="split">
				<span>Balance</span>
				<strong>
					<?=e(money($voucher['remaining_value']))?>
				</strong>
			</div>
			<div class="split">
				<span>Status</span>
				<strong>
					<?=e(strtoupper($voucher['status']))?>
				</strong>
			</div>
			<?php if($voucher['customer_name']):?>
			<p>Customer:
			<?=e($voucher['customer_name'])?>
		</p>
		<?php endif;?>
		<?php if($voucher['expiry_date']):?>
		<p>Expires:
		<?=e($voucher['expiry_date'])?>
	</p>
	<?php endif;?>
	<div class="actions no-print">
		<button class="btn btn-primary" onclick="print()">PRINT VOUCHER</button>
		<a class="btn btn-secondary" href="
		<?=e(url('/vouchers'))?>
		">BACK</a>
	</div>
</div>
</main>
</body>
</html>
