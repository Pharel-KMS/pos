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
        $hasTown=(int)($db->value("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customers' AND COLUMN_NAME='town'")??0)>0;
        if(!$hasTown) $db->query("ALTER TABLE customers ADD COLUMN town VARCHAR(120) NULL AFTER tax_number");
        $hasQuarter=(int)($db->value("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customers' AND COLUMN_NAME='quarter'")??0)>0;
        if(!$hasQuarter) $db->query("ALTER TABLE customers ADD COLUMN quarter VARCHAR(120) NULL AFTER town");
        $hasTownIdx=(int)($db->value("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customers' AND INDEX_NAME='idx_customer_town'")??0)>0;
        if(!$hasTownIdx) $db->query("ALTER TABLE customers ADD INDEX idx_customer_town(town)");
        $hasQuarterIdx=(int)($db->value("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customers' AND INDEX_NAME='idx_customer_quarter'")??0)>0;
        if(!$hasQuarterIdx) $db->query("ALTER TABLE customers ADD INDEX idx_customer_quarter(quarter)");

        $db->query("CREATE TABLE IF NOT EXISTS whatsapp_broadcasts (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          broadcast_code VARCHAR(60) NOT NULL,
          name VARCHAR(160) NOT NULL,
          message TEXT NOT NULL,
          audience ENUM('all','town','quarter','selected') NOT NULL DEFAULT 'all',
          town VARCHAR(120) NULL,
          quarter VARCHAR(120) NULL,
          status ENUM('draft','active','completed','cancelled') NOT NULL DEFAULT 'draft',
          created_by INT UNSIGNED NOT NULL,
          created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          completed_at DATETIME NULL,
          PRIMARY KEY(id), UNIQUE KEY uq_whatsapp_broadcast_code(broadcast_code), KEY idx_whatsapp_broadcast_status(status),
          CONSTRAINT fk_whatsapp_broadcast_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->query("CREATE TABLE IF NOT EXISTS whatsapp_broadcast_recipients (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
          broadcast_id INT UNSIGNED NOT NULL,
          customer_id INT UNSIGNED NOT NULL,
          phone_normalized VARCHAR(40) NOT NULL,
          status ENUM('pending','opened','sent','skipped') NOT NULL DEFAULT 'pending',
          opened_at DATETIME NULL,
          sent_at DATETIME NULL,
          note VARCHAR(255) NULL,
          PRIMARY KEY(id), UNIQUE KEY uq_whatsapp_recipient(broadcast_id,customer_id), KEY idx_whatsapp_recipient_status(broadcast_id,status),
          CONSTRAINT fk_whatsapp_recipient_broadcast FOREIGN KEY(broadcast_id) REFERENCES whatsapp_broadcasts(id) ON DELETE CASCADE,
          CONSTRAINT fk_whatsapp_recipient_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('customer_tax_field_enabled','0') ON DUPLICATE KEY UPDATE setting_value=setting_value");
        $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('app_version','1.5.9') ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
        $messages[]='Smart POS application version updated to v1.5.9.';
        $messages[]='Customer Town and Quarter fields are ready.';
        $messages[]='WhatsApp Broadcast assistant is ready under Customer Care / More.';
        $messages[]='Automatic product barcode and QR label printing is ready.';
        $messages[]='Customer Tax / VAT field can now be turned on or off in Settings.';
        $messages[]='Existing sales, stock, customers and accounting records were preserved.';
    }catch(Throwable $e){$error=$e->getMessage();}
}
?><!doctype html><html lang="<?=e(language())?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="icon" type="image/png" sizes="32x32" href="<?=e(base_url('assets/icons/favicon-32.png'))?>"><title>Smart POS v1.5.9 Upgrade</title><link rel="stylesheet" href="<?=e(base_url('assets/css/app.css'))?>"></head><body><main class="container" style="max-width:900px;padding:40px 16px"><div class="card"><div class="eyebrow"><?=e(setting('business_name','Smart POS'))?> · Smart POS</div><h1>Upgrade application to v1.5.9</h1><p>Add customer Town/Quarter, optional customer VAT field, API-free WhatsApp broadcast assistant, automatic product barcode/QR labels, easier categories, and simpler product/stock management.</p><?php if($error):?><div class="callout danger"><strong>Upgrade stopped:</strong> <?=e($error)?></div><?php endif;?><?php if($messages):?><div class="callout success"><strong>Upgrade completed.</strong><ul><?php foreach($messages as $m):?><li><?=e($m)?></li><?php endforeach;?></ul></div><div class="actions"><a class="btn btn-primary" href="<?=e(url('/products'))?>">OPEN PRODUCTS</a><a class="btn btn-secondary" href="<?=e(url('/whatsapp-broadcasts'))?>">OPEN WHATSAPP BROADCAST</a></div><?php else:?><div class="callout warning"><strong>Before continuing:</strong> back up your database, preserve <code>config/config.php</code>, and replace the application files with v1.5.9.</div><form method="post"><?=csrf_field()?><button class="btn btn-primary btn-block" data-confirm="Upgrade the current Smart POS application to v1.5.9?">RUN V1.5.9 UPGRADE</button></form><?php endif;?></div><div class="standalone-credit"><span>© <?=e(date('Y'))?> Smart POS. <?=language()==='fr'?'Tous droits réservés.':'All rights reserved.'?></span><span><?=language()==='fr'?'Développé par':'Developed by'?> <strong>Abongkeyung Landea Fungeh</strong></span></div></main></body></html>
