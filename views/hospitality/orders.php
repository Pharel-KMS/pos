<div class="page-head">
	<div>
		<h1>Orders</h1>
		<p class="subtle">Open work first. Human statuses instead of database codes.</p>
	</div>
	<a class="btn btn-secondary" href="
	<?=e(url('/tables'))?>
	">Tables</a>
</div>
<div class="card list">
	<?php foreach($orders as $o):?>
	<div class="list-row">
		<div>
			<strong>
				<?=e($o['table_name']??ucfirst($o['order_type']).' '.$o['order_code'])?>
			</strong>
			<span class="badge
			<?=in_array($o['status'],['waiting_payment','wants_bill'],true)?'red':'blue'?>
			">
			<?=e(human_order_status($o['status']))?>
		</span>
		<div class="muted">
			<?=e($o['waiter_name']??'')?>
			Â·
			<?=e(money($o['total']))?>
			Â·
			<?=e($o['updated_at'])?>
		</div>
	</div>
	<a class="btn btn-primary" href="
	<?=e(url('/hospitality/order/'.$o['id']))?>
	">OPEN</a>
</div>
<?php endforeach;?>
<?php if(!$orders):?>
<div class="empty">
	<div class="tick">
		<?=ui_icon('check-circle')?>
	</div>
	No open orders.</div>
	<?php endif;?>
</div>
