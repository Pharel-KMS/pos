<div class="actions" style="margin-bottom:12px">
	<a class="btn btn-secondary" href="
	<?=e(url('/reports/export?type=audit'))?>
	">EXPORT CSV</a>
</div>
<div class="page-head">
	<div>
		<h1>Audit</h1>
		<p class="subtle">A simple trail of important actions. Technical details stay out of normal staff screens.</p>
	</div>
</div>
<div class="card">
	<div class="scroll-x">
		<table class="data-table">
			<thead>
				<tr>
					<th>When</th>
					<th>User</th>
					<th>Action</th>
					<th>Type</th>
					<th>ID</th>
					<th>Details</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach($logs as $r):?>
				<tr>
					<td>
						<?=e($r['created_at'])?>
					</td>
					<td>
						<?=e($r['user_name']??'System')?>
					</td>
					<td>
						<?=e(ucwords(str_replace('_',' ',$r['action'])))?>
					</td>
					<td>
						<?=e($r['entity_type'])?>
					</td>
					<td>
						<?=e($r['entity_id']??'')?>
					</td>
					<td>
						<small>
							<?=e($r['details_json']??'')?>
						</small>
					</td>
				</tr>
				<?php endforeach;?>
			</tbody>
		</table>
	</div>
</div>
