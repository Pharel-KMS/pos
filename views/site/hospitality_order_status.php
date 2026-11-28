<main>
	<section class="page-hero">
		<div class="container">
			<p class="eyebrow">
				<?=e(site_t('my_order'))?>
			</p>
			<h1 class="page-title">
				<?=e($order?$order['order_code']:site_t('no_active_order'))?>
				</h1>
				<?php if($order):?>
				<p>
					<?=e(site_t('order_status_help'))?>
				</p>
				<?php endif;?>
			</div>
		</section>
		<section class="section">
			<div class="container">
				<?php if(!$order):?>
				<div class="site-no-products">
					<h2>
						<?=e(site_t('no_active_order'))?>
						</h2>
						<p>
							<?=e(site_t('start_from_menu'))?>
						</p>
						<a class="btn btn-primary" href="
						<?=e(site_url('/menu'))?>
						">
						<?=e(site_t('view_menu'))?>
					</a>
				</div>
				<?php else:?>
				<?php $status=$order['status'];$canAdd=in_array($status,['pending','confirmed','assigned'],true)&&!in_array($order['hospitality_status']??'', ['waiting_payment','paid','cancelled'],true);?>
				<div class="order-status-shell">
					<section class="order-status-main">
						<div class="status-journey">
							<div class="journey-step
							<?=in_array($status,['pending','confirmed','assigned','awaiting_payment','completed'],true)?'done':''?>
							">
							<span>1</span>
							<strong>
								<?=e(site_t('order_received'))?>
							</strong>
						</div>
						<div class="journey-step
						<?=in_array($status,['assigned','awaiting_payment','completed'],true)?'done':''?>
						">
						<span>2</span>
						<strong>
							<?=e(site_t('table_assigned'))?>
						</strong>
					</div>
					<div class="journey-step
					<?=$status==='awaiting_payment'||$status==='completed'?'done':''?>
					">
					<span>3</span>
					<strong>
						<?=e(site_t('payment'))?>
					</strong>
				</div>
				<div class="journey-step
				<?=$status==='completed'?'done':''?>
				">
				<span>4</span>
				<strong>
					<?=e(site_t('done'))?>
				</strong>
			</div>
		</div>
		<div class="order-live-card">
			<div>
				<span>
					<?=e(site_t('status'))?>
				</span>
				<strong>
					<?=e(site_t('public_status_'.$status))?>
				</strong>
			</div>
			<div>
				<span>
					<?=e(site_t('table'))?>
				</span>
				<strong>
					<?=e($order['table_name']?:site_t('waiting_table'))?>
				</strong>
			</div>
			<div>
				<span>
					<?=e(site_t('waiter'))?>
				</span>
				<strong>
					<?=e($order['waiter_name']?:site_t('not_assigned_yet'))?>
				</strong>
			</div>
			<div>
				<span>
					<?=e(site_t('total'))?>
				</span>
				<strong>
					<?=e(money($order['total']))?>
				</strong>
			</div>
		</div>
		<?php if($status==='pending'||$status==='confirmed'):?>
		<div class="site-alert success">
			<?=e(site_t('waiter_will_allocate'))?>
		</div>
		<?php elseif($status==='assigned'):?>
		<div class="site-alert success">
			<?=e(site_t('keep_ordering_until_bill'))?>
		</div>
		<?php elseif($status==='awaiting_payment'):?>
		<div class="site-alert success">
			<?=e(site_t('cashier_processing'))?>
		</div>
		<?php elseif($status==='completed'):?>
		<div class="site-alert success">
			<?=e(site_t('payment_complete_thanks'))?>
		</div>
		<?php endif;?>
		<h2>
			<?=e(site_t('order_items'))?>
			</h2>
			<div class="public-order-items">
				<?php foreach($items as $i):?>
				<div class="public-order-item">
					<div>
						<strong>
							<?=e(format_qty($i['qty']))?>
							Ã—
							<?=e($i['product_name'])?>
						</strong>
						<?php if(!empty($i['preparation_status'])):?>
						<span>
							<?=e(site_t('item_status_'.$i['preparation_status']))?>
						</span>
						<?php endif;?>
					</div>
					<strong>
						<?=e(money($i['line_total']))?>
					</strong>
				</div>
				<?php endforeach;?>
			</div>
			<?php if($canAdd):?>
			<div class="actions">
				<a class="btn btn-primary" href="
				<?=e(site_url('/menu'))?>
				">
				<?=ui_icon('plus')?>
				<?=e(site_t('add_more_items'))?>
			</a>
		</div>
		<?php endif;?>
	</section>
	<aside class="order-status-side">
		<h3>
			<?=e(site_t('what_happens_next'))?>
			</h3>
			<ol>
				<li>
					<?=e(site_t('next_waiter_review'))?>
				</li>
				<li>
					<?=e(site_t('next_table_allocate'))?>
				</li>
				<li>
					<?=e(site_t('next_prepare'))?>
				</li>
				<li>
					<?=e(site_t('next_pay'))?>
				</li>
			</ol>
			<p class="muted">
				<?=e(site_t('auto_refresh_note'))?>
			</p>
		</aside>
	</div>
	<script>setTimeout(()=>location.reload(),15000);</script>
	<?php endif;?>
</div>
</section>
</main>
