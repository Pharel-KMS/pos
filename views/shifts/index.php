<div class="page-head">
	<div>
		<div class="eyebrow">Management / Accounting</div>
		<h1>Shift Management</h1>
		<p class="subtle">Cashiers submit physical counts without seeing system-expected amounts. Management reconciles and prints the result here.</p>
	</div>
</div>
<div class="tabs">
	<a class="tab
	<?=$status===''?'active':''?>
	" href="
	<?=e(url('/shifts'))?>
	">ALL</a>
	<?php foreach(['open','closed','reconciled'] as $st):?>
	<a class="tab
	<?=$status===$st?'active':''?>
	" href="
	<?=e(url('/shifts?status='.$st))?>
	">
	<?=e(strtoupper($st))?>
</a>
<?php endforeach;?>
</div>
<div class="card scroll-x" style="margin-top:14px">
	<table class="data-table">
		<thead>
			<tr>
				<th>Shift</th>
				<th>Cashier</th>
				<th>Opened</th>
				<th>Closed</th>
				<th>Workflow</th>
				<th>Reconciliation result</th>
				<th></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach($shifts as $s):?>
			<tr>
				<td>
					<strong>
						<?=e($s['shift_code'])?>
					</strong>
				</td>
				<td>
					<?=e($s['user_name'])?>
				</td>
				<td>
					<?=e($s['opened_at'])?>
				</td>
				<td>
					<?=e($s['closed_at']??'â€”')?>
				</td>
				<td>
					<span class="badge
					<?=$s['status']==='reconciled'?'green':($s['status']==='closed'?'orange':'blue')?>
					">
					<?=e(strtoupper($s['status']))?>
				</span>
			</td>
			<td>
				<?php if($s['status']==='reconciled'): $rr=$s['reconciliation_result']?:'balanced';?>
				<span class="variance-pill
				<?=e($rr)?>
				">
				<?=e(strtoupper($rr))?>
			</span>
			<?php else:?>
			<span class="muted">â€”</span>
			<?php endif;?>
		</td>
		<td>
			<a class="btn btn-sm btn-secondary" href="
			<?=e(url('/shifts/'.$s['id']))?>
			">
			<?=e($s['status']==='open'?'VIEW':($s['status']==='closed'?'RECONCILE':'VIEW'))?>
		</a>
	</td>
</tr>
<?php endforeach;?>
</tbody>
</table>
</div>
