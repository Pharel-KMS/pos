<div class="page-head">
	<div>
		<div class="eyebrow">Website Order Payment</div>
		<h1>
			<?=e($order['order_code'])?>
			</h1>
			<p class="subtle">
				<?=e($order['customer_name'])?>
				Â·
				<?=e(money($order['total']))?>
			</p>
		</div>
	</div>
	<div class="grid-2">
		<section class="card">
			<h3>Items</h3>
			<?php foreach($items as $i):?>
			<div class="line-item">
				<span>
					<?=e(format_qty($i['qty']))?>
					Ã—
					<?=e($i['product_name'])?>
				</span>
				<strong>
					<?=e(money($i['line_total']))?>
				</strong>
			</div>
			<?php endforeach;?>
			<div class="total-row">
				<span>TOTAL DUE</span>
				<strong>
					<?=e(money($order['total']))?>
				</strong>
			</div>
		</section>
		<section class="card">
			<form method="post" action="
			<?=e(url('/website-orders/'.$order['id'].'/complete'))?>
			" data-payment-form>
			<?=csrf_field()?>
			<div class="field">
				<label>Payment type</label>
				<select name="payment_mode" data-payment-mode>
					<option value="single">One payment method</option>
					<option value="split">Split Payment</option>
				</select>
			</div>
			<div data-single-payment>
				<div class="field">
					<label>Method</label>
					<select name="method">
						<?php foreach($methods as $k=>$v):?>
						<option value="
						<?=e($k)?>
						">
						<?=e(payment_label($k))?>
					</option>
					<?php endforeach;?>
				</select>
			</div>
			<div class="field">
				<label>Amount received</label>
				<input type="number" step="0.01" min="0" name="amount_received" value="
				<?=e($order['total'])?>
				"></div>
				<div class="field">
					<label>Reference</label>
					<input name="reference" placeholder="Optional transaction/reference number"></div>
				</div>
				<div data-split-payment hidden>
					<p class="subtle">Enter the amount received through each method. Their sum should equal the bill, unless the allowed remainder is registered as debt.</p>
					<?php foreach($methods as $k=>$v):?>
					<div class="split-row">
						<strong>
							<?=e(payment_label($k))?>
						</strong>
						<input type="number" step="0.01" min="0" name="split_amount[
						<?=e($k)?>
						]" value="0" placeholder="Amount">
						<input name="split_reference[
						<?=e($k)?>
						]" placeholder="Reference"></div>
						<?php endforeach;?>
					</div>
					<div class="field">
						<label>If payment is short</label>
						<select name="shortfall_action">
							<option value="complete">Require full payment</option>
							<?php if(debt_allowed()):?>
							<option value="debt">Register remaining amount as customer debt</option>
							<?php endif;?>
						</select>
					</div>
					<?php if(debt_allowed()):?>
					<div class="field">
						<label>Debt due date (only if used)</label>
						<input type="date" name="due_date"></div>
						<?php endif;?>
						<div class="field">
							<label>Return change through</label>
							<select name="change_method">
								<option value="">Automatic</option>
								<?php foreach($methods as $k=>$v):?>
								<option value="
								<?=e($k)?>
								">
								<?=e(payment_label($k))?>
							</option>
							<?php endforeach;?>
						</select>
					</div>
					<button class="btn btn-primary btn-block" type="submit">
						<?=ui_icon('check-circle')?>
						COMPLETE PAYMENT & CREATE SALE</button>
					</form>
				</section>
			</div>
			<script>document.querySelector('[data-payment-mode]')?.addEventListener('change',e=>{const split=e.target.value==='split';document.querySelector('[data-single-payment]').hidden=split;document.querySelector('[data-split-payment]').hidden=!split});</script>
