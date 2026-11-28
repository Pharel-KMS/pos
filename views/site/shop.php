<?php $shopTitle=trim((string)setting('website_shop_title','Our Products'))?:'Our Products';$shopSub=trim((string)setting('website_shop_subtitle','Select your perfect style from the categories or browse our promotional collection.')); ?>
<main>
	<section class="shop-showcase-head">
		<div class="container">
			<h1>
				<?=e($shopTitle)?>
				</h1>
				<?php if($shopSub!==''):?>
				<p>
					<?=e($shopSub)?>
				</p>
				<?php endif;?>
				<form class="shop-filter-bar" method="get" action="
				<?=e(base_url('index.php'))?>
				">
				<input type="hidden" name="route" value="/shop">
				<select name="category" onchange="this.form.submit()">
					<option value="0">
						<?=e(site_t('all'))?>
					</option>
					<?php foreach($categories as $c):?>
					<option value="
					<?=e($c['id'])?>
					"
					<?=$categoryId==(int)$c['id']?'selected':''?>
					>
					<?=e(site_language()==='fr'&&$c['name_fr']?$c['name_fr']:$c['name'])?>
				</option>
				<?php endforeach;?>
			</select>
			<input name="q" value="
			<?=e($q)?>
			" placeholder="
			<?=e(site_t('search_products'))?>
			">
			<button class="btn btn-primary">
				<?=ui_icon('search')?>
				<?=site_language()==='fr'?'Rechercher':'Search'?>
			</button>
			<?php if($q!==''||$categoryId):?>
			<a class="btn btn-secondary" href="
			<?=e(site_url('/shop'))?>
			">
			<?=site_language()==='fr'?'RÃ©initialiser':'Reset filters'?>
		</a>
		<?php endif;?>
	</form>
	<div class="shop-result-count">
		<?=count($products)?>
		<?=site_language()==='fr'?'produits affichÃ©s':'products showing'?>
	</div>
</div>
</section>
<section class="section shop-products-section">
	<div class="container">
		<?php if($products):?>
		<div class="store-product-grid store-product-grid-shop">
			<?php foreach($products as $p)include __DIR__.'/_product_card.php';?>
		</div>
		<?php else:?>
		<div class="site-no-products">
			<?=e(site_t('no_products'))?>
		</div>
		<?php endif;?>
	</div>
</section>
</main>
