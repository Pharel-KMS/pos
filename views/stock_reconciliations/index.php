<div class="page-head">
	<div>
		<div class="eyebrow">Management / Stock Control</div>
		<h1>Storekeeper Reconciliation</h1>
		<p class="subtle">Storekeepers submit physical closing counts. Management compares them with opening stock and every recorded movement.</p>
	</div>
</div>
<div class="tabs">
	<a class="tab
	<?=$status===''?'active':''?>
	" href="
	<?=e(url('/stock-reconciliations'))?>
	">ALL</a>
	<?php foreach(['open','closed','reconciled'] as $st):?>
	<a class="tab
	<?=$status===$st?'active':''?>
	" href="
	<?=e(url('/stock-reconciliations?status='.$st))?>
	">
	<?=e(strtoupper($st))?>
</a>
<?php endforeach;?>
</div>
<div class="card scroll-x" style="margin-top:14px">
	<table class="data-table">
		<thead>
			<tr>
				<th>Stock Shift</th>
				<th>Storekeeper</th>
				<th>Stock place</th>
				<th>Opened</th>
				<th>Closed</th>
				<th>Workflow</th>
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
					<?=e($r['user_name'])?>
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
			<span class="muted">â€”</span>
			<?php endif;?>
		</td>
		<td>
			<a class="btn btn-sm btn-secondary" href="
			<?=e(url('/stock-reconciliations/'.$r['id']))?>
			">
			<?=e($r['status']==='closed'?'RECONCILE':'VIEW')?>
		</a>
	</td>
</tr>
<?php endforeach;?>
</tbody>
</table>
</div>
