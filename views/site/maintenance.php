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
		<?=e(site_t('website_unavailable'))?>
		</h1>
		<p>
			<?=e(site_t('website_unavailable_text'))?>
		</p>
		<a class="btn btn-primary" href="
		<?=e(site_url('/login'))?>
		">
		<?=ui_icon('log-in')?>
		<?=e(site_t('staff_login'))?>
	</a>
</section>
</main>
