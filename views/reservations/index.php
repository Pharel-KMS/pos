<div class="page-head">
	<div>
		<h1>Reservations</h1>
		<p class="subtle">Keep booking work simple: who, when, how many, where.</p>
	</div>
</div>
<div class="grid grid-2">
	<form class="card" method="post" action="
	<?=e(url('/reservations'))?>
	">
	<?=csrf_field()?>
	<h3>New Reservation</h3>
	<div class="field">
		<label>Existing customer (optional)</label>
		<select name="customer_id">
			<option value="">New / walk-in customer</option>
			<?php foreach($customers as $c):?>
			<option value="
			<?=e($c['id'])?>
			">
			<?=e($c['name'])?>
			Â·
			<?=e($c['phone']??'')?>
		</option>
		<?php endforeach;?>
	</select>
</div>
<div class="field">
	<label>Customer name</label>
	<input name="customer_name"></div>
	<div class="field">
		<label>Phone</label>
		<input name="phone"></div>
		<div class="form-grid">
			<div class="field">
				<label>Date</label>
				<input type="date" name="reservation_date" value="
				<?=e(date('Y-m-d'))?>
				"></div>
				<div class="field">
					<label>Time</label>
					<input type="time" name="reservation_time" value="18:00"></div>
					<div class="field">
						<label>Guests</label>
						<input type="number" name="guests" min="1" value="2"></div>
						<div class="field">
							<label>Table</label>
							<select name="table_id">
								<option value="">Choose later</option>
								<?php foreach($tables as $t):?>
								<option value="
								<?=e($t['id'])?>
								">
								<?=e($t['name'])?>
								Â·
								<?=e($t['area'])?>
							</option>
							<?php endforeach;?>
						</select>
					</div>
				</div>
				<div class="field">
					<label>Note</label>
					<textarea name="note"></textarea>
				</div>
				<button class="btn btn-primary btn-block">SAVE RESERVATION</button>
			</form>
			<div class="card list">
				<?php foreach($reservations as $r):?>
				<div class="list-row">
					<div>
						<strong>
							<?=e($r['customer_name'])?>
							Â·
							<?=e($r['guests'])?>
							guests</strong>
							<div class="muted">
								<?=e($r['reservation_date'])?>
								<?=e(substr($r['reservation_time'],0,5))?>
								Â·
								<?=e($r['table_name']??$r['area']??'Table later')?>
							</div>
						</div>
						<form method="post" action="
						<?=e(url('/reservations/status'))?>
						">
						<?=csrf_field()?>
						<input type="hidden" name="id" value="
						<?=e($r['id'])?>
						">
						<select name="status" data-auto-submit>
							<?php foreach(['booked','seated','completed','cancelled'] as $s):?>
							<option
							<?=$r['status']===$s?'selected':''?>
							>
							<?=e(ucfirst($s))?>
						</option>
						<?php endforeach;?>
					</select>
				</form>
			</div>
			<?php endforeach;?>
			<?php if(!$reservations):?>
			<div class="empty">
				<div class="tick">
					<?=ui_icon('check-circle')?>
				</div>
				No reservations waiting.</div>
				<?php endif;?>
			</div>
		</div>
