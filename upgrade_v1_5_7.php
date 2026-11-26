<?php
require __DIR__.'/app/bootstrap.php';
use SmartPOS\Core\Database;
use SmartPOS\Core\Auth;
if(!app_config()['installed']){ header('Location: install.php'); exit; }
Auth::requireRole('admin');
$messages=[]; $error=null;
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        \SmartPOS\Core\CSRF::validate($_POST['_token']??null);
        $db=Database::instance();
        $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('app_version','1.5.7') ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
        $db->query("INSERT IGNORE INTO settings(setting_key,setting_value) VALUES('business_logo','')");
        $dir=BASE_PATH.'/storage/uploads/branding'; if(!is_dir($dir) && !mkdir($dir,0775,true) && !is_dir($dir)) throw new RuntimeException('Could not create the branding upload folder.');
        $messages[]='Smart POS application version updated to v1.5.7.';
        $messages[]='Company logo support is ready under Settings → Company Identity.';
        $messages[]='No database schema change was required.';
    }catch(Throwable $e){$error=$e->getMessage();}
}
?><!doctype html><html lang="<?=e(language())?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="icon" type="image/png" sizes="32x32" href="<?=e(base_url('assets/icons/favicon-32.png'))?>"><title>Smart POS v1.5.7 Upgrade</title><link rel="stylesheet" href="<?=e(base_url('assets/css/app.css'))?>"></head><body><main class="container" style="max-width:900px;padding:40px 16px"><div class="card"><div class="eyebrow"><?=e(setting('business_name','Smart POS'))?> · Smart POS</div><h1>Upgrade application to v1.5.7</h1><p>Activate company-logo support and the compact guided mobile POS. No sales, stock, customer or accounting records are changed.</p><?php if($error):?><div class="callout danger"><strong>Upgrade stopped:</strong> <?=e($error)?></div><?php endif;?><?php if($messages):?><div class="callout success"><strong>Upgrade completed.</strong><ul><?php foreach($messages as $m):?><li><?=e($m)?></li><?php endforeach;?></ul></div><a class="btn btn-primary" href="<?=e(url('/settings'))?>">OPEN SETTINGS</a><?php else:?><div class="callout warning"><strong>Before continuing:</strong> make a backup, preserve <code>config/config.php</code>, and replace the application files with v1.5.7.</div><form method="post"><?=csrf_field()?><button class="btn btn-primary btn-block" data-confirm="Upgrade the current Smart POS application to v1.5.7?">RUN V1.5.7 UPGRADE</button></form><?php endif;?></div><div class="standalone-credit"><span>© <?=e(date('Y'))?> Smart POS. <?=language()==='fr'?'Tous droits réservés.':'All rights reserved.'?></span><span><?=language()==='fr'?'Développé par':'Developed by'?> <strong>Abongkeyung Landea Fungeh</strong></span></div></main></body></html>
