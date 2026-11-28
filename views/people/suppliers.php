<div class="page-head">
	<div>
		<h1>Suppliers</h1>
	</div>
	<a class="btn btn-primary" href="
	<?=e(url('/purchases/new'))?>
	">RECEIVE STOCK</a>
</div>
<div class="grid grid-2">
	<form class="card" method="post" action="
	<?=e(url('/suppliers/save'))?>
	">
	<?=csrf_field()?>
	<h3>Add Supplier</h3>
	<div class="field">
		<label>Name</label>
		<input name="name" required></div>
		<div class="field">
			<label>Phone</label>
			<input name="phone"></div>
			<div class="field">
				<label>Email</label>
				<input name="email" type="email"></div>
				<div class="field">
					<label>Tax / VAT number</label>
					<input name="tax_number"></div>
					<button class="btn btn-primary btn-block" style="margin-top:12px">SAVE</button>
				</form>
				<div class="card list">
					<?php foreach($suppliers as $s):?>
					<div class="list-row">
						<div>
							<strong>
								<?=e($s['name'])?>
							</strong>
							<div class="muted">
								<?=e($s['phone']??'')?>
								Â·
								<?=e($s['email']??'')?>
							</div>
						</div>
					</div>
					<?php endforeach;?>
				</div>
			</div>
