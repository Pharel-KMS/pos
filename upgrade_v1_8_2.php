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
function v182_col_exists(Database $db,string $table,string $column): bool{return (int)($db->value("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?",[$table,$column])??0)>0;}
function v182_table_exists(Database $db,string $table): bool{return (int)($db->value("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?",[$table])??0)>0;}
if($_SERVER['REQUEST_METHOD']==='POST'){
  try{
    CSRF::check();$db=Database::instance();
    // Cumulative storefront migration: safe for v1.7.1, v1.8.0 and v1.8.1.
    if(!v182_col_exists($db,'products','website_specs'))$db->query("ALTER TABLE products ADD COLUMN website_specs TEXT NULL AFTER website_description");
    if(!v182_table_exists($db,'product_images'))$db->query("CREATE TABLE product_images (id INT UNSIGNED NOT NULL AUTO_INCREMENT,product_id INT UNSIGNED NOT NULL,image_path VARCHAR(255) NOT NULL,sort_order INT NOT NULL DEFAULT 0,is_active TINYINT(1) NOT NULL DEFAULT 1,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id),KEY idx_product_images_product(product_id),KEY idx_product_images_sort(product_id,sort_order,id),CONSTRAINT fk_product_images_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    if(!v182_table_exists($db,'website_stories'))$db->query("CREATE TABLE website_stories (id INT UNSIGNED NOT NULL AUTO_INCREMENT,title VARCHAR(180) NOT NULL,title_fr VARCHAR(180) NULL,description TEXT NULL,description_fr TEXT NULL,video_path VARCHAR(255) NOT NULL,poster_path VARCHAR(255) NULL,sort_order INT NOT NULL DEFAULT 0,is_active TINYINT(1) NOT NULL DEFAULT 1,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,PRIMARY KEY(id),KEY idx_website_stories_active(is_active,sort_order,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $defaults=[
      'website_hero_rotating_titles'=>'','website_showcase_image_path'=>'','website_latest_title'=>'Watch Our Latest Stories','website_latest_subtitle'=>'Step inside our world with curated looks straight from our team.','website_shop_title'=>'Our Products','website_shop_subtitle'=>'Select your perfect style from the categories or browse our promotional collection.','website_about_title'=>'About Us','website_about_text'=>'','website_about_image_path'=>'','website_boutique_heading'=>'Visit Our Boutique','website_boutique_name'=>'','website_boutique_note'=>'','website_boutique_map_url'=>'','website_social_facebook'=>'','website_social_instagram'=>'','website_social_tiktok'=>'','website_social_whatsapp'=>'','website_social_youtube'=>'','website_social_x'=>'','website_home_product_limit'=>'4','website_product_slider_min_ms'=>'2400','website_product_slider_jitter_ms'=>'800','website_eur_xaf_rate'=>'655.957','website_usd_xaf_rate'=>'550'
    ];
    foreach($defaults as $k=>$v)$db->query('INSERT IGNORE INTO settings(setting_key,setting_value) VALUES(?,?)',[$k,$v]);
    $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('app_version','1.8.2') ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
    $done=true;$messages=[
      'Retail website now uses Shopping List wording and fast on-page ordering instead of customer-facing Add to Cart.',
      'Product details now combine gallery, live stock, price, reference EUR/USD values, description, specifications and additional information on one page.',
      'Single-product orders use a short 3-step popup wizard; Shopping List checkout uses the same short wizard pattern.',
      'About, Contact and footer now use recognizable local SVG social-media icons for Facebook, Instagram, TikTok, WhatsApp, YouTube and X.',
      'A simple four-button mobile dock was added for Home, Shop/Menu, Shopping List/Order Basket and Contact.',
      '15 additional modern glowing professional themes are available in Settings.',
      'Storefront assets and PWA cache were refreshed for v1.8.2.'
    ];
  }catch(Throwable $e){$error=$e->getMessage();}
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Smart POS v1.8.2 Upgrade</title><link rel="stylesheet" href="<?=e(asset('css/app.css'))?>"><link rel="icon" href="<?=e(asset('icons/favicon-32.png'))?>"></head><body><main style="max-width:900px;margin:auto;padding:40px 16px"><div class="card"><div class="eyebrow"><?=e(setting('business_name','Smart POS'))?> · Smart POS</div><h1>Upgrade to v1.8.2</h1><p>This upgrade applies the Smart Simple customer website flow: Shopping Lists, fast popup ordering, clearer product details, real social icons and the expanded professional theme collection.</p><?php if($error):?><div class="callout danger"><strong>Upgrade stopped:</strong> <?=e($error)?></div><?php elseif($done):?><div class="callout success"><strong>Upgrade completed.</strong><ul><?php foreach($messages as $m):?><li><?=e($m)?></li><?php endforeach;?></ul></div><div class="actions"><a class="btn btn-primary" href="<?=e(url('/site/setup'))?>">WEBSITE STUDIO</a><a class="btn btn-secondary" href="<?=e(url('/settings'))?>">COLOR THEMES</a><a class="btn btn-secondary" target="_blank" href="<?=e(site_url('/'))?>">OPEN WEBSITE</a></div><?php else:?><div class="callout warning"><strong>Before continuing:</strong> back up the database and keep your current <code>config/config.php</code>.</div><form method="post"><?=csrf_field()?><button class="btn btn-primary btn-block">RUN V1.8.2 UPGRADE</button></form><?php endif;?></div></main></body></html>
