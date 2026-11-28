<!doctype html>
<html>
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width,initial-scale=1">
		<link rel="icon" type="image/png" sizes="32x32" href="
		<?=e(asset('icons/favicon-32.png'))?>
		">
		<title>
			<?=e($shift['stock_shift_code'])?>
			Â· Storekeeper Reconciliation</title>
			<style>body{font-family:Arial,sans-serif;color:#172329;margin:22px}.head{display:flex;justify-content:space-between;border-bottom:2px solid #0b756b;padding-bottom:12px}.brandblock{display:flex;align-items:center;gap:12px}.print-logo{width:54px;height:54px;object-fit:contain}.business{font-size:28px;font-weight:800}.system{font-size:12px;color:#61716f}.summary{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin:14px 0}.box{border:1px solid #ccd7d5;padding:10px}.shortage{background:#fff2f0}.overage{background:#fff8e8}.balanced{background:#ecfdf5}table{border-collapse:collapse;width:100%;font-size:9px;margin-top:14px}th,td{border:1px solid #ccd7d5;padding:5px;text-align:left}th{background:#eef5f4}.signatures{display:grid;grid-template-columns:1fr 1fr;gap:40px;margin-top:45px}.line{border-top:1px solid #333;padding-top:5px}.no-print{margin-bottom:16px}@media print{.no-print{display:none}body{margin:7mm}.summary{grid-template-columns:repeat(4,1fr)}}@media(max-width:700px){.summary{grid-template-columns:1fr 1fr}}</style>
		</head>
		<body>
			<div class="no-print">
				<button onclick="window.print()">PRINT</button>
			</div>
			<div class="head">
				<div class="brandblock">
					<?php if($logo=business_logo_url()):?>
					<img class="print-logo" src="
					<?=e($logo)?>
					" alt="Company logo">
					<?php endif;?>
					<div>
						<div class="business">
							<?=e(setting('business_name','Smart POS'))?>
						</div>
						<div class="system">Smart POS Â· Storekeeper Reconciliation</div>
					</div>
				</div>
				<div style="text-align:right">
					<strong>
						<?=e($shift['stock_shift_code'])?>
					</strong>
					<br>
					<?=e($shift['location_name'])?>
					<br>
					<?=e($shift['opened_at'])?>
					â†’
					<?=e($shift['closed_at'])?>
				</div>
			</div>
			<p>
				<strong>Storekeeper:</strong>
				<?=e($shift['user_name'])?>
				&nbsp;
				<strong>Final result:</strong>
				<?=e(strtoupper($shift['reconciliation_result']??$summary['suggested']))?>
			</p>
			<div class="summary">
				<div class="box balanced">
					<strong>Balanced products</strong>
					<br>
					<?=e($summary['balancedLines'])?>
				</div>
				<div class="box shortage">
					<strong>Shortage products</strong>
					<br>
					<?=e($summary['shortageLines'])?>
					Â·
					<?=e(money($summary['shortageValue']))?>
				</div>
				<div class="box overage">
					<strong>Overage products</strong>
					<br>
					<?=e($summary['overageLines'])?>
					Â·
					<?=e(money($summary['overageValue']))?>
				</div>
				<div class="box">
					<strong>Net variance value</strong>
					<br>
					<?=e(money(abs($summary['netValue'])))?>
				</div>
			</div>
			<table>
				<thead>
					<tr>
						<th>Product</th>
						<th>Opening</th>
						<th>Received</th>
						<th>Tr. In</th>
						<th>Returns</th>
						<th>Sold/Used</th>
						<th>Tr. Out</th>
						<th>Losses</th>
						<th>Fix/Count</th>
						<th>Expected</th>
						<th>Physical</th>
						<th>Variance</th>
						<th>Cost Value</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach($rows as $r):?>
					<tr>
						<td>
							<?=e($r['product_name'])?>
						</td>
						<td>
							<?=e(format_qty($r['opening']))?>
						</td>
						<td>
							<?=e(format_qty($r['received']))?>
						</td>
						<td>
							<?=e(format_qty($r['transfer_in']))?>
						</td>
						<td>
							<?=e(format_qty($r['returns']))?>
						</td>
						<td>
							<?=e(format_qty($r['sold_used']))?>
						</td>
						<td>
							<?=e(format_qty($r['transfer_out']))?>
						</td>
						<td>
							<?=e(format_qty($r['losses']))?>
						</td>
						<td>
							<?=e(format_qty($r['adjustments']))?>
						</td>
						<td>
							<?=e(format_qty($r['expected']))?>
						</td>
						<td>
							<?=e($r['counted']===null?'â€”':format_qty($r['counted']))?>
						</td>
						<td>
							<?=e($r['difference']===null?'â€”':variance_label($r['difference']).' '.format_qty(abs($r['difference'])))?>
						</td>
						<td>
							<?=e($r['variance_value']===null?'â€”':money(abs($r['variance_value'])))?>
						</td>
					</tr>
					<?php endforeach;?>
				</tbody>
			</table>
			<?php if($shift['variance_reason']):?>
			<p>
				<strong>Reason / explanation:</strong>
				<br>
				<?=nl2br(e($shift['variance_reason']))?>
			</p>
			<?php endif;?>
			<?php if($shift['reconciliation_note']):?>
			<p>
				<strong>Management note:</strong>
				<br>
				<?=nl2br(e($shift['reconciliation_note']))?>
			</p>
			<?php endif;?>
			<p>
				<strong>Reconciled by:</strong>
				<?=e($shift['reconciled_by_name']??'Management')?>
				Â·
				<?=e($shift['reconciled_at'])?>
			</p>
			<div class="signatures">
				<div class="line">Storekeeper signature</div>
				<div class="line">Manager / Accountant signature</div>
			</div>
		</body>
	</html>
