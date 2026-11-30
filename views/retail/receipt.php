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
		<title>Receipt
		<?=e($sale['sale_code'])?>
	</title>
</head>
<body>
	<main class="workspace">
		<div class="receipt">
			<?php if($logo=business_logo_url()):?>
			<img class="receipt-logo" src="
			<?=e($logo)?>
			" alt="
			<?=e(setting('business_name','Smart POS'))?>
			logo">
			<?php endif;?>
			<h1>
				<?=e(setting('business_name','Smart POS'))?>
				</h1>
				<div class="receipt-system">Smart POS</div>
				<p style="text-align:center">
					<?=e($sale['sale_code'])?>
					<br>
					<?=e($sale['paid_at']??$sale['created_at'])?>
				</p>
				<hr class="divider">
				<?php foreach($items as $i):?>
				<div class="split">
					<span>
						<?=e($i['product_name'])?>
						Ã—
						<?=e($i['qty'])?>
					</span>
					<strong>
						<?=e(money($i['line_total']))?>
					</strong>
				</div>
				<?php endforeach;?>
				<hr class="divider">
				<div class="split">
					<strong>TOTAL</strong>
					<strong>
						<?=e(money($sale['total']))?>
					</strong>
				</div>
				<div class="section-title">Payment breakdown</div>
				<?php foreach($payments as $p):?>
				<div class="split receipt-payment">
					<span>
						<?=e(payment_label($p['method']))?>
						<?=!empty($p['reference'])?' Â· '.e($p['reference']):''?>
					</span>
					<strong>
						<?=e(money($p['method']==='credit' ? $p['amount'] : ($p['tendered_amount']??$p['amount'])))?>
					</strong>
				</div>
				<?php endforeach;?>
				<?php $change=0;$short=0;foreach($batches as $b){$change+=(float)$b['change_amount'];$short+=(float)$b['shortfall_amount'];}if($change>0):?>
				<div class="split">
					<span>Change returned</span>
					<strong>
						<?=e(money($change))?>
					</strong>
				</div>
				<?php endif;?>
				<?php if($short>0):?>
				<div class="split">
					<span>Registered as debt</span>
					<strong>
						<?=e(money($short))?>
					</strong>
				</div>
				<?php endif;?>
				<p>Cashier:
				<?=e($sale['cashier_name'])?>
			</p>
			<?php if(!empty($sale['customer_name'])):?>
			<p>Customer:
			<?=e($sale['customer_name'])?>
		</p>
		<?php endif;?>
		<?php if($loyalty):?>
		<hr class="divider">
		<p style="text-align:center;margin-top:12px;font-size:0.9rem">
			💎 <strong>Fidélité</strong>: +<?=e($loyalty['points_earned'])?> pts gagnés<br>
			Solde actuel: <strong><?=e($loyalty['points_balance'])?> points</strong> (Palier: <?=e(ucfirst($loyalty['vip_tier']))?>)
		</p>
		<?php endif;?>
		<?php if(trim((string)setting('invoice_footer',''))!==''):?>
		<p style="text-align:center;margin-top:16px">
			<?=nl2br(e(setting('invoice_footer','')))?>
		</p>
		<?php endif;?>
		<div class="actions no-print">
			<button class="btn btn-primary" onclick="print()">PRINT RECEIPT</button>
			<a class="btn btn-secondary" href="
			<?=e(url('/sell'))?>
			">NEW SALE</a>
		</div>
		<p class="muted no-print" style="margin-top:10px">Print the receipt before starting the next sale.</p>
	</div>
</main>
<?php if(setting('auto_print_receipt','0')==='1'):?>
<script>addEventListener('load',()=>setTimeout(()=>window.print(),250));</script>
<?php endif;?>
</body>
</html>
