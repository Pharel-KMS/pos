<!doctype html>
<html lang="
<?=e(language())?>
">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>
		<?=e($product['name'])?>
		Â· Product Code</title>
		<link rel="icon" href="
		<?=e(asset('icons/favicon-32.png'))?>
		">
		<link rel="stylesheet" href="
		<?=e(asset('css/style.css?v=1'))?>
		">
		<style>body{background:#fff}.product-label-page{max-width:780px;margin:18px auto;padding:20px}.product-label{border:1px dashed #999;border-radius:14px;padding:22px;text-align:center;max-width:540px;margin:0 auto}.product-label h1{margin:0 0 4px}.product-label .price{font-size:1.7rem;font-weight:900;margin:8px}.code-panels{display:grid;grid-template-columns:1fr 190px;gap:18px;align-items:center}.barcode-box svg{max-width:100%;height:auto}.qr-box{display:grid;place-items:center}.toolbar{display:flex;justify-content:center;gap:8px;margin-bottom:15px}@media(max-width:620px){.code-panels{grid-template-columns:1fr}.qr-box{margin:auto}}@media print{.toolbar{display:none}.product-label-page{margin:0;padding:0}.product-label{border:0}}</style>
	</head>
	<body>
		<main class="product-label-page">
			<div class="toolbar">
				<button class="btn btn-primary" onclick="window.print()">PRINT LABEL</button>
				<button class="btn btn-secondary" onclick="window.close()">CLOSE</button>
			</div>
			<section class="product-label">
				<?php if($logo=business_logo_url()):?>
				<img class="receipt-logo" src="
				<?=e($logo)?>
				" alt="Company logo">
				<?php endif;?>
				<div class="muted">
					<?=e(setting('business_name','Smart POS'))?>
				</div>
				<h1>
					<?=e($product['name'])?>
					</h1>
					<?php if(!empty($product['category_name'])):?>
					<div class="muted">
						<?=e($product['category_name'])?>
					</div>
					<?php endif;?>
					<div class="price">
						<?=e(money($product['sale_price']))?>
					</div>
					<div class="code-panels">
						<div class="barcode-box">
							<div class="section-title">Barcode</div>
							<?=code128_svg((string)$product['barcode'],62,2)?>
							<p class="muted">Scan this code on the Sell/POS page.</p>
						</div>
						<div class="qr-box">
							<div class="section-title">QR Code</div>
							<div data-product-qr="
							<?=e($product['barcode'])?>
							"></div>
						</div>
					</div>
					<?php if(!empty($product['sku'])):?>
					<p>SKU:
					<?=e($product['sku'])?>
				</p>
				<?php endif;?>
			</section>
		</main>
		<script src="
		<?=e(asset('vendor/qr-generator.js'))?>
		"></script>
		<script>(function(){var el=document.querySelector('[data-product-qr]');if(el&&window.SmartPOSQR){try{el.innerHTML=window.SmartPOSQR.renderSvg(el.dataset.productQr,180);}catch(e){el.textContent=el.dataset.productQr;}}})();</script>
	</body>
</html>
