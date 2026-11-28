<!doctype html>
<html>
	<head>
		<link rel="icon" type="image/png" sizes="32x32" href="
		<?=e(asset('icons/favicon-32.png'))?>
		">
		<link rel="shortcut icon" href="
		<?=e(asset('icons/favicon-32.png'))?>
		">
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width,initial-scale=1">
		<title>Smart POS Barcode Labels</title>
		<style>body{font-family:Arial,sans-serif;margin:18px;color:#111}.toolbar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px}.toolbar a,.toolbar button{padding:10px 14px;border:1px solid #aaa;border-radius:8px;background:#fff;font-weight:700;text-decoration:none;color:#111}.labels{display:grid;grid-template-columns:repeat(3,minmax(250px,1fr));gap:10px}.label{border:1px dashed #999;padding:10px;text-align:center;break-inside:avoid}.name{font-weight:700;margin-bottom:4px}.price{font-size:18px;font-weight:800}.label svg{max-width:100%;height:auto}@media(max-width:800px){.labels{grid-template-columns:repeat(2,minmax(0,1fr))}}@media print{.toolbar{display:none}.labels{grid-template-columns:repeat(3,1fr)}body{margin:0}.label{border:1px dashed #bbb}}</style>
	</head>
	<body>
		<div class="toolbar">
			<a href="
			<?=e(url('/advanced?section=catalog'))?>
			">Back</a>
			<button onclick="window.print()">Print Labels</button>
			<form method="get" action="
			<?=e(url('/advanced/barcodes'))?>
			">
			<input type="hidden" name="route" value="/advanced/barcodes">
			<input name="q" value="
			<?=e($q)?>
			" placeholder="Product, SKU or barcode">
			<button>Filter</button>
		</form>
	</div>
	<div class="labels">
		<?php foreach($products as $p):?>
		<div class="label">
			<div class="name">
				<?=e($p['name'])?>
			</div>
			<?=code128_svg((string)$p['barcode'])?>
			<div class="price">
				<?=e(money($p['sale_price']))?>
			</div>
			<?php if(!empty($p['sku'])):?>
			<small>SKU:
			<?=e($p['sku'])?>
		</small>
		<?php endif;?>
	</div>
	<?php endforeach;?>
</div>
</body>
</html>
