<div class="page-head">
	<div>
		<h1>Search</h1>
		<p class="subtle">
			<?=e($q!==''?'Results for â€œ'.$q.'â€':'Find product, customer, receipt, table or order')?>
		</p>
	</div>
</div>
<form class="card" action="
<?=e(base_url('index.php'))?>
" method="get">
<input type="hidden" name="route" value="/search">
<div class="field">
	<label>Search anything</label>
	<input name="q" value="
	<?=e($q)?>
	" autofocus></div>
	<button class="btn btn-primary" style="margin-top:10px">SEARCH</button>
</form>
<?php if($q!==''):?>
<div class="grid grid-2" style="margin-top:14px">
	<?php if($products):?>
	<div class="card">
		<h3>Products / Menu</h3>
		<?php foreach($products as $p):?>
		<div class="list-row">
			<div>
				<strong>
					<?=e($p['name'])?>
				</strong>
				<div class="muted">
					<?=e(money($p['sale_price']))?>
					Â·
					<?=e($p['sku']??$p['barcode']??'')?>
				</div>
			</div>
			<?php if(in_array($mode,['retail','hybrid'],true)):?>
			<a class="btn btn-sm btn-secondary" href="
			<?=e(url('/sell?q='.rawurlencode($p['name'])))?>
			">SELL</a>
			<?php endif;?>
		</div>
		<?php endforeach;?>
	</div>
	<?php endif;?>
	<?php if($customers):?>
	<div class="card">
		<h3>Customers</h3>
		<?php foreach($customers as $c):?>
		<div class="list-row">
			<div>
				<strong>
					<?=e($c['name'])?>
				</strong>
				<div class="muted">
					<?=e($c['phone']??'')?>
					Â·
					<?=e(money($c['total_spent']))?>
				</div>
			</div>
			<a class="btn btn-sm btn-secondary" href="
			<?=e(url('/customers/'.$c['id']))?>
			">OPEN</a>
		</div>
		<?php endforeach;?>
	</div>
	<?php endif;?>
	<?php if($tables):?>
	<div class="card">
		<h3>Tables</h3>
		<?php foreach($tables as $t):?>
		<div class="list-row">
			<div>
				<strong>
					<?=e($t['name'])?>
				</strong>
				<div class="muted">
					<?=e($t['area'])?>
					Â·
					<?=e($t['seats'])?>
					seats</div>
				</div>
				<a class="btn btn-sm btn-secondary" href="
				<?=e(url('/tables?area='.rawurlencode($t['area'])))?>
				">OPEN</a>
			</div>
			<?php endforeach;?>
		</div>
		<?php endif;?>
		<?php if($orders):?>
		<div class="card">
			<h3>Orders</h3>
			<?php foreach($orders as $o):?>
			<div class="list-row">
				<div>
					<strong>
						<?=e($o['table_name']??$o['order_code'])?>
					</strong>
					<div class="muted">
						<?=e(human_order_status($o['status']))?>
						Â·
						<?=e(money($o['total']))?>
					</div>
				</div>
				<a class="btn btn-sm btn-secondary" href="
				<?=e(url('/hospitality/order/'.$o['id']))?>
				">OPEN</a>
			</div>
			<?php endforeach;?>
		</div>
		<?php endif;?>
		<?php if($sales):?>
		<div class="card">
			<h3>Receipts</h3>
			<?php foreach($sales as $s):?>
			<div class="list-row">
				<div>
					<strong>
						<?=e($s['sale_code'])?>
					</strong>
					<div class="muted">
						<?=e(money($s['total']))?>
						Â·
						<?=e($s['created_at'])?>
					</div>
				</div>
				<a class="btn btn-sm btn-secondary" href="
				<?=e(url('/receipt/sale/'.$s['id']))?>
				">OPEN</a>
			</div>
			<?php endforeach;?>
		</div>
		<?php endif;?>
	</div>
	<?php if(!$products&&!$customers&&!$sales&&!$orders&&!$tables):?>
	<div class="card empty" style="margin-top:14px">Nothing matches â€œ
	<?=e($q)?>
	â€.</div>
	<?php endif;?>
	<?php endif;?>
