<main>
	<section class="page-hero menu-page-hero">
		<div class="container">
			<p class="eyebrow">
				<?=e(site_t('menu'))?>
			</p>
			<h1 class="page-title">
				<?=e(site_t('choose_food_drinks'))?>
				</h1>
				<p>
					<?=e(site_t('menu_instruction'))?>
				</p>
				<?php if($activeOrder):?>
				<div class="active-order-banner">
					<div>
						<strong>
							<?=e(site_t('active_order'))?>
							<?=e($activeOrder['order_code'])?>
						</strong>
						<span>
							<?=e($activeOrder['table_name']?site_t('table').' '.$activeOrder['table_name']:site_t('waiting_table'))?>
						</span>
					</div>
					<a class="btn btn-secondary" href="
					<?=e(site_url('/my-order'))?>
					">
					<?=e(site_t('view_order'))?>
				</a>
			</div>
			<?php endif;?>
			<form class="shop-tools" method="get" action="
			<?=e(base_url('index.php'))?>
			">
			<input type="hidden" name="route" value="/menu">
			<input class="search-input" name="q" value="
			<?=e($q)?>
			" placeholder="
			<?=e(site_t('search_menu'))?>
			">
			<button class="btn btn-primary">
				<?=ui_icon('search')?>
				<?=e(site_t('search'))?>
			</button>
		</form>
		<div class="menu-category-chips">
			<a class="menu-chip
			<?=$categoryId===0?'active':''?>
			" href="
			<?=e(site_url('/menu'))?>
			">
			<?=e(site_t('all'))?>
		</a>
		<?php foreach($categories as $c):?>
		<a class="menu-chip
		<?=$categoryId===(int)$c['id']?'active':''?>
		" href="
		<?=e(site_url('/menu?category='.$c['id']))?>
		">
		<?=e(site_language()==='fr'&&$c['name_fr']?$c['name_fr']:$c['name'])?>
	</a>
	<?php endforeach;?>
</div>
</div>
</section>
<section class="section">
	<div class="container">
		<?php if($products):?>
		<div class="product-grid hospitality-menu-grid">
			<?php foreach($products as $p):?>
			<article class="product-card menu-card">
				<div class="product-art">
					<img class="site-product-img" src="
					<?=e(product_card_image($p['image_path']??null))?>
					" alt="
					<?=e($p['name'])?>
					"></div>
					<div class="product-info">
						<small>
							<?=e(site_language()==='fr'&&($p['category_name_fr']??'')?$p['category_name_fr']:($p['category_name']??''))?>
						</small>
						<h3>
							<?=e(site_language()==='fr'&&($p['name_fr']??'')?$p['name_fr']:$p['name'])?>
							</h3>
							<strong>
								<?=e(money($p['sale_price']))?>
							</strong>
							<div>
								<span class="stock-pill
								<?=$p['available_qty']<=0?'out':''?>
								">
								<?=$p['available_qty']<=0?e(site_t('out_of_stock')):e(site_t('available'))?>
							</span>
						</div>
						<?php if($p['available_qty']>0):?>
						<form method="post" action="
						<?=e(site_url('/cart/add'))?>
						" class="menu-add-form">
						<?=csrf_field()?>
						<input type="hidden" name="product_id" value="
						<?=e($p['id'])?>
						">
						<label class="menu-qty">
							<button type="button" data-menu-minus>âˆ’</button>
							<input name="qty" type="number" min="1" max="99" value="1">
							<button type="button" data-menu-plus>+</button>
						</label>
						<button class="btn btn-primary btn-block" type="submit">
							<?=ui_icon('plus')?>
							<?=e(site_t('add_to_order'))?>
						</button>
					</form>
					<?php endif;?>
				</div>
			</article>
			<?php endforeach;?>
		</div>
		<?php else:?>
		<div class="site-no-products">
			<?=e(site_t('no_products'))?>
		</div>
		<?php endif;?>
	</div>
</section>
<?php if(site_cart_count()>0):?>
<a class="floating-order-basket" href="
<?=e(site_url('/cart'))?>
">
<?=ui_icon('shopping-basket')?>
<span>
	<?=e(site_t('order_basket'))?>
</span>
<strong>
	<?=e(site_cart_count())?>
</strong>
</a>
<?php endif;?>
</main>
