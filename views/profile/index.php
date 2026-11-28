<div class="page-head">
	<div>
		<h1>My Profile</h1>
		<p class="subtle">Update your own Smart POS account.</p>
	</div>
</div>
<div class="card form-card">
	<form method="post" action="
	<?=e(url('/profile'))?>
	">
	<?=csrf_field()?>
	<div class="form-grid">
		<div class="field">
			<label>Name</label>
			<input required name="name" value="
			<?=e($user['name'])?>
			"></div>
			<div class="field">
				<label>Role</label>
				<input disabled value="
				<?=e(strtoupper($user['role']))?>
				"></div>
				<div class="field">
					<label>Email</label>
					<input required type="email" name="email" value="
					<?=e($user['email'])?>
					"></div>
					<div class="field">
						<label>Phone</label>
						<input name="phone" value="
						<?=e($user['phone']??'')?>
						"></div>
						<div class="field">
							<label>Language</label>
							<select name="language">
								<option value="en"
								<?=$user['language']==='en'?'selected':''?>
								>English</option>
								<option value="fr"
								<?=$user['language']==='fr'?'selected':''?>
								>FranÃ§ais</option>
							</select>
						</div>
						<div class="field">
							<label>New password (optional)</label>
							<input type="password" name="password" minlength="6"></div>
						</div>
						<button class="btn btn-primary">SAVE PROFILE</button>
					</form>
				</div>
