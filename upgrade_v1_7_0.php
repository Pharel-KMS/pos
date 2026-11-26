<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
use SmartPOS\Core\Auth;
use SmartPOS\Core\CSRF;
use SmartPOS\Core\Database;
if(!app_config()['installed']){header('Location: '.base_url('install.php'));exit;}
if(!Auth::check()){header('Location: '.url('/login'));exit;}
if((Auth::user()['role']??'')!=='admin'){http_response_code(403);exit('Administrator access required.');}
$error=null;$done=false;$messages=[];
function col_exists(Database $db,string $table,string $column): bool{return (int)($db->value("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?",[$table,$column])??0)>0;}
function idx_exists(Database $db,string $table,string $index): bool{return (int)($db->value("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?",[$table,$index])??0)>0;}
function fk_exists(Database $db,string $table,string $fk): bool{return (int)($db->value("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME=? AND CONSTRAINT_NAME=? AND CONSTRAINT_TYPE='FOREIGN KEY'",[$table,$fk])??0)>0;}
if($_SERVER['REQUEST_METHOD']==='POST'){
  try{
    CSRF::check();$db=Database::instance();
    // Expand website order statuses first so live hospitality stages are valid.
    $db->query("ALTER TABLE website_orders MODIFY status ENUM('pending','confirmed','assigned','awaiting_payment','completed','cancelled') NOT NULL DEFAULT 'pending'");
    $orderCols=[
      'public_token'=>"VARCHAR(80) NULL AFTER order_code",
      'channel'=>"ENUM('retail','hospitality') NOT NULL DEFAULT 'retail' AFTER public_token",
      'hospitality_order_id'=>"INT UNSIGNED NULL AFTER sale_id",
      'table_id'=>"INT UNSIGNED NULL AFTER hospitality_order_id",
      'waiter_id'=>"INT UNSIGNED NULL AFTER table_id",
      'service_mode'=>"ENUM('dine_in','counter','takeaway','delivery','pickup') NOT NULL DEFAULT 'pickup' AFTER fulfillment",
      'guest_count'=>"INT UNSIGNED NOT NULL DEFAULT 1 AFTER service_mode",
      'allocated_at'=>"DATETIME NULL AFTER confirmed_at",
      'payment_requested_at'=>"DATETIME NULL AFTER allocated_at",
    ];
    foreach($orderCols as $name=>$def)if(!col_exists($db,'website_orders',$name))$db->query("ALTER TABLE website_orders ADD COLUMN {$name} {$def}");
    $itemCols=[
      'stock_location_id'=>"INT UNSIGNED NULL AFTER line_total",
      'destination'=>"ENUM('none','bar','kitchen','hookah') NOT NULL DEFAULT 'none' AFTER stock_location_id",
      'order_item_id'=>"INT UNSIGNED NULL AFTER destination",
      'reservation_active'=>"TINYINT(1) NOT NULL DEFAULT 1 AFTER order_item_id",
      'client_note'=>"VARCHAR(255) NULL AFTER reservation_active",
      'created_at'=>"DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER client_note",
    ];
    foreach($itemCols as $name=>$def)if(!col_exists($db,'website_order_items',$name))$db->query("ALTER TABLE website_order_items ADD COLUMN {$name} {$def}");
    $db->query("UPDATE website_orders SET channel='retail' WHERE channel IS NULL OR channel=''");
    $db->query("UPDATE website_orders SET service_mode=fulfillment WHERE channel='retail' AND service_mode='pickup'");
    $db->query("UPDATE website_order_items woi JOIN website_orders wo ON wo.id=woi.website_order_id SET woi.stock_location_id=wo.stock_location_id WHERE woi.stock_location_id IS NULL");
    $db->query("UPDATE website_order_items SET reservation_active=CASE WHEN website_order_id IN (SELECT id FROM website_orders WHERE status IN ('completed','cancelled')) THEN 0 ELSE 1 END");
    if(!idx_exists($db,'website_orders','uq_website_public_token'))$db->query('ALTER TABLE website_orders ADD UNIQUE KEY uq_website_public_token(public_token)');
    if(!idx_exists($db,'website_orders','idx_web_order_channel'))$db->query('ALTER TABLE website_orders ADD KEY idx_web_order_channel(channel)');
    if(!idx_exists($db,'website_orders','idx_web_order_hospitality'))$db->query('ALTER TABLE website_orders ADD KEY idx_web_order_hospitality(hospitality_order_id)');
    if(!idx_exists($db,'website_order_items','idx_web_order_item_active'))$db->query('ALTER TABLE website_order_items ADD KEY idx_web_order_item_active(reservation_active)');
    if(!idx_exists($db,'website_order_items','idx_web_order_item_order_item'))$db->query('ALTER TABLE website_order_items ADD KEY idx_web_order_item_order_item(order_item_id)');
    if(!fk_exists($db,'website_orders','fk_web_order_hospitality'))$db->query('ALTER TABLE website_orders ADD CONSTRAINT fk_web_order_hospitality FOREIGN KEY(hospitality_order_id) REFERENCES orders(id) ON DELETE SET NULL');
    if(!fk_exists($db,'website_orders','fk_web_order_table'))$db->query('ALTER TABLE website_orders ADD CONSTRAINT fk_web_order_table FOREIGN KEY(table_id) REFERENCES pos_tables(id) ON DELETE SET NULL');
    if(!fk_exists($db,'website_orders','fk_web_order_waiter'))$db->query('ALTER TABLE website_orders ADD CONSTRAINT fk_web_order_waiter FOREIGN KEY(waiter_id) REFERENCES users(id) ON DELETE SET NULL');
    if(!fk_exists($db,'website_order_items','fk_web_order_item_location'))$db->query('ALTER TABLE website_order_items ADD CONSTRAINT fk_web_order_item_location FOREIGN KEY(stock_location_id) REFERENCES stock_locations(id) ON DELETE SET NULL');
    if(!fk_exists($db,'website_order_items','fk_web_order_item_hospitality_item'))$db->query('ALTER TABLE website_order_items ADD CONSTRAINT fk_web_order_item_hospitality_item FOREIGN KEY(order_item_id) REFERENCES order_items(id) ON DELETE SET NULL');
    $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('app_version','1.7.0') ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
    $done=true;$messages=['Bar / Restaurant installations now show a public food-and-drink menu instead of the retail storefront.','Online customers can send an order, keep adding items to the same bill, and track their table/order status.','Waiters can see new online menu orders and allocate each one to a free table.','Allocated online items become normal unsent table-order items so the waiter controls when they are sent to Bar, Kitchen or Hookah.','Cashiers can see live online table bills while customers are still ordering, and take payment after the waiter requests the bill.','Online reservations now track the correct Bar/Kitchen stock location per item and are released as items are consumed or the order is closed.','Retail website behavior remains unchanged.'];
  }catch(Throwable $e){$error=$e->getMessage();}
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Smart POS v1.7.0 Upgrade</title><link rel="stylesheet" href="<?=e(asset('css/app.css'))?>"><link rel="icon" href="<?=e(asset('icons/favicon-32.png'))?>"></head><body><main style="max-width:900px;margin:auto;padding:40px 16px"><div class="card"><div class="eyebrow"><?=e(setting('business_name','Smart POS'))?> · Smart POS</div><h1>Upgrade to v1.7.0</h1><p>Add the hospitality website ordering workflow for Bar / Restaurant mode while preserving the existing retail storefront for Shop / Supermarket mode.</p><?php if($error):?><div class="callout danger"><strong>Upgrade stopped:</strong> <?=e($error)?></div><?php elseif($done):?><div class="callout success"><strong>Upgrade completed.</strong><ul><?php foreach($messages as $m):?><li><?=e($m)?></li><?php endforeach;?></ul></div><div class="actions"><a class="btn btn-primary" target="_blank" href="<?=e(site_url('/'))?>">OPEN WEBSITE</a><a class="btn btn-secondary" href="<?=e(url('/website-orders'))?>">ONLINE ORDERS</a></div><?php else:?><div class="callout warning"><strong>Before continuing:</strong> back up the database and keep your current <code>config/config.php</code>.</div><form method="post"><?=csrf_field()?><button class="btn btn-primary btn-block">RUN V1.7.0 UPGRADE</button></form><?php endif;?></div></main></body></html>
