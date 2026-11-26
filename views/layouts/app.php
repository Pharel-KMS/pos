<?php
use SmartPOS\Core\Auth;
$user=current_user(); $role=$user['role']??''; $mode=business_mode();
$nav=[];
if(in_array($role,['bartender','chef','hookah'],true)){
  $station=$role==='bartender'?'bar':($role==='chef'?'kitchen':'hookah');
  $stationIcon=$role==='chef'?'utensils':($role==='bartender'?'glass':'circle');
  $nav=[['/station/'.$station,t($station),$stationIcon],['/station/'.$station.'?status=preparing',t('preparing'),'clock'],['/station/'.$station.'?status=ready',t('ready'),'check-circle'],['/more',t('more'),'menu']];
}elseif($role==='waiter'){
  $nav=[['/tables',t('my_tables'),'table'],['/tables',t('new_order'),'plus-circle'],['/orders',t('my_orders'),'list'],['/more',t('more'),'menu']];
}elseif($role==='cashier' && $mode==='retail'){
  $nav=[['/sell',t('sell'),'plus-circle'],['/held-sales','Held','receipt'],['/customers',t('customers'),'users'],['/more',t('more'),'menu']];
}elseif($role==='cashier' && $mode==='hybrid'){
  $nav=[['/sell',t('sell'),'plus-circle'],['/cashier',t('payments'),'credit-card'],['/orders',t('orders'),'list'],['/more',t('more'),'menu']];
}elseif($role==='cashier' && $mode==='hospitality'){
  $nav=[['/cashier',t('payments'),'credit-card'],['/orders',t('open_bills'),'receipt'],['/cashier/shift',t('shift'),'clock'],['/more',t('more'),'menu']];
}elseif($role==='storekeeper'){
  $nav=[['/storekeeper','Home','home'],['/purchases/new',t('receive'),'download'],['/stock/count',t('count'),'check-circle'],['/stock/transfer','Move','repeat'],['/more',t('more'),'menu']];
}elseif($role==='customer_care'){
  $nav=[['/customer-care',t('care'),'heart'],['/customers',t('customers'),'users'],['/debts',t('debts'),'alert-triangle'],['/more',t('more'),'menu']];
}elseif($role==='accountant'){
  $nav=[['/reports/accounting','Accounting','bar-chart'],['/shifts','Shifts','clock'],['/reports/stock','Stock','package'],['/more',t('more'),'menu']];
}elseif($mode==='hybrid'){
  $nav=[['/dashboard',t('home'),'home'],['/sell',t('sell'),'plus-circle'],['/tables',t('tables'),'table'],['/orders',t('orders'),'list'],['/more',t('more'),'menu']];
}elseif($mode==='hospitality'){
  $nav=[['/dashboard',t('home'),'home'],['/tables',t('tables'),'table'],['/orders',t('orders'),'list'],['/customers',t('customers'),'users'],['/more',t('more'),'menu']];
}else{
  $nav=[['/dashboard',t('home'),'home'],['/sell',t('sell'),'plus-circle'],['/stock',t('stock'),'package'],['/customers',t('customers'),'users'],['/more',t('more'),'menu']];
}
$searchPlaceholder=in_array($mode,['hospitality','hybrid'],true)?t('search_hospitality'):t('search_retail');
$desktopNav=$nav;
if(in_array($role,['admin','manager'],true)){
  $moreIndex=null; foreach($desktopNav as $i=>$item){ if(strtok($item[0],'?')==='/more'){ $moreIndex=$i; break; } }
  $extra=[]; if($mode==='hybrid') $extra[]=['/stock',t('stock'),'package']; $extra[]=['/reports',t('reports'),'bar-chart'];
  if($moreIndex===null) foreach($extra as $it)$desktopNav[]=$it; else array_splice($desktopNav,$moreIndex,0,$extra);
}
$businessName=(string)setting('business_name','My Business'); $businessLogo=business_logo_url(); $moreSections=role_more_sections();
$birthdayHeaderReminders=[];
if(feature('customer_care',true) && in_array($role,['admin','manager','customer_care'],true)) $birthdayHeaderReminders=upcoming_customer_birthdays(null,99);
$birthdayReminderCount=count($birthdayHeaderReminders);
$moreIcons=[
  '/dashboard'=>'home','/sell'=>'plus-circle','/held-sales'=>'receipt','/returns'=>'rotate-ccw','/refunds'=>'rotate-ccw','/cashier'=>'credit-card','/cashier/shift'=>'clock',
  '/tables'=>'table','/tables/manage'=>'table','/orders'=>'list','/station/bar'=>'glass','/station/kitchen'=>'utensils','/station/hookah'=>'circle','/reservations'=>'calendar',
  '/products'=>'package','/categories'=>'tag','/purchases'=>'download','/purchases/new'=>'download','/suppliers'=>'users','/stock'=>'package','/stock/locations'=>'map-pin','/stock/count'=>'check-circle','/stock/transfer'=>'repeat','/stock/loss'=>'alert-triangle','/expenses'=>'wallet','/accounts'=>'bar-chart',
  '/customers'=>'users','/layaways'=>'package','/customer-care'=>'heart','/campaigns'=>'mail','/whatsapp-broadcasts'=>'message-circle','/debts'=>'alert-triangle','/vouchers'=>'receipt','/staff'=>'users',
  '/shifts'=>'clock','/stock-reconciliations'=>'check-circle','/reports/accounting'=>'bar-chart','/reports/stock'=>'package','/reports'=>'file-text','/advanced'=>'settings','/settings'=>'settings',
  '/storekeeper'=>'home','/storekeeper/shift'=>'clock','/storekeeper/history'=>'file-text','/website-orders'=>'shopping-bag','/website-messages'=>'mail','/site/setup'=>'storefront','/'=>'globe','/messages'=>'mail','/profile'=>'user','/logout'=>'log-out'
];
$moreIcon=function(string $href) use ($moreIcons): string { $path=strtok($href,'?'); return $moreIcons[$path]??'circle'; };
$route='/' . trim((string)($_GET['route'] ?? '/'), '/');
?>
<!doctype html><html lang="<?=e(language())?>" data-theme="<?=e(color_theme())?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="<?=e(theme_meta_color())?>"><meta name="csrf-token" content="<?=e(csrf_token())?>"><meta name="smartpos-base" content="<?=e(base_url())?>"><meta name="smartpos-beep" content="<?=e(asset('audio/Beep.wav'))?>"><title><?=e($title??'Smart POS')?> · <?=e($businessName)?></title><link rel="icon" type="image/png" sizes="32x32" href="<?=e(asset('icons/favicon-32.png'))?>"><link rel="icon" type="image/png" sizes="48x48" href="<?=e(asset('icons/favicon-48.png'))?>"><link rel="shortcut icon" href="<?=e(asset('icons/favicon.ico'))?>"><link rel="manifest" href="<?=e(manifest_url())?>"><link rel="apple-touch-icon" sizes="180x180" href="<?=e(asset('icons/apple-touch-icon.png'))?>"><link rel="stylesheet" href="<?=e(asset('css/app.css'))?>"></head>
<body data-pos-sounds="<?=e(setting('pos_sounds','1'))?>" data-route="<?=e($route)?>"><div class="app">
<header class="topbar"><div class="topbar-inner"><a class="brand" href="<?=e(url('/dashboard'))?>"><?php if($businessLogo):?><img class="brand-logo" width="30" height="30" src="<?=e($businessLogo)?>" alt="<?=e($businessName)?> logo"><?php endif;?><span class="brand-text"><span class="brand-business"><?=e($businessName)?></span><span class="business-name">Smart POS</span></span></a><form class="top-search" action="<?=e(base_url('index.php'))?>" method="get"><input type="hidden" name="route" value="/search"><input name="q" placeholder="<?=e($searchPlaceholder)?>"><button aria-label="Search"><?=ui_icon('search')?></button></form><?php if($birthdayReminderCount>0):?><a class="birthday-reminder-chip" data-birthday-reminder data-birthday-count="<?=e($birthdayReminderCount)?>" href="<?=e(url('/customer-care'))?>" title="<?=e($birthdayReminderCount)?> customer birthday reminder<?=($birthdayReminderCount===1?'':'s')?>" aria-label="Open <?=e($birthdayReminderCount)?> customer birthday reminder<?=($birthdayReminderCount===1?'':'s')?>"><?=ui_icon('cake')?><span class="birthday-reminder-count"><?=e($birthdayReminderCount)?></span><span class="birthday-reminder-label">Birthdays</span></a><?php endif;?><a class="user-chip user-profile-link" href="<?=e(url('/profile'))?>" title="Open My Profile" aria-label="Open profile for <?=e($user['name']??'user')?>"><div class="avatar"><?=e(mb_strtoupper(mb_substr($user['name']??'U',0,1)))?></div><div class="user-meta"><strong><?=e($user['name']??'')?></strong><small><?=e(ucwords(str_replace('_',' ',$role)))?></small></div><span class="user-profile-chevron" aria-hidden="true"><?=ui_icon('chevron-down')?></span></a></div></header>
<nav class="desktop-nav"><div class="desktop-nav-inner"><?php foreach($desktopNav as [$href,$label,$ico]):?><?php if(strtok($href,'?')==='/more'):?><button type="button" class="nav-link nav-button" data-more-toggle aria-haspopup="menu" aria-expanded="false" aria-controls="smartposMoreMenu"><span class="nav-icon" aria-hidden="true"><?=ui_icon($ico)?></span><span class="nav-label"><?=e($label)?></span><span class="nav-more-chevron" aria-hidden="true"><?=ui_icon('chevron-down')?></span></button><?php else:?><a class="nav-link <?=active_route(strtok($href,'?'))?'active':''?>" href="<?=e(url($href))?>"><span class="nav-icon" aria-hidden="true"><?=ui_icon($ico)?></span><span class="nav-label"><?=e($label)?></span></a><?php endif;?><?php endforeach;?></div></nav>
<?php if($m=flash('success')):?><div class="flash"><div class="flash-success" data-feedback-type="success"><?=e($m)?></div></div><?php endif;?><?php if($m=flash('warning')):?><div class="flash"><div class="flash-warning" data-feedback-type="warning"><?=e($m)?></div></div><?php endif;?><?php if($m=flash('error')):?><div class="flash"><div class="flash-error" data-feedback-type="error"><?=e($m)?></div></div><?php endif;?>
<main class="workspace"><?=$content?></main>
<footer class="app-credit" aria-label="Application copyright">
  <span>© <?=e(date('Y'))?> Smart POS. <?=language()==='fr'?'Tous droits réservés.':'All rights reserved.'?></span>
  <span><?=language()==='fr'?'Développé par':'Developed by'?> <strong>Abongkeyung Landea Fungeh</strong></span>
</footer>
<nav class="bottom-nav"><?php foreach($nav as [$href,$label,$ico]):?><?php if(strtok($href,'?')==='/more'):?><button type="button" class="bottom-link bottom-button" data-more-toggle aria-haspopup="menu" aria-expanded="false" aria-controls="smartposMoreMenu"><span class="ico"><?=ui_icon($ico)?></span><?=e($label)?><span class="more-caret"><?=ui_icon('chevron-up')?></span></button><?php else:?><a class="bottom-link <?=active_route(strtok($href,'?'))?'active':''?>" href="<?=e(url($href))?>"><span class="ico"><?=ui_icon($ico)?></span><?=e($label)?></a><?php endif;?><?php endforeach;?></nav>
<div class="more-popover more-dropdown" id="smartposMoreMenu" role="menu" aria-hidden="true"><?php $sectionNo=0; foreach($moreSections as $section=>$items):?><div class="more-section" role="group" aria-label="<?=e($section)?>"><?php if($sectionNo++>0):?><div class="more-divider" aria-hidden="true"></div><?php endif;?><div class="more-section-title"><?=e($section)?></div><?php foreach($items as [$label,$href]):?><a class="more-menu-item" role="menuitem" href="<?=e(url($href))?>"><span class="more-item-icon" aria-hidden="true"><?=ui_icon($moreIcon($href))?></span><span class="more-item-label"><?=e($label)?></span></a><?php endforeach;?></div><?php endforeach;?></div>
<div class="feedback-toast" id="smartposFeedback" role="status" aria-live="polite"></div><div class="offline-bar">Offline · reconnect to the local POS server to save new work</div></div><script>window.SMARTPOS_LANG=<?=json_encode(language(),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;window.SMARTPOS_I18N=<?=json_encode(smartpos_js_translation_payload(),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;</script><script src="<?=e(asset('vendor/qrcode.js'))?>"></script><script src="<?=e(asset('js/app.js'))?>"></script></body></html>
