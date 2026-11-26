<?php
$gallery=array_values(array_filter((array)($product['gallery_paths']??[]),fn($v)=>$v!==null&&$v!==''));if(!$gallery)$gallery=[null];
$name=site_language()==='fr'&&($product['name_fr']??'')?$product['name_fr']:$product['name'];
$cat=site_language()==='fr'&&($product['category_name_fr']??'')?$product['category_name_fr']:($product['category_name']??'');
$desc=trim((string)($product['website_description']??''));
$specLines=array_values(array_filter(array_map('trim',preg_split('/\R+/',(string)($product['website_specs']??''))?:[])));
$available=(float)($product['available_qty']??0);$untracked=!empty($product['untracked']);$maxQty=$untracked?99:max(1,(int)floor($available));
$currency=(string)setting('currency','XAF');$eurRate=max(.0001,(float)setting('website_eur_xaf_rate','655.957'));$usdRate=max(.0001,(float)setting('website_usd_xaf_rate','550'));
$showMajor=$currency==='XAF';$eur=$showMajor?((float)$product['sale_price']/$eurRate):0;$usd=$showMajor?((float)$product['sale_price']/$usdRate):0;
$summary=$specLines?implode(' · ',array_slice($specLines,0,2)):($desc!==''?mb_strimwidth(preg_replace('/\s+/',' ',$desc),0,145,'…','UTF-8'):'');
?>
<main class="smart-product-page">
  <section class="smart-product-shell section">
    <div class="container">
      <div class="smart-breadcrumb"><a href="<?=e(site_url('/shop'))?>">← <?=site_language()==='fr'?'Boutique':'Shop'?></a><span>•</span><span><?=e($cat?:site_t('product'))?></span></div>
      <div class="smart-product-layout">
        <div class="v180-product-gallery smart-product-gallery" data-detail-gallery>
          <div class="v180-product-stage smart-product-stage">
            <div class="v180-product-track"><?php foreach($gallery as $i=>$path):?><img src="<?=e(product_card_image($path))?>" alt="<?=e($name)?> - view <?=($i+1)?>" <?=$i===0?'fetchpriority="high"':'loading="lazy"'?>><?php endforeach;?></div>
            <?php if(count($gallery)>1):?><button type="button" class="detail-arrow prev" data-detail-prev aria-label="Previous image">‹</button><button type="button" class="detail-arrow next" data-detail-next aria-label="Next image">›</button><span class="smart-shot-count"><?=count($gallery)?> <?=site_language()==='fr'?'photos':'views'?></span><?php endif;?>
          </div>
          <?php if(count($gallery)>1):?><div class="v180-thumb-row smart-thumb-row"><?php foreach($gallery as $i=>$path):?><button type="button" class="<?=$i===0?'active':''?>" data-detail-thumb="<?=$i?>" aria-label="View <?=($i+1)?>"><img src="<?=e(product_card_image($path))?>" alt=""></button><?php endforeach;?></div><?php endif;?>
        </div>

        <div class="smart-product-copy">
          <div class="smart-product-kicker"><span><?=e($cat?:site_t('product'))?></span><span class="detail-stock <?=$available<=0?'out':''?>"><?=$available<=0?e(site_t('out_of_stock')):e(site_t('in_stock'))?></span></div>
          <h1><?=e($name)?></h1>
          <?php if($summary!==''):?><p class="smart-product-summary"><?=e($summary)?></p><?php endif;?>
          <div class="smart-price-line"><strong><?=e(money($product['sale_price']))?></strong><?php if(!$untracked&&$available>0):?><span><?=e(format_qty($available).' '.($product['unit']??'unit'))?> <?=site_language()==='fr'?'disponible(s)':'available'?></span><?php endif;?></div>

          <?php if($showMajor):?><div class="major-currency-box"><div class="major-currency-head"><strong><?=site_language()==='fr'?'PRIX EN DEVISES PRINCIPALES':'PRICE IN MAJOR CURRENCIES'?></strong><small><?=site_language()==='fr'?'Taux configurés par la boutique':'Store-set reference rates'?></small></div><div class="major-currency-grid"><div><small>CM · FCFA</small><b><?=number_format((float)$product['sale_price'],0,'.',' ')?> F CFA</b></div><div><small>EU · EUR</small><b><?=number_format($eur,2,',',' ')?> €</b></div><div><small>US · USD</small><b>$<?=number_format($usd,2,'.',',')?></b></div></div></div><?php endif;?>

          <div class="smart-fact-chips">
            <?php if(!empty($product['brand'])):?><span><small><?=site_language()==='fr'?'Marque':'Brand'?></small><b><?=e($product['brand'])?></b></span><?php endif;?>
            <span><small><?=site_language()==='fr'?'Unité':'Unit'?></small><b><?=e($product['unit']??'unit')?></b></span>
            <?php if(!empty($product['sku'])):?><span><small>SKU</small><b><?=e($product['sku'])?></b></span><?php endif;?>
            <?php if((int)($product['warranty_days']??0)>0):?><span><small><?=site_language()==='fr'?'Garantie':'Warranty'?></small><b><?=e($product['warranty_days'])?> <?=site_language()==='fr'?'jours':'days'?></b></span><?php endif;?>
          </div>

          <div class="smart-order-box">
            <div class="smart-order-help"><b><?=site_language()==='fr'?'Commander sans perdre de temps':'Order without wasting time'?></b><span><?=site_language()==='fr'?'Choisissez la quantité puis commandez en 3 petites étapes.':'Choose quantity, then order in 3 short steps.'?></span></div>
            <?php if($available>0):?>
            <div class="smart-order-row">
              <label class="smart-qty"><span><?=e(site_t('qty'))?></span><div class="qty-stepper"><button type="button" data-qty-minus aria-label="Decrease">−</button><input id="productQty" type="number" min="1" max="<?=e($maxQty)?>" value="1" inputmode="numeric"><button type="button" data-qty-plus aria-label="Increase">+</button></div></label>
              <form class="smart-list-form" method="post" action="<?=e(site_url('/cart/add'))?>" data-shopping-list-add><?=csrf_field()?><input type="hidden" name="product_id" value="<?=e($product['id'])?>"><input type="hidden" name="qty" value="1" data-sync-qty><button class="btn btn-secondary smart-list-btn" type="submit"><?=ui_icon('clipboard')?> <?=e(site_t('add_list'))?></button></form>
              <button class="btn btn-primary smart-order-now" type="button" data-quick-order-open><?=ui_icon('send')?> <?=e(site_t('order_now'))?></button>
            </div>
            <div class="smart-three-taps"><span><b>1</b><?=site_language()==='fr'?'Quantité':'Quantity'?></span><i>→</i><span><b>2</b><?=site_language()==='fr'?'Contact':'Contact'?></span><i>→</i><span><b>3</b><?=site_language()==='fr'?'Confirmer':'Confirm'?></span></div>
            <?php else:?><button class="btn btn-neutral btn-block" disabled><?=e(site_t('out_of_stock'))?></button><?php endif;?>
          </div>
        </div>
      </div>

      <section class="smart-product-information" aria-label="Product information">
        <div class="smart-info-card"><div class="smart-info-icon"><?=ui_icon('file-text')?></div><div><h2><?=site_language()==='fr'?'Description':'Description'?></h2><p><?=$desc!==''?nl2br(e($desc)):(site_language()==='fr'?'Aucune description supplémentaire.':'No additional description has been entered yet.')?></p></div></div>
        <div class="smart-info-card"><div class="smart-info-icon"><?=ui_icon('sliders')?></div><div><h2><?=site_language()==='fr'?'Caractéristiques':'Specifications'?></h2><?php if($specLines):?><ul><?php foreach($specLines as $line):?><li><?=e($line)?></li><?php endforeach;?></ul><?php else:?><p><?=site_language()==='fr'?'Les caractéristiques apparaîtront ici lorsqu’elles seront ajoutées par la boutique.':'Specifications will appear here when the store adds them.'?></p><?php endif;?></div></div>
        <div class="smart-info-card"><div class="smart-info-icon"><?=ui_icon('package')?></div><div><h2><?=site_language()==='fr'?'Informations supplémentaires':'Additional information'?></h2><dl class="smart-extra-info"><div><dt><?=site_language()==='fr'?'Catégorie':'Category'?></dt><dd><?=e($cat?:'—')?></dd></div><div><dt><?=site_language()==='fr'?'Disponibilité':'Availability'?></dt><dd><?=$available<=0?e(site_t('out_of_stock')):($untracked?e(site_t('in_stock')):e(format_qty($available).' '.($product['unit']??'unit')))?></dd></div><?php if(!empty($product['brand'])):?><div><dt><?=site_language()==='fr'?'Marque':'Brand'?></dt><dd><?=e($product['brand'])?></dd></div><?php endif;?><?php if(!empty($product['sku'])):?><div><dt>SKU</dt><dd><?=e($product['sku'])?></dd></div><?php endif;?></dl></div></div>
      </section>
    </div>
  </section>

  <?php if($available>0):?><div class="smart-mobile-product-bar"><div><small><?=e($name)?></small><strong><?=e(money($product['sale_price']))?></strong></div><button type="button" class="btn btn-secondary" data-mobile-list-add><?=ui_icon('clipboard')?></button><button type="button" class="btn btn-primary" data-quick-order-open><?=e(site_t('order_now'))?></button></div><?php endif;?>

  <?php if($available>0):?>
  <div class="smart-modal" data-quick-order-modal aria-hidden="true">
    <div class="smart-modal-backdrop" data-modal-close></div>
    <div class="smart-modal-card" role="dialog" aria-modal="true" aria-labelledby="quickOrderTitle">
      <button type="button" class="smart-modal-close" data-modal-close aria-label="Close">×</button>
      <div class="wizard-progress"><span class="active" data-wizard-dot="1">1</span><i></i><span data-wizard-dot="2">2</span><i></i><span data-wizard-dot="3">3</span></div>
      <form method="post" action="<?=e(site_url('/quick-order'))?>" data-quick-order-form data-unit-price="<?=e((string)$product['sale_price'])?>" data-currency="<?=e($currency)?>" data-product-name="<?=e($name)?>">
        <?=csrf_field()?>
        <input type="hidden" name="product_id" value="<?=e($product['id'])?>"><input type="hidden" name="qty" value="1" data-order-qty>
        <section class="wizard-step active" data-wizard-step="1"><p class="eyebrow"><?=site_language()==='fr'?'ÉTAPE 1 SUR 3':'STEP 1 OF 3'?></p><h2 id="quickOrderTitle"><?=site_language()==='fr'?'Comment voulez-vous le recevoir ?':'How do you want it?'?></h2><p><?=site_language()==='fr'?'Deux choix seulement. Vous pourrez confirmer avant l’envoi.':'Only two choices. You confirm before sending.'?></p><label class="wizard-qty-label"><?=e(site_t('qty'))?><div class="qty-stepper"><button type="button" data-order-minus>−</button><input type="number" min="1" max="<?=e($maxQty)?>" value="1" data-order-qty-input><button type="button" data-order-plus>+</button></div></label><div class="choice-grid"><label class="choice-card active"><input type="radio" name="fulfillment" value="pickup" checked><span><?=ui_icon('storefront')?></span><b><?=e(site_t('pickup'))?></b><small><?=site_language()==='fr'?'Je viens récupérer':'I will collect it'?></small></label><label class="choice-card"><input type="radio" name="fulfillment" value="delivery"><span><?=ui_icon('truck')?></span><b><?=e(site_t('delivery'))?></b><small><?=site_language()==='fr'?'Livrez-moi':'Bring it to me'?></small></label></div><div class="wizard-actions"><button type="button" class="btn btn-primary btn-block" data-wizard-next><?=site_language()==='fr'?'Continuer':'Continue'?> →</button></div></section>

        <section class="wizard-step" data-wizard-step="2"><p class="eyebrow"><?=site_language()==='fr'?'ÉTAPE 2 SUR 3':'STEP 2 OF 3'?></p><h2><?=site_language()==='fr'?'Comment pouvons-nous vous joindre ?':'How can we reach you?'?></h2><p><?=site_language()==='fr'?'Seulement le nécessaire pour confirmer la commande.':'Only what the store needs to confirm the order.'?></p><div class="wizard-fields"><label><span><?=e(site_t('name'))?> *</span><input name="name" required autocomplete="name" placeholder="<?=site_language()==='fr'?'Votre nom':'Your name'?>"></label><label><span><?=e(site_t('phone'))?> / WhatsApp *</span><input name="phone" required inputmode="tel" autocomplete="tel" placeholder="+237 ..."></label><label class="delivery-address-field" data-delivery-address><span><?=site_language()==='fr'?'Zone / adresse de livraison *':'Delivery area / address *'?></span><input name="address" autocomplete="street-address" placeholder="<?=site_language()==='fr'?'Quartier + repère':'Quarter + landmark'?>"></label><details class="wizard-optional"><summary><?=site_language()==='fr'?'Ajouter une note (facultatif)':'Add a note (optional)'?></summary><textarea name="notes" rows="2" placeholder="<?=site_language()==='fr'?'Couleur, heure préférée, autre précision…':'Colour, preferred time, other detail…'?>"></textarea></details></div><div class="wizard-actions split"><button type="button" class="btn btn-secondary" data-wizard-back>← <?=site_language()==='fr'?'Retour':'Back'?></button><button type="button" class="btn btn-primary" data-wizard-next><?=site_language()==='fr'?'Vérifier':'Review'?> →</button></div></section>

        <section class="wizard-step" data-wizard-step="3"><p class="eyebrow"><?=site_language()==='fr'?'ÉTAPE 3 SUR 3':'STEP 3 OF 3'?></p><h2><?=site_language()==='fr'?'Vérifiez puis envoyez':'Check and send'?></h2><div class="quick-order-summary"><img src="<?=e(product_card_image($gallery[0]))?>" alt=""><div><b><?=e($name)?></b><span data-review-fulfillment></span><span><span data-review-qty>1</span> × <?=e(money($product['sale_price']))?></span></div><strong data-review-total><?=e(money($product['sale_price']))?></strong></div><div class="quick-contact-review"><span><?=site_language()==='fr'?'Contact':'Contact'?></span><b data-review-contact>—</b></div><p class="wizard-confirm-note"><?=site_language()==='fr'?'La boutique reçoit immédiatement la demande et vous contacte pour confirmer le paiement et la remise/livraison.':'The store receives the request immediately and contacts you to confirm payment and collection/delivery.'?></p><div class="wizard-actions split"><button type="button" class="btn btn-secondary" data-wizard-back>← <?=site_language()==='fr'?'Retour':'Back'?></button><button type="submit" class="btn btn-primary"><?=ui_icon('send')?> <?=site_language()==='fr'?'ENVOYER LA COMMANDE':'SEND ORDER'?></button></div></section>
      </form>
    </div>
  </div>
  <?php endif;?>
</main>
