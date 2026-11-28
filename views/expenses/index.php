<div class="page-head">
	<div>
		<h1>Expenses</h1>
	</div>
</div>
<div class="grid grid-2">
	<form class="card" method="post" action="
	<?=e(url('/expenses'))?>
	">
	<?=csrf_field()?>
	<h3>Add Expense</h3>
	<div class="field">
		<label>Category</label>
		<input name="category" value="Other"></div>
		<div class="field">
			<label>Description</label>
			<input name="description"></div>
			<div class="field">
				<label>Amount</label>
				<input type="number" min="1" step="0.01" name="amount" required></div>
				<div class="field">
					<label>Payment</label>
					<select name="payment_method">
						<option value="cash">Cash</option>
						<option value="momo">MTN MoMo</option>
						<option value="orange">Orange</option>
						<option value="card">Card</option>
						<option value="bank">Bank</option>
					</select>
				</div>
				<div class="field">
					<label>Date</label>
					<input type="date" name="expense_date" value="
					<?=e(date('Y-m-d'))?>
					"></div>
					<button class="btn btn-primary btn-block" style="margin-top:12px">SAVE EXPENSE</button>
				</form>
				<div class="card list">
					<?php foreach($expenses as $x):?>
					<div class="list-row">
						<div>
							<strong>
								<?=e($x['category'])?>
							</strong>
							<div class="muted">
								<?=e($x['description']??'')?>
								Â·
								<?=e($x['expense_date'])?>
							</div>
						</div>
						<strong>
							<?=e(money($x['amount']))?>
						</strong>
					</div>
					<?php endforeach;?>
				</div>
			</div>
