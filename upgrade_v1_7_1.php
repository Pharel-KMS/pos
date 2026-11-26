<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
use SmartPOS\Core\Auth;
use SmartPOS\Core\CSRF;
use SmartPOS\Core\Database;
if(!app_config()['installed']){header('Location: '.base_url('install.php'));exit;}
if(!Auth::check()){header('Location: '.url('/login'));exit;}
if((Auth::user()['role']??'')!=='admin'){http_response_code(403);exit('Administrator access required.');}
$error=null;$done=false;
if($_SERVER['REQUEST_METHOD']==='POST'){
  try{
    CSRF::check();$db=Database::instance();
    $current=(string)setting('color_theme','');
    if(!array_key_exists($current,smartpos_themes())) $current='ritzy_rose';
    $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('color_theme',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)",[$current]);
    $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('app_version','1.7.1') ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
    $done=true;
  }catch(Throwable $e){$error=$e->getMessage();}
}
?><!doctype html><html lang="<?=e(language())?>" data-theme="<?=e(color_theme())?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="<?=e(theme_meta_color())?>"><title>Smart POS v1.7.1 Upgrade</title><link rel="stylesheet" href="<?=e(asset('css/app.css'))?>"><link rel="icon" href="<?=e(asset('icons/favicon-32.png'))?>"></head><body><main style="max-width:900px;margin:auto;padding:40px 16px"><div class="card"><div class="eyebrow"><?=e(setting('business_name','Smart POS'))?> · Smart POS</div><h1>Upgrade to v1.7.1</h1><p>This maintenance release adds Hostinger/shared-hosting database installation support and six modern selectable color themes shared by the POS and public website.</p><?php if($error):?><div class="callout danger"><strong>Upgrade stopped:</strong> <?=e($error)?></div><?php elseif($done):?><div class="callout"><strong>Upgrade completed.</strong> No database schema changes were required.</div><div class="actions"><a class="btn btn-primary" href="<?=e(url('/settings'))?>">CHOOSE COLOR THEME</a><a class="btn btn-secondary" target="_blank" href="<?=e(site_url('/'))?>">OPEN WEBSITE</a></div><?php else:?><div class="callout warning"><strong>Before continuing:</strong> keep your current <code>config/config.php</code> and database backup.</div><form method="post"><?=csrf_field()?><button class="btn btn-primary btn-block">RUN V1.7.1 UPGRADE</button></form><?php endif;?></div></main></body></html>
