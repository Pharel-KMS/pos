<main class="site-auth-shell">
	<section class="site-auth-card">
		<a class="brand" href="
		<?=e(site_url('/'))?>
		">
		<img src="
		<?=e(website_logo_url())?>
		" alt="">
		<span class="brand-name">
			<?=e(setting('business_name','Smart POS'))?>
		</span>
	</a>
	<h1>
		<?=e(site_t('staff_title'))?>
		</h1>
		<p>
			<?=e(site_t('staff_sub'))?>
		</p>
		<?php if($err=flash('error')):?>
		<div class="site-alert error">
			<?=e($err)?>
		</div>
		<?php endif;?>
		<form class="site-form" method="post" action="
		<?=e(site_url('/login'))?>
		">
		<?=csrf_field()?>
		<div class="field">
			<label>
				<?=e(site_t('email_address'))?>
			</label>
			<input type="email" name="email" required autofocus autocomplete="username"></div>
			<div class="field">
				<label>
					<?=e(site_t('password'))?>
				</label>
				<input type="password" name="password" required autocomplete="current-password"></div>
				<button class="btn btn-primary" type="submit">
					<?=ui_icon('log-in')?>
					<?=e(site_t('sign_in'))?>
				</button>
				<a class="btn btn-neutral" href="
				<?=e(site_url('/'))?>
				">
				<?=e(site_t('back_site'))?>
			</a>
		</form>
	</section>
</main>
