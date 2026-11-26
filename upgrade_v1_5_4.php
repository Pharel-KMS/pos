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
        $defaults=['birthday_reminders'=>'1','birthday_reminder_days'=>'7','app_version'=>'1.5.4'];
        foreach($defaults as $k=>$v){
            if($k==='app_version') $db->query("INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)",[$k,$v]);
            else $db->query("INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=setting_value",[$k,$v]);
        }
        $messages[]='Customer birthday reminders are enabled with a default 7-day advance reminder window.';
        $messages[]='Existing customer birthday dates are used automatically; no customer data was changed.';
        $messages[]='Smart POS database upgraded to v1.5.4.';
    }catch(Throwable $e){ $error=$e->getMessage(); }
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="icon" type="image/png" sizes="32x32" href="<?=htmlspecialchars(base_url('assets/icons/favicon-32.png'))?>"><title>Smart POS v1.5.4 Upgrade</title><link rel="stylesheet" href="<?=htmlspecialchars(base_url('assets/css/app.css'))?>"></head><body><main class="container" style="max-width:900px;padding:40px 16px"><div class="card"><div class="eyebrow"><?=htmlspecialchars(setting('business_name','Smart POS'))?> · Smart POS</div><h1>Upgrade database to v1.5.4</h1><p>Add configurable customer birthday reminders without changing existing sales, customers or accounting records.</p><?php if($error):?><div class="callout danger"><strong>Upgrade stopped:</strong> <?=htmlspecialchars($error)?></div><?php endif;?><?php if($messages):?><div class="callout success"><strong>Upgrade completed.</strong><ul><?php foreach($messages as $m):?><li><?=htmlspecialchars($m)?></li><?php endforeach;?></ul></div><a class="btn btn-primary" href="<?=htmlspecialchars(url('/customer-care'))?>">OPEN BIRTHDAY REMINDERS</a><?php else:?><div class="callout warning"><strong>Before continuing:</strong> make a database backup. Run this once after replacing v1.5.3 files with v1.5.4.</div><form method="post"><?=csrf_field()?><button class="btn btn-primary btn-block" data-confirm="Upgrade the current Smart POS database to v1.5.4?">RUN V1.5.4 UPGRADE</button></form><?php endif;?></div></main></body></html>
