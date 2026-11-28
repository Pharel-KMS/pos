<?php
$business=(string)setting('business_name','Smart POS');$logo=website_logo_url();$route='/' . trim((string)($_GET['route']??'/'),'/');if($route==='//')$route='/';$lang=site_language();$cartCount=site_cart_count();$email=(string)setting('website_contact_email','');$phone=(string)setting('website_contact_phone','');$address=(string)setting('website_contact_address','');$hospitality=business_mode()==='hospitality';$bodyPage=$route==='/'?'home':'site';$socials=website_social_links();
$listLabel=$hospitality?site_t('order_basket'):site_t('shopping_list');$listIcon=$hospitality?'shopping-basket':'clipboard';
?>
<!doctype html>
<html lang="<?=e($lang)?>" data-theme="<?=e(color_theme())?>">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="<?=e(theme_meta_color())?>">
  <title><?=e($title??$business)?> — <?=e($business)?></title><link rel="icon" href="<?=e($logo)?>"><link rel="stylesheet" href="<?=e(site_asset('css/style.css'))?>">
</head>
<body data-page="<?=e($bodyPage)?>" data-site-mode="<?=$hospitality?'hospitality':'retail'?>">
<header class="site-header">
  <div class="container navbar">
    <a class="brand" href="<?=e(site_url('/'))?>"><img src="<?=e($logo)?>" alt="<?=e($business)?>"><span class="brand-name"><?=e($business)?></span></a>
    <nav class="desktop-nav" aria-label="Main navigation">
      <a href="<?=e(site_url('/'))?>" class="<?=$route==='/'?'active':''?>"><?=ui_icon('home','nav-icon')?> <span><?=e(site_t('home'))?></span></a>
      <?php if($hospitality):?>
        <a href="<?=e(site_url('/menu'))?>" class="<?=str_starts_with($route,'/menu')||str_starts_with($route,'/site-product')?'active':''?>"><?=ui_icon('book-open','nav-icon')?> <span><?=e(site_t('menu'))?></span></a>
        <a href="<?=e(site_url('/my-order'))?>" class="<?=$route==='/my-order'?'active':''?>"><?=ui_icon('clipboard','nav-icon')?> <span><?=e(site_t('my_order'))?></span></a>
      <?php else:?>
        <a href="<?=e(site_url('/shop'))?>" class="<?=str_starts_with($route,'/shop')||str_starts_with($route,'/site-product')?'active':''?>"><?=ui_icon('shopping-bag','nav-icon')?> <span><?=e(site_t('shop'))?></span></a>
      <?php endif;?>
      <a href="<?=e(site_url('/about'))?>" class="<?=$route==='/about'?'active':''?>"><?=ui_icon('info','nav-icon')?> <span><?=e(site_t('about'))?></span></a>
      <a href="<?=e(site_url('/contact'))?>" class="<?=$route==='/contact'?'active':''?>"><?=ui_icon('phone','nav-icon')?> <span><?=e(site_t('contact'))?></span></a>
      <a href="<?=e(site_url('/cart'))?>" class="<?=$route==='/cart'?'active':''?>"><?=ui_icon($listIcon,'nav-icon')?> <span><?=e($listLabel)?></span><span class="cart-count" data-list-count><?=e($cartCount)?></span></a>
      <a href="<?=e(site_url('/login'))?>" class="site-login-nav <?=$route==='/login'?'active':''?>"><?=ui_icon('log-in','nav-icon')?> <span><?=e(\SmartPOS\Core\Auth::check()?site_t('open_pos'):site_t('staff_login'))?></span></a>
    </nav>
    <div class="lang-switch"><button type="button" data-site-lang="en" data-url="<?=e(site_url('/site-language'))?>" data-csrf="<?=e(csrf_token())?>" class="<?=$lang==='en'?'active':''?>">EN</button><button type="button" data-site-lang="fr" data-url="<?=e(site_url('/site-language'))?>" data-csrf="<?=e(csrf_token())?>" class="<?=$lang==='fr'?'active':''?>">FR</button></div>
    <button class="menu-btn" type="button" data-site-menu aria-label="Menu"><span></span><span></span><span></span></button>
  </div>
  <div class="mobile-nav" data-site-mobile-nav>
    <a href="<?=e(site_url('/'))?>"><?=ui_icon('home')?> <?=e(site_t('home'))?></a>
    <?php if($hospitality):?><a href="<?=e(site_url('/menu'))?>"><?=ui_icon('book-open')?> <?=e(site_t('menu'))?></a><a href="<?=e(site_url('/my-order'))?>"><?=ui_icon('clipboard')?> <?=e(site_t('my_order'))?></a><?php else:?><a href="<?=e(site_url('/shop'))?>"><?=ui_icon('shopping-bag')?> <?=e(site_t('shop'))?></a><?php endif;?>
    <a href="<?=e(site_url('/about'))?>"><?=ui_icon('info')?> <?=e(site_t('about'))?></a><a href="<?=e(site_url('/contact'))?>"><?=ui_icon('phone')?> <?=e(site_t('contact'))?></a>
    <a href="<?=e(site_url('/cart'))?>"><?=ui_icon($listIcon)?> <?=e($listLabel)?> <strong data-list-count><?=e($cartCount)?></strong></a>
    <a class="site-login-nav" href="<?=e(site_url('/login'))?>"><?=ui_icon('log-in')?> <?=e(\SmartPOS\Core\Auth::check()?site_t('open_pos'):site_t('staff_login'))?></a>
  </div>
</header>
<?php if($m=site_flash('error')):?><div class="container"><div class="site-alert error"><?=e($m)?></div></div><?php endif;?><?php if($m=site_flash('success')):?><div class="container"><div class="site-alert success"><?=e($m)?></div></div><?php endif;?>
<?=$content?>
<footer class="footer">
  <div class="container footer-main">
    <div class="footer-col"><a class="brand" href="<?=e(site_url('/'))?>"><img src="<?=e($logo)?>" alt=""><span class="brand-name"><?=e($business)?></span></a><p><?=e($hospitality?site_t('hospitality_footer'):site_t('premium_wigs'))?></p><?php if($socials):?><div class="footer-socials brand-social-row"><?php foreach($socials as $network=>$social):?><a class="social-brand social-<?=e($network)?>" href="<?=e($social['url'])?>" target="_blank" rel="noopener noreferrer" aria-label="<?=e($social['label'])?>" title="<?=e($social['label'])?>"><?=social_brand_icon($network)?></a><?php endforeach;?></div><?php endif;?></div>
    <div class="footer-col"><h4><?=e(site_t('quick_links'))?></h4><a href="<?=e(site_url('/'))?>"><?=e(site_t('home'))?></a><?php if($hospitality):?><a href="<?=e(site_url('/menu'))?>"><?=e(site_t('menu'))?></a><a href="<?=e(site_url('/my-order'))?>"><?=e(site_t('my_order'))?></a><?php else:?><a href="<?=e(site_url('/shop'))?>"><?=e(site_t('shop'))?></a><a href="<?=e(site_url('/cart'))?>"><?=e(site_t('shopping_list'))?></a><?php endif;?><a href="<?=e(site_url('/about'))?>"><?=e(site_t('about'))?></a><a href="<?=e(site_url('/contact'))?>"><?=e(site_t('contact'))?></a><a class="staff-login-link" href="<?=e(site_url('/login'))?>"><?=ui_icon('log-in')?> <?=e(\SmartPOS\Core\Auth::check()?site_t('open_pos'):site_t('staff_login'))?></a></div>
    <div class="footer-col"><h4>CONTACT</h4><?php if($email):?><span><?=e($email)?></span><?php endif;?><?php if($phone):?><span><?=e($phone)?></span><?php endif;?><?php if($address):?><span><?=e($address)?></span><?php endif;?></div>
    <div class="footer-col"><h4><?=site_language()==='fr'?'SERVICE CLIENT':'CUSTOMER SERVICE'?></h4><span><?=e($hospitality?site_t('table_service'):site_t('personal_care'))?></span><span><?=e($hospitality?site_t('order_from_phone'):site_t('personal_care_sub'))?></span></div>
  </div>
  <div class="container footer-bottom"><span>© <?=e(date('Y'))?> <?=e($business)?>. <?=e(site_t('copyright'))?></span><span><?=e(site_t('developed_by'))?> <strong>Abongkeyung Landea Fungeh</strong></span></div>
</footer>

<nav class="site-mobile-dock" aria-label="Quick navigation">
  <a href="<?=e(site_url('/'))?>" class="<?=$route==='/'?'active':''?>"><?=ui_icon('home')?><span><?=e(site_t('home'))?></span></a>
  <a href="<?=e(site_url($hospitality?'/menu':'/shop'))?>" class="<?=str_starts_with($route,$hospitality?'/menu':'/shop')||str_starts_with($route,'/site-product')?'active':''?>"><?=ui_icon($hospitality?'book-open':'shopping-bag')?><span><?=e($hospitality?site_t('menu'):site_t('shop'))?></span></a>
  <a href="<?=e(site_url('/cart'))?>" class="dock-list <?=$route==='/cart'?'active':''?>"><?=ui_icon($listIcon)?><span><?=e($hospitality?site_t('order_basket'):site_t('shopping_list'))?></span><b data-list-count><?=e($cartCount)?></b></a>
  <a href="<?=e(site_url('/contact'))?>" class="<?=$route==='/contact'?'active':''?>"><?=ui_icon('phone')?><span><?=e(site_t('contact'))?></span></a>
</nav>
<div class="toast" data-site-toast role="status" aria-live="polite"></div>
<script src="<?=e(site_asset('js/script.js'))?>"></script>
</body></html>
