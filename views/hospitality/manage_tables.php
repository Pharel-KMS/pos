<div class="page-head">
	<div>
		<h1>Manage Tables</h1>
		<p class="subtle">Add or change tables without editing code or the sidebar.</p>
	</div>
	<a class="btn btn-secondary" href="
	<?=e(url('/tables'))?>
	">TABLE WORKSPACE</a>
</div>
<div class="grid grid-2">
	<form class="card" method="post" action="
	<?=e(url('/tables/manage'))?>
	">
	<?=csrf_field()?>
	<h3>Add Table</h3>
	<div class="field">
		<label>Table name</label>
		<input name="name" placeholder="T21" required></div>
		<div class="field">
			<label>Area</label>
			<input name="area" value="Main Bar"></div>
			<div class="field">
				<label>Seats</label>
				<input type="number" name="seats" min="1" value="4"></div>
				<input type="hidden" name="is_active" value="1">
				<button class="btn btn-primary btn-block">SAVE TABLE</button>
			</form>
			<div class="card list">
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
						<span class="badge
						<?=$t['is_active']?'green':'red'?>
						">
						<?=$t['is_active']?'ACTIVE':'OFF'?>
					</span>
				</div>
				<?php endforeach;?>
			</div>
		</div>
