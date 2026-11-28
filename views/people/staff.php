<div class="page-head">
	<div>
		<h1>Staff</h1>
		<p class="subtle">Role-specific homes keep each job simple.</p>
	</div>
</div>
<div class="grid grid-2">
	<form class="card" method="post" action="
	<?=e(url('/staff/save'))?>
	">
	<?=csrf_field()?>
	<h3>Add Staff Account</h3>
	<div class="field">
		<label>Name</label>
		<input name="name" required></div>
		<div class="field">
			<label>Email</label>
			<input type="email" name="email" required></div>
			<div class="field">
				<label>Role</label>
				<select name="role">
					<?php foreach(['manager','accountant','cashier','storekeeper','customer_care','waiter','bartender','chef','hookah'] as $r):?>
					<option value="
					<?=e($r)?>
					">
					<?=e(ucwords(str_replace('_',' ',$r)))?>
				</option>
				<?php endforeach;?>
			</select>
		</div>
		<div class="field">
			<label>Password</label>
			<input type="password" name="password" required minlength="6"></div>
			<input type="hidden" name="is_active" value="1">
			<button class="btn btn-primary btn-block" style="margin-top:12px">CREATE ACCOUNT</button>
		</form>
		<div class="card list">
			<?php foreach($staff as $u):?>
			<div class="list-row">
				<div>
					<strong>
						<?=e($u['name'])?>
					</strong>
					<div class="muted">
						<?=e(ucwords(str_replace('_',' ',$u['role'])))?>
						Â·
						<?=e($u['email'])?>
					</div>
				</div>
				<span class="badge
				<?=$u['is_active']?'green':'red'?>
				">
				<?=$u['is_active']?'ACTIVE':'OFF'?>
			</span>
		</div>
		<?php endforeach;?>
	</div>
</div>
