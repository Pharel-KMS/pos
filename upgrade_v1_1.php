<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';

use SmartPOS\Core\Auth;
use SmartPOS\Core\CSRF;
use SmartPOS\Core\Database;

if(!app_config()['installed']) { header('Location: '.base_url('install.php')); exit; }
Auth::requireRole('admin');
$db=Database::instance(); $pdo=$db->pdo();
$messages=[]; $error=null;

function upgrade_column_lines(string $body): array {
    $out=[];
    foreach(preg_split('/\R/', $body) as $line){
        $line=trim($line); if($line==='' )continue;
        $line=rtrim($line,',');
        if(preg_match('/^(PRIMARY|UNIQUE|KEY|CONSTRAINT|FOREIGN|CHECK|FULLTEXT|SPATIAL)\b/i',$line))continue;
        if(preg_match('/^`?([A-Za-z_][A-Za-z0-9_]*)`?\s+(.+)$/s',$line,$m))$out[$m[1]]=$line;
    }
    return $out;
}

if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    try{
        CSRF::check();
        $schema=file_get_contents(__DIR__.'/database/schema.sql'); if($schema===false)throw new RuntimeException('Cannot read database/schema.sql.');
        preg_match_all('/CREATE TABLE\s+`?([A-Za-z_][A-Za-z0-9_]*)`?\s*\((.*?)\)\s*ENGINE=.*?;/si',$schema,$matches,PREG_SET_ORDER);
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach($matches as $m){
            $table=$m[1]; $statement=$m[0];
            $exists=(bool)$db->value('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?',[$table]);
            if(!$exists){$pdo->exec($statement);$messages[]="Created table {$table}";continue;}
            $existing=array_map('strtolower',$pdo->query('SHOW COLUMNS FROM `'.str_replace('`','``',$table).'`')->fetchAll(PDO::FETCH_COLUMN));
            foreach(upgrade_column_lines($m[2]) as $column=>$definition){
                if(in_array(strtolower($column),$existing,true))continue;
                $pdo->exec('ALTER TABLE `'.str_replace('`','``',$table).'` ADD COLUMN '.$definition);
                $messages[]="Added {$table}.{$column}";
            }
        }
        // Existing enums changed in v1.1.
        $pdo->exec("ALTER TABLE users MODIFY role ENUM('admin','manager','accountant','cashier','storekeeper','customer_care','waiter','bartender','chef','hookah') NOT NULL DEFAULT 'cashier'");
        $pdo->exec("ALTER TABLE shifts MODIFY status ENUM('open','closed','reconciled') NOT NULL DEFAULT 'open'");
        $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('allow_debt','0') ON DUPLICATE KEY UPDATE setting_value=setting_value");
        $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('app_version','1.1') ON DUPLICATE KEY UPDATE setting_value='1.1'");
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        $messages[]='Smart POS database upgraded to v1.1.';
    }catch(Throwable $e){
        try{$pdo->exec('SET FOREIGN_KEY_CHECKS=1');}catch(Throwable){}
        $error=$e->getMessage();
    }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Smart POS v1.1 Upgrade</title><link rel="stylesheet" href="<?=htmlspecialchars(base_url('assets/css/app.css'))?>"></head><body><main class="container" style="max-width:900px;padding:40px 16px"><div class="card"><div class="eyebrow">Smart POS</div><h1>Upgrade database to v1.1</h1><p>This upgrade preserves existing data and adds the new split-payment, reconciliation, refund-approval, advanced Stocky parity and hospitality fields/tables required by v1.1.</p><?php if($error):?><div class="callout danger"><strong>Upgrade stopped:</strong> <?=htmlspecialchars($error)?></div><?php endif;?><?php if($messages):?><div class="callout success"><strong>Upgrade completed.</strong><ul><?php foreach($messages as $m):?><li><?=htmlspecialchars($m)?></li><?php endforeach;?></ul></div><a class="btn btn-primary" href="<?=htmlspecialchars(url('/dashboard'))?>">OPEN SMART POS</a><?php else:?><div class="callout warning"><strong>Before continuing:</strong> make a database backup from Advanced → System. Run this once after replacing v1.0 files with v1.1.</div><form method="post"><?=csrf_field()?><button class="btn btn-primary btn-block" data-confirm="Upgrade the current Smart POS database to v1.1?">RUN V1.1 UPGRADE</button></form><?php endif;?></div></main></body></html>
