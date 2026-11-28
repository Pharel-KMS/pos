<div class="page-head">
	<div>
		<div class="eyebrow">Table â†’ Order â†’ Serve â†’ Pay</div>
		<h1>Tables</h1>
		<p class="subtle">Choose the table that needs you.</p>
	</div>
	<div class="actions">
		<?php if(feature('bar',true)):?>
		<form method="post" action="
		<?=e(url('/orders/counter'))?>
		">
		<?=csrf_field()?>
		<input type="hidden" name="order_type" value="counter">
		<button class="btn btn-primary">BAR COUNTER ORDER</button>
	</form>
	<?php endif;?>
	<?php if(feature('takeaway')):?>
	<form method="post" action="
	<?=e(url('/orders/counter'))?>
	">
	<?=csrf_field()?>
	<input type="hidden" name="order_type" value="takeaway">
	<button class="btn btn-secondary">TAKEAWAY</button>
</form>
<?php endif;?>
<?php if(feature('delivery')):?>
<form method="post" action="
<?=e(url('/orders/counter'))?>
">
<?=csrf_field()?>
<input type="hidden" name="order_type" value="delivery">
<button class="btn btn-secondary">DELIVERY</button>
</form>
<?php endif;?>
</div>
</div>
<?php if(($onlinePending??0)>0):?>
<div class="callout success" style="margin-bottom:14px">
	<div class="split">
		<div>
			<strong>
				<?=e($onlinePending)?>
				new online menu order
				<?=($onlinePending??0)===1?'':'s'?>
			</strong>
			<div class="muted">Review the order and allocate the customer to a free table.</div>
		</div>
		<a class="btn btn-primary" href="
		<?=e(url('/website-orders?channel=hospitality&status=pending'))?>
		">
		<?=ui_icon('globe')?>
		OPEN ONLINE ORDERS</a>
	</div>
</div>
<?php endif;?>
<div class="callout mobile-only" data-first-tip="waiter_tables">Start by choosing a table.
<button class="btn btn-sm btn-secondary" type="button" data-tip-close>GOT IT</button>
</div>
<div class="tabs">
	<a class="tab
	<?=$area===''?'active':''?>
	" href="
	<?=e(url('/tables'))?>
	">ALL</a>
	<?php foreach($areas as $a):?>
	<a class="tab
	<?=$area===$a['area']?'active':''?>
	" href="
	<?=e(url('/tables?area='.rawurlencode($a['area'])))?>
	">
	<?=e($a['area'])?>
</a>
<?php endforeach;?>
</div>
<div class="table-grid" style="margin-top:14px">
	<?php foreach($tables as $t):?>
	<?php [$label,$tone]=human_table_status($t['order_id']?['status'=>$t['order_status']]:null);?>
	<div class="table-card status-
	<?=e($tone)?>
	">
	<div>
		<div class="table-name">
			<?=e($t['name'])?>
		</div>
		<div class="status
		<?=e($tone)?>
		">
		<span class="status-dot" aria-hidden="true"></span>
		<?=e($label)?>
	</div>
</div>
<?php if($t['order_id']):?>
<div>
	<strong>
		<?=e(money($t['total']))?>
	</strong>
	<div class="muted">
		<?=e($t['waiter_name']??'')?>
	</div>
	<a class="btn btn-primary btn-block" style="margin-top:8px" href="
	<?=e(url('/hospitality/order/'.$t['order_id']))?>
	">OPEN</a>
</div>
<?php else:?>
<div class="muted">
	<?=e($t['seats'])?>
	seats</div>
	<a class="btn btn-primary btn-block" style="margin-top:8px" href="
	<?=e(url('/tables/open/'.$t['id']))?>
	">OPEN TABLE</a>
	<?php endif;?>
</div>
<?php endforeach;?>
</div>
<?php if(!$tables):?>
<div class="card empty">
	<div class="tick">
		<?=ui_icon('plus-circle')?>
	</div>
	No tables created yet.
	<br>
	<?php if(in_array(current_user()['role']??'',['admin','manager'],true)):?>
	<a class="btn btn-primary" href="
	<?=e(url('/tables/manage'))?>
	">CREATE TABLES</a>
	<?php else:?>
	<span class="muted">Ask a manager to create the tables.</span>
	<?php endif;?>
</div>
<?php endif;?>
