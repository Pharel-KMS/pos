<main>
	<section class="page-hero">
		<div class="container">
			<p class="eyebrow">
				<?=e(site_t('checkout'))?>
			</p>
			<h1 class="page-title">
				<?=e(site_t('checkout_title'))?>
				</h1>
				<p>
					<?=e(site_t('reserve_stock'))?>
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
					<h2>
						<?=e(site_t('customer_details'))?>
						</h2>
						<div class="field">
							<label>
								<?=e(site_t('name'))?>
								*</label>
								<input name="name" required></div>
								<div class="field">
									<label>
										<?=e(site_t('phone'))?>
										*</label>
										<input name="phone" required></div>
										<div class="field">
											<label>
												<?=e(site_t('email'))?>
											</label>
											<input type="email" name="email"></div>
											<div class="field">
												<label>
													<?=e(site_t('town'))?>
												</label>
												<input name="town"></div>
												<div class="field">
													<label>
														<?=e(site_t('quarter'))?>
													</label>
													<input name="quarter"></div>
													<div class="field">
														<label>
															<?=e(site_t('address'))?>
														</label>
														<textarea name="address"></textarea>
													</div>
													<div class="field">
														<label>
															<?=e(site_t('fulfillment'))?>
														</label>
														<select name="fulfillment">
															<option value="pickup">
																<?=e(site_t('pickup'))?>
															</option>
															<option value="delivery">
																<?=e(site_t('delivery'))?>
															</option>
														</select>
													</div>
													<div class="field">
														<label>
															<?=e(site_t('payment_preference'))?>
														</label>
														<select name="payment_preference">
															<option value="cash">Cash</option>
															<option value="momo">MTN MoMo</option>
															<option value="orange">Orange Money</option>
															<option value="card">Card</option>
															<option value="bank">Bank</option>
															<option value="split">Split Payment</option>
														</select>
														<small>
															<?=e(site_t('payment_note'))?>
														</small>
													</div>
													<div class="field">
														<label>
															<?=e(site_t('notes'))?>
														</label>
														<textarea name="notes"></textarea>
													</div>
													<button class="btn btn-primary" type="submit">
														<?=e(site_t('place_order'))?>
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
