<main>
	<section class="page-hero">
		<div class="container">
			<p class="eyebrow">
				<?=e(site_t('order_basket'))?>
			</p>
			<h1 class="page-title">
				<?=e($activeOrder?site_t('add_to_existing_order'):site_t('send_order'))?>
				</h1>
				<p>
					<?=e($activeOrder?site_t('existing_order_instruction'):site_t('first_order_instruction'))?>
				</p>
			</div>
		</section>
		<section class="section">
			<div class="container">
				<div class="checkout-grid">
					<form class="site-form order-summary-box" method="post" action="
					<?=e(site_url('/checkout'))?>
					">
					<?=csrf_field()?>
					<?php if($activeOrder):?>
					<div class="active-order-banner">
						<div>
							<strong>
								<?=e($activeOrder['order_code'])?>
							</strong>
							<span>
								<?=e($activeOrder['customer_name'])?>
								Â·
								<?=e($activeOrder['table_name']?:site_t('waiting_table'))?>
							</span>
						</div>
					</div>
					<p>
						<?=e(site_t('items_join_same_bill'))?>
					</p>
					<?php else:?>
					<h2>
						<?=e(site_t('who_is_ordering'))?>
						</h2>
						<div class="field">
							<label>
								<?=e(site_t('name'))?>
								*</label>
								<input name="name" required autocomplete="name"></div>
								<div class="field">
									<label>
										<?=e(site_t('phone'))?>
										*</label>
										<input name="phone" required autocomplete="tel"></div>
										<div class="field">
											<label>
												<?=e(site_t('email'))?>
											</label>
											<input type="email" name="email" autocomplete="email"></div>
											<div class="field">
												<label>
													<?=e(site_t('number_of_guests'))?>
												</label>
												<input type="number" min="1" max="50" name="guest_count" value="1"></div>
												<div class="field">
													<label>
														<?=e(site_t('notes'))?>
														<small>
															<?=e(site_t('optional'))?>
														</small>
													</label>
													<textarea name="notes" placeholder="
													<?=e(site_t('order_note_example'))?>
													"></textarea>
												</div>
												<?php endif;?>
												<button class="btn btn-primary btn-block" type="submit">
													<?=ui_icon('send')?>
													<?=e($activeOrder?site_t('add_to_my_order'):site_t('send_to_waiter'))?>
												</button>
											</form>
											<aside class="order-summary-box">
												<h2>
													<?=e(site_t('order_items'))?>
													</h2>
													<?php foreach($items as $i):?>
													<p>
														<strong>
															<?=e($i['qty'])?>
															Ã—
															<?=e(site_language()==='fr'&&($i['name_fr']??'')?$i['name_fr']:$i['name'])?>
														</strong>
														<span style="float:right">
															<?=e(money($i['line_total']))?>
														</span>
													</p>
													<?php endforeach;?>
													<hr>
													<p class="cart-total">
														<span>
															<?=e(site_t('order_total'))?>
														</span>
														<strong>
															<?=e(money($total))?>
														</strong>
													</p>
												</aside>
											</div>
										</div>
									</section>
								</main>
