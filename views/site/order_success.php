<main>
	<section class="section">
		<div class="container order-success">
			<div class="trust-icon" style="margin:auto">
				<?=ui_icon('check-circle')?>
			</div>
			<p class="eyebrow">
				<?=e(site_t('order_received'))?>
			</p>
			<h1>
				<?=e(site_t('order_received'))?>
				</h1>
				<p>
					<?=e(site_t('order_received_text'))?>
				</p>
				<p>
					<?=e(site_t('order_code'))?>
				</p>
				<div class="order-code">
					<?=e($order['order_code'])?>
				</div>
				<p>
					<?=e(site_t('total'))?>
					:
					<strong>
						<?=e(money($order['total']))?>
					</strong>
				</p>
				<a class="btn btn-primary" href="
				<?=e(site_url('/'))?>
				">
				<?=e(site_t('back_home'))?>
			</a>
		</div>
	</section>
</main>
