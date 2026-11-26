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
        $db->query("ALTER TABLE sales MODIFY status ENUM('held','layaway','layaway_ready','paid','cancelled','partially_refunded','refunded') NOT NULL DEFAULT 'paid'");
        $hasStock=(int)($db->value("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sales' AND COLUMN_NAME='stock_location_id'")??0)>0;
        if(!$hasStock) $db->query("ALTER TABLE sales ADD COLUMN stock_location_id INT UNSIGNED NULL AFTER shift_id");
        $hasFk=(int)($db->value("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='sales' AND CONSTRAINT_NAME='fk_sale_stock_location'")??0)>0;
        if(!$hasFk) $db->query("ALTER TABLE sales ADD CONSTRAINT fk_sale_stock_location FOREIGN KEY(stock_location_id) REFERENCES stock_locations(id) ON DELETE SET NULL");
        $db->query("CREATE TABLE IF NOT EXISTS layaway_plans (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          plan_code VARCHAR(60) NOT NULL,
          sale_id INT UNSIGNED NOT NULL,
          customer_id INT UNSIGNED NOT NULL,
          stock_location_id INT UNSIGNED NOT NULL,
          status ENUM('active','ready','collected','cancelled') NOT NULL DEFAULT 'active',
          total_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
          deposit_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
          paid_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
          balance_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
          planned_installment_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
          frequency ENUM('weekly','biweekly','monthly','custom') NOT NULL DEFAULT 'monthly',
          next_due_date DATE NULL,
          target_date DATE NULL,
          note TEXT NULL,
          created_by INT UNSIGNED NOT NULL,
          collected_by INT UNSIGNED NULL,
          created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          fully_paid_at DATETIME NULL,
          collected_at DATETIME NULL,
          PRIMARY KEY(id), UNIQUE KEY uq_layaway_plan_code(plan_code), UNIQUE KEY uq_layaway_sale(sale_id),
          KEY idx_layaway_customer(customer_id), KEY idx_layaway_status(status), KEY idx_layaway_due(next_due_date),
          CONSTRAINT fk_layaway_sale FOREIGN KEY(sale_id) REFERENCES sales(id) ON DELETE CASCADE,
          CONSTRAINT fk_layaway_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
          CONSTRAINT fk_layaway_stock_location FOREIGN KEY(stock_location_id) REFERENCES stock_locations(id) ON DELETE RESTRICT,
          CONSTRAINT fk_layaway_created_by FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT,
          CONSTRAINT fk_layaway_collected_by FOREIGN KEY(collected_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $mode=(string)setting('business_mode','retail');
        $enabled=in_array($mode,['retail','hybrid'],true)?'1':'0';
        $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('feature_layaway',?) ON DUPLICATE KEY UPDATE setting_value=setting_value",[$enabled]);
        $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('allow_layaway','1') ON DUPLICATE KEY UPDATE setting_value=setting_value");
        $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('app_version','1.5.8') ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
        $messages[]='Smart POS application version updated to v1.5.8.';
        $messages[]='Layaway Payment · Pay Small Small & Collect Later is ready.';
        $messages[]='Existing sales, customers, stock and accounting data were preserved.';
    }catch(Throwable $e){ $error=$e->getMessage(); }
}
?><!doctype html><html lang="<?=e(language())?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="icon" type="image/png" sizes="32x32" href="<?=e(base_url('assets/icons/favicon-32.png'))?>"><title>Smart POS v1.5.8 Upgrade</title><link rel="stylesheet" href="<?=e(base_url('assets/css/app.css'))?>"></head><body><main class="container" style="max-width:900px;padding:40px 16px"><div class="card"><div class="eyebrow"><?=e(setting('business_name','Smart POS'))?> · Smart POS</div><h1>Upgrade application to v1.5.8</h1><p>Add Layaway Payment: a registered customer pays a deposit, continues paying installments, and collects the reserved products only after full payment.</p><?php if($error):?><div class="callout danger"><strong>Upgrade stopped:</strong> <?=e($error)?></div><?php endif;?><?php if($messages):?><div class="callout success"><strong>Upgrade completed.</strong><ul><?php foreach($messages as $m):?><li><?=e($m)?></li><?php endforeach;?></ul></div><a class="btn btn-primary" href="<?=e(url('/layaways'))?>">OPEN LAYAWAY PAYMENTS</a><?php else:?><div class="callout warning"><strong>Before continuing:</strong> back up your database, preserve <code>config/config.php</code>, and replace the application files with v1.5.8.</div><form method="post"><?=csrf_field()?><button class="btn btn-primary btn-block" data-confirm="Upgrade the current Smart POS application to v1.5.8?">RUN V1.5.8 UPGRADE</button></form><?php endif;?></div><div class="standalone-credit"><span>© <?=e(date('Y'))?> Smart POS. <?=language()==='fr'?'Tous droits réservés.':'All rights reserved.'?></span><span><?=language()==='fr'?'Développé par':'Developed by'?> <strong>Abongkeyung Landea Fungeh</strong></span></div></main></body></html>
