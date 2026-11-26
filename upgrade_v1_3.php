<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';

use SmartPOS\Core\Auth;
use SmartPOS\Core\CSRF;
use SmartPOS\Core\Database;

if(!app_config()['installed']) { header('Location: '.base_url('install.php')); exit; }
Auth::requireRole('admin'); $db=Database::instance(); $pdo=$db->pdo(); $messages=[]; $error=null;
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 try{
  CSRF::check(); $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
  $pdo->exec("CREATE TABLE IF NOT EXISTS stock_shifts (id INT UNSIGNED NOT NULL AUTO_INCREMENT,stock_shift_code VARCHAR(60) NOT NULL,user_id INT UNSIGNED NOT NULL,location_id INT UNSIGNED NOT NULL,opening_movement_id BIGINT UNSIGNED NOT NULL DEFAULT 0,closing_movement_id BIGINT UNSIGNED NULL,status ENUM('open','closed','reconciled') NOT NULL DEFAULT 'open',note TEXT NULL,reconciliation_result ENUM('balanced','shortage','overage') NULL,variance_reason TEXT NULL,reconciliation_note TEXT NULL,reconciled_by INT UNSIGNED NULL,opened_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,closed_at DATETIME NULL,reconciled_at DATETIME NULL,PRIMARY KEY(id),UNIQUE KEY uq_stock_shift_code(stock_shift_code),KEY idx_stock_shift_user(user_id),KEY idx_stock_shift_location(location_id),KEY idx_stock_shift_status(status),CONSTRAINT fk_stock_shift_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE RESTRICT,CONSTRAINT fk_stock_shift_location FOREIGN KEY(location_id) REFERENCES stock_locations(id) ON DELETE RESTRICT,CONSTRAINT fk_stock_shift_reconciled_by FOREIGN KEY(reconciled_by) REFERENCES users(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  $pdo->exec("CREATE TABLE IF NOT EXISTS stock_shift_openings (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,stock_shift_id INT UNSIGNED NOT NULL,product_id INT UNSIGNED NOT NULL,opening_qty DECIMAL(14,3) NOT NULL DEFAULT 0,PRIMARY KEY(id),UNIQUE KEY uq_stock_shift_open_product(stock_shift_id,product_id),KEY idx_stock_shift_open_product(product_id),CONSTRAINT fk_stock_shift_open_shift FOREIGN KEY(stock_shift_id) REFERENCES stock_shifts(id) ON DELETE CASCADE,CONSTRAINT fk_stock_shift_open_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  $pdo->exec("CREATE TABLE IF NOT EXISTS stock_shift_counts (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,stock_shift_id INT UNSIGNED NOT NULL,product_id INT UNSIGNED NOT NULL,counted_qty DECIMAL(14,3) NOT NULL DEFAULT 0,PRIMARY KEY(id),UNIQUE KEY uq_stock_shift_count_product(stock_shift_id,product_id),KEY idx_stock_shift_count_product(product_id),CONSTRAINT fk_stock_shift_count_shift FOREIGN KEY(stock_shift_id) REFERENCES stock_shifts(id) ON DELETE CASCADE,CONSTRAINT fk_stock_shift_count_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('require_stock_shift','1') ON DUPLICATE KEY UPDATE setting_value=setting_value");
  $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('app_version','1.3') ON DUPLICATE KEY UPDATE setting_value='1.3'");
  $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
  $messages[]='Added task-driven storekeeper stock shifts.';
  $messages[]='Added physical stock closing counts and management stock reconciliation.';
  $messages[]='Enabled browser favicon/application icon assets.';
  $messages[]='Smart POS database upgraded to v1.3.';
 }catch(Throwable $e){try{$pdo->exec('SET FOREIGN_KEY_CHECKS=1');}catch(Throwable){}$error=$e->getMessage();}
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="icon" type="image/png" sizes="32x32" href="<?=htmlspecialchars(base_url('assets/icons/favicon-32.png'))?>"><title>Smart POS v1.3 Upgrade</title><link rel="stylesheet" href="<?=htmlspecialchars(base_url('assets/css/app.css'))?>"></head><body><main class="container" style="max-width:900px;padding:40px 16px"><div class="card"><div class="eyebrow"><?=htmlspecialchars(setting('business_name','Smart POS'))?> · Smart POS</div><h1>Upgrade database to v1.3</h1><p>This preserves existing data and adds task-driven storekeeper shifts, physical stock closing counts, management stock reconciliation and the new browser application icon wiring.</p><?php if($error):?><div class="callout danger"><strong>Upgrade stopped:</strong> <?=htmlspecialchars($error)?></div><?php endif;?><?php if($messages):?><div class="callout success"><strong>Upgrade completed.</strong><ul><?php foreach($messages as $m):?><li><?=htmlspecialchars($m)?></li><?php endforeach;?></ul></div><a class="btn btn-primary" href="<?=htmlspecialchars(url('/dashboard'))?>">OPEN SMART POS</a><?php else:?><div class="callout warning"><strong>Before continuing:</strong> make a database backup. Run this once after replacing v1.2 files with v1.3.</div><form method="post"><?=csrf_field()?><button class="btn btn-primary btn-block" data-confirm="Upgrade the current Smart POS database to v1.3?">RUN V1.3 UPGRADE</button></form><?php endif;?></div></main></body></html>
