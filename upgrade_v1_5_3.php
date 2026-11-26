<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';

use SmartPOS\Core\Auth;
use SmartPOS\Core\CSRF;
use SmartPOS\Core\Database;

if(!app_config()['installed']) { header('Location: '.base_url('install.php')); exit; }
Auth::requireRole('admin');
$db=Database::instance(); $pdo=$db->pdo(); $messages=[]; $error=null;

if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    try{
        CSRF::check();
        $pdo->beginTransaction();

        $walkInId=(int)($db->value("SELECT setting_value FROM settings WHERE setting_key='walk_in_customer_id' LIMIT 1") ?: 0);
        if($walkInId>0){
            $walkInId=(int)($db->value('SELECT id FROM customers WHERE id=? LIMIT 1',[$walkInId]) ?: 0);
        }
        if($walkInId<=0){
            $walkInId=(int)($db->value("SELECT id FROM customers WHERE name='Walk-in Customer' ORDER BY id LIMIT 1") ?: 0);
        }
        if($walkInId<=0){
            $walkInId=$db->insert('customers',['name'=>'Walk-in Customer','notes'=>'System customer used for anonymous / walk-in POS sales.','is_active'=>1]);
            $messages[]='Created the system Walk-in Customer.';
        } else {
            $db->query("UPDATE customers SET is_active=1 WHERE id=?",[$walkInId]);
        }
        $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('walk_in_customer_id',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)",[(string)$walkInId]);
        $default=(int)($db->value("SELECT setting_value FROM settings WHERE setting_key='default_customer_id' LIMIT 1") ?: 0);
        $defaultValid=$default>0 ? (int)($db->value('SELECT id FROM customers WHERE id=? AND is_active=1 LIMIT 1',[$default]) ?: 0) : 0;
        if($defaultValid<=0) $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('default_customer_id',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)",[(string)$walkInId]);

        // Backfill historical retail sales that were previously allowed to have no customer.
        $changed=$db->query('UPDATE sales SET customer_id=? WHERE customer_id IS NULL',[$walkInId])->rowCount();
        if($changed>0) $messages[]='Linked '.$changed.' existing retail sale(s) to Walk-in Customer.';

        $pdo->commit();

        // Tighten the retail sales relationship after data has been backfilled.
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        $fk=(int)($db->value("SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='sales' AND CONSTRAINT_NAME='fk_sale_customer'") ?: 0);
        if($fk>0) $pdo->exec('ALTER TABLE sales DROP FOREIGN KEY fk_sale_customer');
        $pdo->exec('ALTER TABLE sales MODIFY customer_id INT UNSIGNED NOT NULL');
        $pdo->exec('ALTER TABLE sales ADD CONSTRAINT fk_sale_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE RESTRICT');
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');

        $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('app_version','1.5.3') ON DUPLICATE KEY UPDATE setting_value='1.5.3'");
        $messages[]='Every retail sale is now required to reference a named customer or Walk-in Customer.';
        $messages[]='Added customer selection persistence and POS category filtering support.';
        $messages[]='Smart POS database upgraded to v1.5.3.';
    }catch(Throwable $e){
        if($pdo->inTransaction()) $pdo->rollBack();
        try{$pdo->exec('SET FOREIGN_KEY_CHECKS=1');}catch(Throwable){}
        $error=$e->getMessage();
    }
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="icon" type="image/png" sizes="32x32" href="<?=htmlspecialchars(base_url('assets/icons/favicon-32.png'))?>"><title>Smart POS v1.5.3 Upgrade</title><link rel="stylesheet" href="<?=htmlspecialchars(base_url('assets/css/app.css'))?>"></head><body><main class="container" style="max-width:900px;padding:40px 16px"><div class="card"><div class="eyebrow"><?=htmlspecialchars(setting('business_name','Smart POS'))?> · Smart POS</div><h1>Upgrade database to v1.5.3</h1><p>This preserves existing data, creates a real Walk-in Customer, links old unassigned retail sales to it, and makes the retail sale/customer relationship mandatory.</p><?php if($error):?><div class="callout danger"><strong>Upgrade stopped:</strong> <?=htmlspecialchars($error)?></div><?php endif;?><?php if($messages):?><div class="callout success"><strong>Upgrade completed.</strong><ul><?php foreach($messages as $m):?><li><?=htmlspecialchars($m)?></li><?php endforeach;?></ul></div><a class="btn btn-primary" href="<?=htmlspecialchars(url('/sell'))?>">OPEN SELL / POS</a><?php else:?><div class="callout warning"><strong>Before continuing:</strong> make a database backup. Run this once after replacing v1.5.2 files with v1.5.3.</div><form method="post"><?=csrf_field()?><button class="btn btn-primary btn-block" data-confirm="Upgrade the current Smart POS database to v1.5.3?">RUN V1.5.3 UPGRADE</button></form><?php endif;?></div></main></body></html>
