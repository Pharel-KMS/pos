<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
use SmartPOS\Core\Auth;
use SmartPOS\Core\CSRF;
use SmartPOS\Core\Database;
if(!app_config()['installed']){header('Location: '.base_url('install.php'));exit;}
if(!Auth::check()){header('Location: '.url('/login'));exit;}
if((Auth::user()['role']??'')!=='admin'){http_response_code(403);exit('Administrator access required.');}
$error=null;$done=false;$messages=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
  try{
    CSRF::check();$db=Database::instance();
    $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('app_version','1.8.3') ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
    $done=true;$messages=[
      'Mobile website icons were normalized to a compact 18–20 px visual size.',
      'The hamburger menu now uses fixed 20 px icons with comfortable 44 px touch rows.',
      'Bottom navigation, social, contact, wizard and product-action icons were balanced for phone screens.',
      'The PWA shell cache was refreshed so phones do not keep the previous oversized-icon CSS.',
      'No database schema change was required.'
    ];
  }catch(Throwable $e){$error=$e->getMessage();}
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Smart POS v1.8.3 Upgrade</title><link rel="stylesheet" href="<?=e(asset('css/app.css'))?>"><link rel="icon" href="<?=e(asset('icons/favicon-32.png'))?>"></head><body><main style="max-width:900px;margin:auto;padding:40px 16px"><div class="card"><div class="eyebrow"><?=e(setting('business_name','Smart POS'))?> · Smart POS</div><h1>Upgrade to v1.8.3</h1><p>This is a mobile UI polish update. It standardizes public-site icon sizes while preserving easy-to-tap touch targets.</p><?php if($error):?><div class="callout danger"><strong>Upgrade stopped:</strong> <?=e($error)?></div><?php elseif($done):?><div class="callout success"><strong>Upgrade completed.</strong><ul><?php foreach($messages as $m):?><li><?=e($m)?></li><?php endforeach;?></ul></div><div class="actions"><a class="btn btn-primary" target="_blank" href="<?=e(site_url('/'))?>">OPEN WEBSITE</a><a class="btn btn-secondary" href="<?=e(url('/dashboard'))?>">DASHBOARD</a></div><?php else:?><div class="callout warning"><strong>Before continuing:</strong> keep your current <code>config/config.php</code>. This update does not change product or order data.</div><form method="post"><?=csrf_field()?><button class="btn btn-primary btn-block">RUN V1.8.3 UPGRADE</button></form><?php endif;?></div></main></body></html>