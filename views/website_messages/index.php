<div class="page-head">
	<div>
		<div class="eyebrow">Website</div>
		<h1>Website Messages</h1>
		<p class="subtle">Messages submitted from the public Contact page.</p>
	</div>
</div>
<div class="card scroll-x">
	<table class="data-table">
		<thead>
			<tr>
				<th>From</th>
				<th>Contact</th>
				<th>Message</th>
				<th>Received</th>
				<th>Status</th>
				<th></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach($messages as $m):?>
			<tr>
				<td>
					<strong>
						<?=e($m['name'])?>
					</strong>
					<?php if($m['customer_name']):?>
					<div class="muted">Customer:
					<?=e($m['customer_name'])?>
				</div>
				<?php endif;?>
			</td>
			<td>
				<?=e($m['phone']??'')?>
				<div class="muted">
					<?=e($m['email']??'')?>
				</div>
			</td>
			<td>
				<?=e(mb_strimwidth($m['message'],0,80,'â€¦'))?>
			</td>
			<td>
				<?=e(date('d M Y H:i',strtotime($m['created_at'])))?>
			</td>
			<td>
				<span class="status-chip
				<?=e($m['status'])?>
				">
				<?=e(strtoupper($m['status']))?>
			</span>
		</td>
		<td>
			<a class="btn btn-sm btn-secondary" href="
			<?=e(url('/website-messages/'.$m['id']))?>
			">OPEN</a>
		</td>
	</tr>
	<?php endforeach;?>
	<?php if(!$messages):?>
	<tr>
		<td colspan="6">
			<div class="empty-card">No website messages.</div>
		</td>
	</tr>
	<?php endif;?>
</tbody>
</table>
</div>
