<?php
$gallery=array_values(array_filter((array)($p['gallery_paths']??[]),fn($v)=>$v!==null&&$v!==''));if(!$gallery)$gallery=[null];
$name=site_language()==='fr'&&($p['name_fr']??'')?$p['name_fr']:$p['name'];
$cat=site_language()==='fr'&&($p['category_name_fr']??'')?$p['category_name_fr']:($p['category_name']??'');
$desc=trim((string)($p['website_description']??''));$specLines=array_values(array_filter(array_map('trim',preg_split('/\R+/',(string)($p['website_specs']??''))?:[])));
$available=(float)($p['available_qty']??0);$untracked=!empty($p['untracked']);
$sliderBase=max(1500,min(8000,(int)setting('website_product_slider_min_ms','2400')));$sliderJitter=max(0,min(3000,(int)setting('website_product_slider_jitter_ms','800')));
?>
<article class="store-product-card" data-product-card="<?=e((string)$p['id'])?>">
  <div class="store-product-gallery product-media" data-product-slider data-interval-base="<?=e((string)$sliderBase)?>" data-interval-jitter="<?=e((string)$sliderJitter)?>" aria-label="<?=e($name)?> image gallery">
    <a class="store-product-image-link" href="<?=e(site_url('/site-product/'.$p['id']))?>" aria-label="<?=e($name)?>">
      <div class="store-product-track slide-track">
        <?php foreach($gallery as $i=>$path):?><img class="store-product-slide" src="<?=e(product_card_image($path))?>" alt="<?=e($name)?><?=count($gallery)>1?' - view '.($i+1):''?>" <?=$i===0?'loading="eager" fetchpriority="auto"':'loading="lazy"'?>><?php endforeach;?>
      </div>
    </a>
    <?php if(count($gallery)>1):?>
      <div class="store-gallery-dots slider-dots" aria-label="Product image slides"><?php foreach($gallery as $i=>$path):?><button type="button" class="<?=$i===0?'active':''?>" data-product-dot="<?=$i?>" aria-label="Show image <?=($i+1)?> of <?=count($gallery)?>"></button><?php endforeach;?></div>
      <span class="multi-shot-badge"><?=count($gallery)?> shots</span>
    <?php endif;?>
  </div>
  <div class="store-product-info">
    <div class="store-product-topline"><span><?=e($cat?:site_t('product'))?></span><span class="stock-pill <?=$available<=0?'out':''?>"><?=$available<=0?e(site_t('out_of_stock')):e(site_t('in_stock'))?></span></div>
    <h3><a href="<?=e(site_url('/site-product/'.$p['id']))?>"><?=e($name)?></a></h3>
    <?php if($desc!==''):?><p class="store-product-description"><?=e($desc)?></p><?php endif;?>
    <?php if($specLines):?><div class="store-spec-preview"><?php foreach(array_slice($specLines,0,2) as $spec):?><span><?=e($spec)?></span><?php endforeach;?></div><?php endif;?>
    <div class="store-product-facts">
      <?php if(!empty($p['brand'])):?><span><b>Brand:</b> <?=e($p['brand'])?></span><?php endif;?>
      <span><b>Unit:</b> <?=e($p['unit']??'unit')?></span>
      <span><b>Available:</b> <?=$untracked?e(site_t('available')):e(format_qty($available).' '.($p['unit']??'unit'))?></span>
    </div>
    <div class="store-product-price"><?=e(money($p['sale_price']))?></div>
    <div class="store-product-actions"><a class="btn btn-secondary store-detail-btn" href="<?=e(site_url('/site-product/'.$p['id']))?>"><?=e(site_t('view_product'))?></a><?php if($available>0):?><form method="post" action="<?=e(site_url('/cart/add'))?>" data-shopping-list-add><?=csrf_field()?><input type="hidden" name="product_id" value="<?=e($p['id'])?>"><input class="card-qty" type="number" name="qty" min="1" max="<?=e($untracked?99:max(1,(int)floor($available)))?>" value="1" aria-label="Quantity"><button class="btn btn-primary" type="submit"><?=ui_icon('clipboard')?> <?=e(site_t('add_list'))?></button></form><?php endif;?></div>
  </div>
</article>
