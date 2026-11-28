<div class="page-head">
	<div>
		<h1>Held Sales</h1>
		<p class="subtle">Resume a sale without rebuilding the basket.</p>
	</div>
	<a class="btn btn-primary" href="
	<?=e(url('/sell'))?>
	">New Sale</a>
</div>
<div class="card list">
	<?php foreach($sales as $s):?>
	<div class="list-row">
		<div>
			<strong>
				<?=e($s['sale_code'])?>
			</strong>
			<div class="muted">
				<?=e($s['customer_name']??'Walk-in Customer')?>
				Â·
				<?=e(money($s['total']))?>
				Â·
				<?=e($s['created_at'])?>
			</div>
		</div>
		<a class="btn btn-secondary" href="
		<?=e(url('/held-sales/resume/'.$s['id']))?>
		">RESUME</a>
	</div>
	<?php endforeach;?>
	<?php if(!$sales):?>
	<div class="empty">
		<div class="tick">
			<?=ui_icon('check-circle')?>
		</div>
		No held sales.</div>
		<?php endif;?>
	</div>
