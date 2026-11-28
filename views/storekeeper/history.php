<div class="page-head">
	<div>
		<div class="eyebrow">My work history</div>
		<h1>My Stock Reconciliations</h1>
		<p class="subtle">Your closing counts are reconciled by management. Finalized reconciliations can be viewed and printed.</p>
	</div>
	<a class="btn btn-primary" href="
	<?=e(url('/storekeeper/shift'))?>
	">MY STOCK SHIFT</a>
</div>
<div class="card scroll-x">
	<table class="data-table">
		<thead>
			<tr>
				<th>Shift</th>
				<th>Stock place</th>
				<th>Opened</th>
				<th>Closed</th>
				<th>Status</th>
				<th>Result</th>
				<th></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach($rows as $r):?>
			<tr>
				<td>
					<strong>
						<?=e($r['stock_shift_code'])?>
					</strong>
				</td>
				<td>
					<?=e($r['location_name'])?>
				</td>
				<td>
					<?=e($r['opened_at'])?>
				</td>
				<td>
					<?=e($r['closed_at']??'â€”')?>
				</td>
				<td>
					<span class="badge
					<?=$r['status']==='reconciled'?'green':($r['status']==='closed'?'orange':'blue')?>
					">
					<?=e(strtoupper($r['status']))?>
				</span>
			</td>
			<td>
				<?php if($r['status']==='reconciled'):?>
				<span class="variance-pill
				<?=e($r['reconciliation_result']??'balanced')?>
				">
				<?=e(strtoupper($r['reconciliation_result']??'balanced'))?>
			</span>
			<?php else:?>
			<span class="muted">
				<?=$r['status']==='closed'?'Waiting for management':'In progress'?>
			</span>
			<?php endif;?>
		</td>
		<td>
			<?php if($r['status']==='reconciled'):?>
			<a class="btn btn-sm btn-secondary" href="
			<?=e(url('/stock-reconciliations/'.$r['id']))?>
			">VIEW</a>
			<?php endif;?>
		</td>
	</tr>
	<?php endforeach;?>
</tbody>
</table>
</div>
