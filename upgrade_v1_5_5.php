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
        $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('app_version','1.5.5') ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
        $messages[]='Smart POS application version updated to v1.5.5.';
        $messages[]='No database schema change was required for the complete English / French translation pass.';
        $messages[]='Each staff member can choose English or French from My Profile. The business default remains available in Settings.';
    }catch(Throwable $e){ $error=$e->getMessage(); }
}
ob_start();
?><!doctype html><html lang="<?=e(language())?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="icon" type="image/png" sizes="32x32" href="<?=e(base_url('assets/icons/favicon-32.png'))?>"><title>Smart POS v1.5.5 Upgrade</title><link rel="stylesheet" href="<?=e(base_url('assets/css/app.css'))?>"></head><body><main class="container" style="max-width:900px;padding:40px 16px"><div class="card"><div class="eyebrow"><?=e(setting('business_name','Smart POS'))?> · Smart POS</div><h1>Upgrade application to v1.5.5</h1><p>Activate the complete English / French interface update. No sales, stock, customer or accounting records are changed.</p><?php if($error):?><div class="callout danger"><strong>Upgrade stopped:</strong> <?=e($error)?></div><?php endif;?><?php if($messages):?><div class="callout success"><strong>Upgrade completed.</strong><ul><?php foreach($messages as $m):?><li><?=e($m)?></li><?php endforeach;?></ul></div><a class="btn btn-primary" href="<?=e(url('/settings'))?>">OPEN SETTINGS</a><?php else:?><div class="callout warning"><strong>Before continuing:</strong> make a backup, preserve <code>config/config.php</code>, and replace the application files with v1.5.5.</div><form method="post"><?=csrf_field()?><button class="btn btn-primary btn-block" data-confirm="Upgrade the current Smart POS application to v1.5.5?">RUN V1.5.5 UPGRADE</button></form><?php endif;?></div></main></body></html><?php
$html=(string)ob_get_clean();
echo smartpos_translate_html($html);
