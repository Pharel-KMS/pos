<div class="page-head">
	<div>
		<h1>Customer Debts</h1>
		<p class="subtle">Pay Later should stay clear: who owes, how much, and when.</p>
	</div>
</div>
<div class="card list">
	<?php foreach($debts as $d):?>
	<div class="list-row">
		<div>
			<strong>
				<?=e($d['customer_name'])?>
				Â·
				<?=e(money($d['remaining_amount']))?>
			</strong>
			<div class="muted">
				<?=e($d['debt_code'])?>
				<?=!empty($d['due_date'])?' Â· Due '.e($d['due_date']):''?>
				Â·
				<?=e(ucfirst($d['status']))?>
			</div>
		</div>
		<form method="post" action="
		<?=e(url('/debts/payment'))?>
		">
		<?=csrf_field()?>
		<input type="hidden" name="debt_id" value="
		<?=e($d['id'])?>
		">
		<div class="actions">
			<input style="width:130px" type="number" name="amount" min="1" max="
			<?=e($d['remaining_amount'])?>
			" value="
			<?=e($d['remaining_amount'])?>
			">
			<select name="method">
				<option value="cash">Cash</option>
				<option value="momo">MTN MoMo</option>
				<option value="orange">Orange</option>
				<option value="card">Card</option>
				<option value="bank">Bank</option>
			</select>
			<button class="btn btn-primary">RECORD PAYMENT</button>
		</div>
	</form>
	<form method="post" action="
	<?=e(url('/debts/note'))?>
	" style="margin-top:8px">
	<?=csrf_field()?>
	<input type="hidden" name="debt_id" value="
	<?=e($d['id'])?>
	">
	<div class="actions">
		<input name="note" value="
		<?=e($d['note']??'')?>
		" placeholder="Debt note / follow-up">
		<button class="btn btn-sm btn-secondary">SAVE NOTE</button>
	</div>
</form>
</div>
<?php endforeach;?>
<?php if(!$debts):?>
<div class="empty">
	<div class="tick">
		<?=ui_icon('check-circle')?>
	</div>
	No overdue customer debts.</div>
	<?php endif;?>
</div>
