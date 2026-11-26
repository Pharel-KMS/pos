<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
if(!app_config()['installed']){header('Location: '.base_url('install.php'));exit;}
use SmartPOS\Core\Auth;
use SmartPOS\Core\CSRF;
if(!Auth::check()){header('Location: '.url('/login'));exit;}
if((Auth::user()['role']??'')!=='admin'){http_response_code(403);exit('Administrator access required.');}
$error=null;$done=false;
if($_SERVER['REQUEST_METHOD']==='POST'){
  try{CSRF::check();$db=\SmartPOS\Core\Database::instance();$db->query("INSERT INTO settings(setting_key,setting_value) VALUES('app_version','1.6.1') ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");$done=true;}catch(Throwable $e){$error=$e->getMessage();}
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Smart POS v1.6.1 Upgrade</title><link rel="stylesheet" href="<?=e(asset('css/app.css'))?>"><link rel="icon" href="<?=e(asset('icons/favicon-32.png'))?>"></head><body><main style="max-width:850px;margin:auto;padding:40px 16px"><div class="card"><div class="eyebrow"><?=e(setting('business_name','Smart POS'))?> · Smart POS</div><h1>Upgrade to v1.6.1</h1><p>This maintenance update fixes website background-video delivery, simplifies the public Login wording, removes internal POS/inventory messaging from the public website, and applies the website color theme to Smart POS.</p><?php if($error):?><div class="callout danger"><strong>Upgrade stopped:</strong> <?=e($error)?></div><?php elseif($done):?><div class="callout"><strong>Upgrade completed.</strong> No database schema changes were required.</div><div class="actions"><a class="btn btn-primary" href="<?=e(url('/site/setup'))?>">WEBSITE SETUP</a><a class="btn btn-secondary" target="_blank" href="<?=e(site_url('/'))?>">OPEN WEBSITE</a></div><?php else:?><form method="post"><?=csrf_field()?><button class="btn btn-primary btn-block">RUN V1.6.1 UPGRADE</button></form><?php endif;?></div></main></body></html>