<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';

use SmartPOS\Core\Auth;
use SmartPOS\Core\CSRF;
use SmartPOS\Core\Database;

if(!app_config()['installed']) { header('Location: '.base_url('install.php')); exit; }
Auth::requireRole('admin'); $db=Database::instance(); $pdo=$db->pdo(); $messages=[]; $error=null;
function v12_exists(Database $db,string $table,string $column): bool { return (bool)$db->value('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?',[$table,$column]); }
function v12_add(Database $db,\PDO $pdo,string $table,string $column,string $definition,array &$messages): void { if(!v12_exists($db,$table,$column)){$pdo->exec("ALTER TABLE `{$table}` ADD COLUMN {$definition}");$messages[]="Added {$table}.{$column}";} }
function v12_constraint_exists(Database $db,string $name): bool { return (bool)$db->value('SELECT COUNT(*) FROM information_schema.table_constraints WHERE constraint_schema=DATABASE() AND constraint_name=?',[$name]); }

if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 try{
  CSRF::check(); $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
  v12_add($db,$pdo,'shifts','reconciliation_result',"reconciliation_result ENUM('balanced','shortage','overage') NULL AFTER reconciliation_note",$messages);
  v12_add($db,$pdo,'shifts','variance_reason','variance_reason TEXT NULL AFTER reconciliation_result',$messages);
  v12_add($db,$pdo,'expenses','shift_id','shift_id INT UNSIGNED NULL AFTER expense_date',$messages);
  v12_add($db,$pdo,'refund_requests','source_type',"source_type ENUM('sale','order') NOT NULL DEFAULT 'order' AFTER request_code",$messages);
  v12_add($db,$pdo,'refund_requests','sale_id','sale_id INT UNSIGNED NULL AFTER source_type',$messages);
  v12_add($db,$pdo,'refund_request_items','sale_item_id','sale_item_id INT UNSIGNED NULL AFTER request_id',$messages);
  $pdo->exec('ALTER TABLE refund_requests MODIFY order_id INT UNSIGNED NULL');
  $pdo->exec('ALTER TABLE refund_request_items MODIFY order_item_id INT UNSIGNED NULL');
  $pdo->exec("ALTER TABLE sale_returns MODIFY method ENUM('cash','momo','orange','card','bank','other') NOT NULL DEFAULT 'cash'");
  $pdo->exec("CREATE TABLE IF NOT EXISTS sale_return_payments (id INT UNSIGNED NOT NULL AUTO_INCREMENT,return_id INT UNSIGNED NOT NULL,method ENUM('cash','momo','orange','card','bank') NOT NULL,amount DECIMAL(14,2) NOT NULL,reference VARCHAR(160) NULL,PRIMARY KEY(id),KEY idx_sale_return_pay_return(return_id),KEY idx_sale_return_pay_method(method),CONSTRAINT fk_sale_return_pay_return FOREIGN KEY(return_id) REFERENCES sale_returns(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  if(!v12_constraint_exists($db,'fk_expense_shift')){$pdo->exec('ALTER TABLE expenses ADD KEY idx_expense_shift(shift_id), ADD CONSTRAINT fk_expense_shift FOREIGN KEY(shift_id) REFERENCES shifts(id) ON DELETE SET NULL');$messages[]='Linked expenses to cashier shifts.';}
  if(!v12_constraint_exists($db,'fk_refreq_sale')){$pdo->exec('ALTER TABLE refund_requests ADD KEY idx_refund_request_sale(sale_id), ADD CONSTRAINT fk_refreq_sale FOREIGN KEY(sale_id) REFERENCES sales(id) ON DELETE RESTRICT');$messages[]='Enabled retail returns in the approval queue.';}
  if(!v12_constraint_exists($db,'fk_refreq_item_saleitem')){$pdo->exec('ALTER TABLE refund_request_items ADD KEY idx_refreq_item_saleitem(sale_item_id), ADD CONSTRAINT fk_refreq_item_saleitem FOREIGN KEY(sale_item_id) REFERENCES sale_items(id) ON DELETE RESTRICT');}
  $db->query("UPDATE refund_requests SET source_type='order' WHERE order_id IS NOT NULL AND sale_id IS NULL");
  $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('pos_sounds','1') ON DUPLICATE KEY UPDATE setting_value=setting_value");
  $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('app_version','1.2') ON DUPLICATE KEY UPDATE setting_value='1.2'");
  $pdo->exec('SET FOREIGN_KEY_CHECKS=1'); $messages[]='Smart POS database upgraded to v1.2.';
 }catch(Throwable $e){try{$pdo->exec('SET FOREIGN_KEY_CHECKS=1');}catch(Throwable){}$error=$e->getMessage();}
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Smart POS v1.2 Upgrade</title><link rel="stylesheet" href="<?=htmlspecialchars(base_url('assets/css/app.css'))?>"></head><body><main class="container" style="max-width:900px;padding:40px 16px"><div class="card"><div class="eyebrow"><?=htmlspecialchars(setting('business_name','Smart POS'))?> · Smart POS</div><h1>Upgrade database to v1.2</h1><p>This preserves your existing data and adds accounting/stock reporting support, refund approval for retail returns, exact refund payment breakdowns, shift reconciliation result/reasons and POS sound settings.</p><?php if($error):?><div class="callout danger"><strong>Upgrade stopped:</strong> <?=htmlspecialchars($error)?></div><?php endif;?><?php if($messages):?><div class="callout success"><strong>Upgrade completed.</strong><ul><?php foreach($messages as $m):?><li><?=htmlspecialchars($m)?></li><?php endforeach;?></ul></div><a class="btn btn-primary" href="<?=htmlspecialchars(url('/dashboard'))?>">OPEN SMART POS</a><?php else:?><div class="callout warning"><strong>Before continuing:</strong> make a database backup. Run this once after replacing v1.1 files with v1.2.</div><form method="post"><?=csrf_field()?><button class="btn btn-primary btn-block" data-confirm="Upgrade the current Smart POS database to v1.2?">RUN V1.2 UPGRADE</button></form><?php endif;?></div></main></body></html>
