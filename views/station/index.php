<div class="page-head">
	<div>
		<div class="eyebrow">Next â†’ Prepare â†’ Ready</div>
		<h1>
			<?=e(strtoupper($station))?>
			</h1>
			<p class="subtle">
				<?=count($items)?>
				<?=e($status)?>
				item(s)</p>
			</div>
		</div>
		<div class="callout mobile-only" data-first-tip="station_
		<?=e($station)?>
		">The oldest waiting order appears first.
		<button class="btn btn-sm btn-secondary" type="button" data-tip-close>GOT IT</button>
	</div>
	<div class="tabs">
		<a class="tab
		<?=$status==='waiting'?'active':''?>
		" href="
		<?=e(url('/station/'.$station))?>
		">WAITING</a>
		<a class="tab
		<?=$status==='preparing'?'active':''?>
		" href="
		<?=e(url('/station/'.$station.'?status=preparing'))?>
		">PREPARING</a>
		<a class="tab
		<?=$status==='ready'?'active':''?>
		" href="
		<?=e(url('/station/'.$station.'?status=ready'))?>
		">READY</a>
	</div>
	<div class="grid grid-2" style="margin-top:14px">
		<?php foreach($items as $i):?>
		<article class="card">
			<div class="split">
				<div>
					<strong style="font-size:1.2rem">
						<?=e($i['table_name']??ucfirst($i['order_type']))?>
					</strong>
					<div class="muted">Waiting
					<?=e($i['wait_min'])?>
					min Â·
					<?=e($i['waiter_name']??'')?>
				</div>
			</div>
			<span class="badge
			<?=$i['wait_min']>=10?'red':'orange'?>
			">
			<?=e($i['wait_min'])?>
			MIN</span>
		</div>
		<h2>
			<?=e($i['qty'])?>
			Ã—
			<?=e($i['product_name'])?>
			</h2>
			<?php if($i['note']):?>
			<div class="callout warning">NOTE:
			<?=e($i['note'])?>
		</div>
		<?php endif;?>
		<?php if($i['status']==='pending'):?>
		<form method="post" action="
		<?=e(url('/station/start'))?>
		">
		<?=csrf_field()?>
		<input type="hidden" name="item_id" value="
		<?=e($i['id'])?>
		">
		<button class="btn btn-primary btn-block">START</button>
	</form>
	<?php elseif($i['status']==='preparing'):?>
	<form method="post" action="
	<?=e(url('/station/ready'))?>
	">
	<?=csrf_field()?>
	<input type="hidden" name="item_id" value="
	<?=e($i['id'])?>
	">
	<button class="btn btn-primary btn-block">ALL READY</button>
</form>
<?php else:?>
<div class="callout inline-icon-label">
	<?=ui_icon('check-circle')?>
	<span>Ready for pickup</span>
</div>
<?php endif;?>
</article>
<?php endforeach;?>
</div>
<?php if(!$items):?>
<div class="card empty" style="margin-top:14px">
	<div class="tick">
		<?=ui_icon('check-circle')?>
	</div>
	No
	<?=e($station)?>
	orders
	<?=e($status)?>
	.
	<br>
	<span class="muted">You're caught up.</span>
</div>
<?php endif;?>
