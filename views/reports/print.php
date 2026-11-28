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
		<title>
			<?=e($title)?>
		</title>
		<style>body{font-family:Arial,sans-serif;color:#172329;margin:22px}.head{display:flex;justify-content:space-between;border-bottom:2px solid #0b756b;padding-bottom:12px}.brandblock{display:flex;align-items:center;gap:12px}.report-logo{width:54px;height:54px;object-fit:contain}.business{font-size:28px;font-weight:800}.system{font-size:12px;color:#61716f}table{border-collapse:collapse;width:100%;font-size:11px;margin-top:18px}th,td{border:1px solid #ccd7d5;padding:6px;text-align:left}th{background:#eef5f4}.no-print{margin-bottom:16px}@media print{.no-print{display:none}body{margin:7mm}}</style>
	</head>
	<body>
		<div class="no-print">
			<button onclick="window.print()">PRINT</button>
		</div>
		<div class="head">
			<div class="brandblock">
				<?php if($logo=business_logo_url()):?>
				<img class="report-logo" src="
				<?=e($logo)?>
				" alt="Company logo">
				<?php endif;?>
				<div>
					<div class="business">
						<?=e(setting('business_name','Smart POS'))?>
					</div>
					<div class="system">Smart POS</div>
				</div>
			</div>
			<div style="text-align:right">
				<strong>
					<?=e($title)?>
				</strong>
				<br>
				<?=e($start)?>
				to
				<?=e($end)?>
				<br>Printed
				<?=e(date('Y-m-d H:i:s'))?>
			</div>
		</div>
		<?php if(!$rows):?>
		<p>No data.</p>
		<?php else:?>
		<table>
			<thead>
				<tr>
					<?php foreach(array_keys($rows[0]) as $h):?>
					<th>
						<?=e(ucwords(str_replace('_',' ',$h)))?>
					</th>
					<?php endforeach;?>
				</tr>
			</thead>
			<tbody>
				<?php foreach($rows as $r):?>
				<tr>
					<?php foreach($r as $v):?>
					<td>
						<?=e($v===null?'':$v)?>
					</td>
					<?php endforeach;?>
				</tr>
				<?php endforeach;?>
			</tbody>
		</table>
		<?php endif;?>
	</body>
</html>
