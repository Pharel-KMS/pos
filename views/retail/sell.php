<?php
$total=0; $cartQty=0;
foreach($cart as $r){ $total+=(float)$r['price']*(float)$r['qty']; $cartQty+=(float)$r['qty']; }
$lastCartItem=$cart ? end($cart) : null; if($cart) reset($cart);
$selectedCustomerName='Walk-in Customer';
foreach($customers as $c){ if((int)$c['id']===$selectedCustomerId){ $selectedCustomerName=(string)$c['name']; break; } }
?>
<div class="sell-focus" data-pos-workspace>
  <div class="pos-mobile-progress" aria-label="POS workflow">
    <span class="active"><b>1</b> Customer</span><span class="active"><b>2</b> Products</span><span class="<?= $cart ? 'active' : '' ?>"><b>3</b> Basket</span>
  </div>

  <div class="sale-layout">
    <section class="pos-products-pane">
      <div class="card pos-search-card" data-scan-scope>
        <div class="pos-customer-row">
          <form method="post" action="<?=e(url('/sell/customer'))?>" class="pos-customer-form" data-pos-customer-form>
            <?=csrf_field()?>
            <label for="posCustomer"><span class="pos-step-number">1</span><?=ui_icon('user')?> <span>Customer</span></label>
            <select id="posCustomer" name="customer_id" data-pos-customer-select aria-label="Select customer">
              <?php foreach($customers as $c):?><option value="<?=e($c['id'])?>" <?=$selectedCustomerId===(int)$c['id']?'selected':''?>><?=e($c['name'])?><?=!empty($c['phone'])?' · '.e($c['phone']):''?></option><?php endforeach;?>
            </select>
            <a class="btn btn-secondary btn-icon-text pos-new-customer" href="<?=e(url('/customers'))?>" title="Add or manage customers"><?=ui_icon('plus-circle')?> <span>NEW CUSTOMER</span></a>
          </form>
          <div class="pos-view-actions">
            <button class="btn btn-secondary pos-view-button" type="button" data-pos-view-toggle aria-expanded="false" aria-controls="posViewOptions" title="Choose what is shown on this POS screen"><?=ui_icon('sliders')?><span>VIEW</span></button>
            <button class="btn btn-secondary btn-icon-text pos-fullscreen-button" type="button" data-pos-fullscreen aria-pressed="false" title="Show only the POS workspace">
              <span class="pos-expand-icon"><?=ui_icon('maximize')?></span><span class="pos-collapse-icon"><?=ui_icon('minimize')?></span><span data-pos-fullscreen-label>FULL SCREEN</span>
            </button>
          </div>
        </div>

        <div class="pos-view-options" id="posViewOptions" data-pos-view-menu hidden>
          <label><input type="checkbox" data-pos-option="compact" checked> Compact product cards</label>
          <label><input type="checkbox" data-pos-option="images" checked> Product pictures</label>
          <label><input type="checkbox" data-pos-option="stock" checked> Stock quantity</label>
          <label><input type="checkbox" data-pos-option="categories" checked> Categories</label>
        </div>

        <div class="pos-toolbar"><strong><span class="pos-step-number">2</span> Search or scan</strong></div>
        <form method="get" action="<?=e(base_url('index.php'))?>" class="pos-search-form">
          <input type="hidden" name="route" value="/sell"><input type="hidden" name="category_id" value="<?=e($categoryId)?>">
          <div class="pos-search-actions">
            <input id="retailBarcodeSearch" data-barcode-enter name="q" value="<?=e($q??'')?>" placeholder="Product name, barcode or SKU" autofocus>
            <button class="btn btn-secondary scanner-trigger btn-icon-text" type="button" data-open-scanner data-scan-target="#retailBarcodeSearch" data-scan-action="retail-add" title="Scan QR or barcode"><?=ui_icon('scan')?> <span>SCAN</span></button>
            <button class="btn btn-secondary btn-icon-text" type="submit" title="Search products"><?=ui_icon('search')?> <span>SEARCH</span></button>
          </div>
          <small class="muted pos-scan-help">Exact QR/barcode/SKU scans add the item immediately. Scanning the same code again increases quantity.</small>
        </form>

        <div class="pos-category-strip" aria-label="Product categories" data-pos-categories>
          <?php $allUrl='/sell?category_id=0'.(($q??'')!==''?'&q='.rawurlencode($q):''); ?>
          <a class="pos-category <?=$categoryId===0?'active':''?>" href="<?=e(url($allUrl))?>"><?=ui_icon('boxes')?> <span>ALL</span></a>
          <?php foreach($categories as $cat): $catUrl='/sell?category_id='.(int)$cat['id'].(($q??'')!==''?'&q='.rawurlencode($q):''); $catName=(language()==='fr' && !empty($cat['name_fr']))?$cat['name_fr']:$cat['name']; ?>
            <a class="pos-category <?=$categoryId===(int)$cat['id']?'active':''?>" href="<?=e(url($catUrl))?>"><span><?=e(mb_strtoupper($catName))?></span><small><?=e($cat['product_count'])?></small></a>
          <?php endforeach;?>
        </div>
      </div>

      <div class="product-grid pos-product-grid" data-pos-product-grid>
        <?php foreach($products as $p): $avail=$p['available_qty']; $tracked=$avail!==null; $out=$tracked && (float)$avail<=0.0001; $low=$tracked && !$out && (float)$avail<=(float)($p['low_stock_threshold']??0); $displayName=(language()==='fr' && !empty($p['name_fr']))?$p['name_fr']:$p['name']; ?>
          <form method="post" action="<?=e(url('/sell/add'))?>" data-ajax-product-add data-product-id="<?=e($p['id'])?>"><?=csrf_field()?><input type="hidden" name="product_id" value="<?=e($p['id'])?>">
            <button class="product-card btn-block <?=$out?'out-of-stock':''?>" type="submit" <?=$out?'disabled aria-disabled="true"':''?>>
              <img class="product-image" src="<?=e(product_card_image($p['image_path']??null))?>" alt="<?=e($displayName)?>">
              <span class="product-name"><?=e($displayName)?></span>
              <span class="muted product-category-name"><?=e($p['category_name']??'Product')?></span>
              <span class="product-price"><?=e(money($p['sale_price']))?></span>
              <span class="product-stock">
                <?php if($out):?><strong class="stock-out">OUT OF STOCK</strong>
                <?php elseif($tracked):?><strong class="<?=$low?'stock-low':'stock-in'?>"><?=$low?'LOW STOCK':'IN STOCK'?>: <?=e(format_qty($avail))?> <?=e($p['unit']??'unit')?></strong>
                <?php else:?><strong class="stock-in">AVAILABLE</strong><?php endif;?>
              </span>
            </button>
          </form>
        <?php endforeach;?>
      </div>
      <?php if(!$products):?><div class="card empty">No products match this search/category.</div><?php endif;?>
    </section>

    <aside class="card sticky-panel pos-cart-panel" data-pos-cart-panel>
      <div class="pos-cart-heading">
        <div><div class="section-title">Current Sale</div><div class="pos-sale-customer"><?=ui_icon('user')?> <span>Customer:</span> <strong data-pos-current-customer><?=e($selectedCustomerName)?></strong></div></div>
        <button class="btn btn-secondary pos-cart-close" type="button" data-pos-basket-close title="Close basket"><?=ui_icon('chevron-down')?></button>
      </div>
      <div class="empty pos-cart-empty <?= $cart ? 'hide' : '' ?>" data-pos-cart-empty><div class="tick"><?=ui_icon('shopping-cart')?></div><strong>Scan or tap a product</strong><p class="muted">Items appear in your basket immediately.</p></div>
      <div class="list pos-cart-list" data-pos-cart-list><?php foreach($cart as $r):?><div class="cart-row" data-cart-product="<?=e($r['id'])?>"><div><strong><?=e($r['name'])?></strong><div class="muted"><?=e(money($r['price']))?> × <?=e(format_qty($r['qty']))?></div></div><form method="post" action="<?=e(url('/sell/update'))?>" data-ajax-cart-update><?=csrf_field()?><input type="hidden" name="product_id" value="<?=e($r['id'])?>"><div class="qty"><input name="qty" type="number" min="0" step="1" value="<?=e($r['qty'])?>" aria-label="Quantity"><button class="btn btn-sm btn-secondary">Update</button></div></form></div><?php endforeach;?></div>
      <div class="pos-cart-actions <?= $cart ? '' : 'hide' ?>" data-pos-cart-actions>
        <div class="total-box"><span><span data-pos-cart-count><?=e(format_qty($cartQty))?></span> ITEMS</span><strong data-pos-cart-total><?=e(money($total))?></strong></div>
        <a class="btn btn-primary btn-block btn-icon-text" style="margin-top:14px" href="<?=e(url('/sell/payment'))?>" data-pos-pay-link><?=ui_icon('credit-card')?> <span>PAY <span data-pos-pay-total><?=e(money($total))?></span></span></a>
        <div class="grid grid-2 pos-cart-secondary" style="margin-top:10px"><form method="post" action="<?=e(url('/sell/hold'))?>"><?=csrf_field()?><button class="btn btn-secondary btn-block btn-icon-text"><?=ui_icon('pause-circle')?> <span>HOLD SALE</span></button></form><form method="post" action="<?=e(url('/sell/clear'))?>" data-confirm="Cancel this sale?"><?=csrf_field()?><button class="btn btn-danger btn-block btn-icon-text"><?=ui_icon('x-circle')?> <span>CANCEL</span></button></form></div>
      </div>
    </aside>
  </div>

  <div class="pos-mobile-basket-dock" data-pos-mobile-dock>
    <button type="button" class="pos-basket-summary" data-pos-basket-toggle aria-expanded="false">
      <span class="pos-basket-icon"><?=ui_icon('shopping-cart')?></span>
      <span class="pos-basket-copy"><small><span class="pos-step-number">3</span> BASKET <span class="pos-dock-last" data-pos-dock-last><?= $lastCartItem ? "· ".e($lastCartItem['name']) : "" ?></span></small><strong><span data-pos-dock-count><?=e(format_qty($cartQty))?></span> <span>ITEMS</span> · <span data-pos-dock-total><?=e(money($total))?></span></strong></span>
      <span class="pos-basket-open-icon"><?=ui_icon('chevron-up')?></span>
    </button>
    <a class="btn btn-primary pos-dock-pay <?= $cart ? '' : 'disabled' ?>" href="<?=e(url('/sell/payment'))?>" data-pos-dock-pay aria-disabled="<?= $cart ? 'false' : 'true' ?>"><?=ui_icon('credit-card')?><span>PAY</span></a>
  </div>
  <div class="pos-cart-backdrop" data-pos-cart-backdrop></div>
</div>
