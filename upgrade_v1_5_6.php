<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';

use SmartPOS\Core\Auth;
use SmartPOS\Core\CSRF;
use SmartPOS\Core\Database;

if(!app_config()['installed']) { header('Location: '.base_url('install.php')); exit; }
Auth::requireRole('admin');
$db=Database::instance(); $messages=[]; $error=null;
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    try{
        CSRF::check();
        $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('app_version','1.5.6') ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
        $messages[]='Smart POS application version updated to v1.5.6.';
        $messages[]='Copyright and developer credit added to the application interface, login, installer and error screens.';
        $messages[]='No database schema change was required.';
    }catch(Throwable $e){ $error=$e->getMessage(); }
}
?><!doctype html><html lang="<?=e(language())?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="icon" type="image/png" sizes="32x32" href="<?=e(base_url('assets/icons/favicon-32.png'))?>"><title>Smart POS v1.5.6 Upgrade</title><link rel="stylesheet" href="<?=e(base_url('assets/css/app.css'))?>"></head><body><main class="container" style="max-width:900px;padding:40px 16px"><div class="card"><div class="eyebrow"><?=e(setting('business_name','Smart POS'))?> · Smart POS</div><h1>Upgrade application to v1.5.6</h1><p>Add the Smart POS copyright and developer credit. No sales, stock, customer or accounting records are changed.</p><?php if($error):?><div class="callout danger"><strong>Upgrade stopped:</strong> <?=e($error)?></div><?php endif;?><?php if($messages):?><div class="callout success"><strong>Upgrade completed.</strong><ul><?php foreach($messages as $m):?><li><?=e($m)?></li><?php endforeach;?></ul></div><a class="btn btn-primary" href="<?=e(url('/dashboard'))?>">OPEN SMART POS</a><?php else:?><div class="callout warning"><strong>Before continuing:</strong> make a backup, preserve <code>config/config.php</code>, and replace the application files with v1.5.6.</div><form method="post"><?=csrf_field()?><button class="btn btn-primary btn-block" data-confirm="Upgrade the current Smart POS application to v1.5.6?">RUN V1.5.6 UPGRADE</button></form><?php endif;?></div><div class="standalone-credit"><span>© <?=e(date('Y'))?> Smart POS. <?=language()==='fr'?'Tous droits réservés.':'All rights reserved.'?></span><span><?=language()==='fr'?'Développé par':'Developed by'?> <strong>Abongkeyung Landea Fungeh</strong></span></div></main></body></html>
