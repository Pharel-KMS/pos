<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();
define('BASE_PATH', __DIR__);
require_once BASE_PATH . '/app/Helpers/translation_runtime.php';

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function go(int $step): never { header('Location: install.php?step=' . $step); exit; }
function installed_config(): array { $f=BASE_PATH.'/config/config.php'; if(!is_file($f)) return []; try{$cfg=require $f; return is_array($cfg)?$cfg:[];}catch(Throwable){return [];} }
function post_bool(string $key): string { return isset($_POST[$key]) ? '1' : '0'; }
function set_setting(PDO $pdo, string $key, string $value): void {
    $st=$pdo->prepare('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
    $st->execute([$key,$value]);
}

function installer_themes(): array
{
    return [
        'ritzy_rose'=>['Ritzy Rose','Rose pink, navy and pearl white','#F23F86','#FF5B98','#0B1428','#FFF1F7'],
        'sapphire_luxe'=>['Sapphire Luxe','Electric sapphire, indigo and ice white','#315EF8','#6D5DFB','#0D1830','#EEF3FF'],
        'emerald_noir'=>['Emerald Noir','Emerald green, charcoal and clean ivory','#0EA97A','#087F67','#0B211A','#ECFBF5'],
        'royal_plum'=>['Royal Plum','Royal violet, magenta and soft lilac','#7C4DFF','#C13BCE','#21142D','#F7F1FF'],
        'coral_night'=>['Coral Night','Modern coral, warm orange and midnight blue','#FF5C67','#FF8A5B','#111A2E','#FFF1F0'],
        'aqua_electric'=>['Aqua Electric','Aqua cyan, ocean blue and bright white','#08A9C7','#2786F5','#0B2133','#ECFBFE'],
    ];
}

function ensure_install_dirs(): void
{
    foreach ([BASE_PATH.'/config',BASE_PATH.'/storage',BASE_PATH.'/storage/logs',BASE_PATH.'/storage/uploads'] as $dir) {
        if (!is_dir($dir)) @mkdir($dir,0775,true);
        if (is_dir($dir) && !is_writable($dir)) @chmod($dir,0775);
    }
}
function can_write_config(): bool
{
    $dir=BASE_PATH.'/config'; if(!is_dir($dir) || !is_writable($dir)) return false;
    $tmp=$dir.'/.smartpos_install_write_'.bin2hex(random_bytes(3));
    $ok=@file_put_contents($tmp,'ok',LOCK_EX)!==false; if($ok) @unlink($tmp); return $ok;
}
function can_write_storage(): bool
{
    $dir=BASE_PATH.'/storage/logs'; if(!is_dir($dir) || !is_writable($dir)) return false;
    $tmp=$dir.'/.smartpos_install_write_'.bin2hex(random_bytes(3));
    $ok=@file_put_contents($tmp,'ok',LOCK_EX)!==false; if($ok) @unlink($tmp); return $ok;
}
function write_config_file(array $s): void
{
    $cfg="<?php\nreturn " . var_export([
        'installed'=>true,'db_host'=>$s['db_host'],'db_port'=>$s['db_port'],'db_name'=>$s['db_name'],'db_user'=>$s['db_user'],'db_pass'=>$s['db_pass'],
        'app_name'=>'Smart POS','app_timezone'=>$s['timezone'] ?? 'Africa/Douala','app_debug'=>false
    ], true) . ";\n";
    if(!can_write_config()) throw new RuntimeException('Smart POS cannot write to the config folder. On Hostinger File Manager, set the config folder to permission 755 or 775, then retry.');
    $target=BASE_PATH.'/config/config.php'; $tmp=$target.'.tmp.'.bin2hex(random_bytes(3));
    if(file_put_contents($tmp,$cfg,LOCK_EX)===false) throw new RuntimeException('Could not write the temporary configuration file. On Hostinger, make sure the config folder is writable by PHP and try again.');
    @chmod($tmp,0640);
    if(!@rename($tmp,$target)){
        if(!@copy($tmp,$target)){@unlink($tmp);throw new RuntimeException('Could not finalize config/config.php. On Hostinger, make sure the config folder is writable by PHP and try again.');}
        @unlink($tmp);
    }
}

function db_options(): array
{
    $opts=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>8];
    if(defined('PDO::MYSQL_ATTR_INIT_COMMAND')) $opts[PDO::MYSQL_ATTR_INIT_COMMAND]="SET NAMES utf8mb4";
    return $opts;
}
function db_from_state(array $s, bool $withDb=true): PDO
{
    if(!extension_loaded('pdo_mysql')) throw new RuntimeException('PDO MySQL is not enabled on this server. In Hostinger, use a PHP version with the PDO/MySQL extension enabled.');
    $host=trim((string)($s['db_host']??'localhost')); $port=(int)($s['db_port']??3306); $name=(string)($s['db_name']??'');
    if($host==='') $host='localhost'; if($port<1 || $port>65535) $port=3306;
    $dsn='mysql:host='.$host.';port='.$port.($withDb?';dbname='.$name:'').';charset=utf8mb4';
    return new PDO($dsn,(string)($s['db_user']??''),(string)($s['db_pass']??''),db_options());
}
function schema_sql(): string
{
    $sql=file_get_contents(BASE_PATH.'/database/schema.sql');
    if($sql===false || trim($sql)==='') throw new RuntimeException('Database schema is missing from database/schema.sql. Re-upload the complete Smart POS package.');
    return $sql;
}
function execute_schema(PDO $pdo, string $sql): void
{
    $parts=preg_split('/;\s*(?:\r?\n|$)/',$sql) ?: [];
    foreach($parts as $part){ $stmt=trim($part); if($stmt!=='') $pdo->exec($stmt); }
}
function schema_table_names(string $sql): array
{
    preg_match_all('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([A-Za-z0-9_]+)`?/i',$sql,$m);
    return array_values(array_unique($m[1]??[]));
}
function existing_tables(PDO $pdo): array
{
    $rows=$pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM); return array_map(fn($r)=>(string)$r[0],$rows);
}
function drop_smartpos_tables(PDO $pdo, array $tables): void
{
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    try { foreach(array_reverse($tables) as $t){ if(preg_match('/^[A-Za-z0-9_]+$/',$t)) $pdo->exec('DROP TABLE IF EXISTS `'.$t.'`'); } }
    finally { $pdo->exec('SET FOREIGN_KEY_CHECKS=1'); }
}
function test_database_permissions(PDO $pdo): void
{
    $name='_smartpos_install_test_'.bin2hex(random_bytes(3));
    try {
        $pdo->exec('CREATE TABLE `'.$name.'` (id INT PRIMARY KEY) ENGINE=InnoDB');
        $pdo->exec('DROP TABLE `'.$name.'`');
    } catch(Throwable $e) {
        try{$pdo->exec('DROP TABLE IF EXISTS `'.$name.'`');}catch(Throwable){}
        throw new RuntimeException('The database connection works, but this database user cannot create tables. In Hostinger hPanel, make sure the MySQL user is assigned to this database with all privileges.');
    }
}
function db_friendly_error(Throwable $e, array $s): string
{
    if($e instanceof RuntimeException && !($e instanceof PDOException)) return $e->getMessage();
    $msg=$e->getMessage(); $code='';
    if($e instanceof PDOException){ $code=(string)($e->errorInfo[1]??''); }
    if($code==='1045' || str_contains($msg,'Access denied for user')) return 'MySQL rejected the username or password. On Hostinger, copy the database user exactly from hPanel and confirm that this user is assigned to the selected database.';
    if($code==='1044') return 'The MySQL user can connect, but it does not have access to this database. In Hostinger hPanel, assign the user to the database and grant all privileges.';
    if($code==='1049' || str_contains($msg,'Unknown database')) return 'Database not found. On Hostinger, create the database first in hPanel → Databases → MySQL Databases, then enter the full database name including the account prefix.';
    if($code==='2002' || str_contains(strtolower($msg),'connection refused') || str_contains(strtolower($msg),'no such file')) return 'Smart POS could not reach the MySQL server. Check the database Host and Port. For a Hostinger website, use the MySQL hostname shown in hPanel (commonly localhost) and port 3306.';
    if($code==='2006' || $code==='2013' || str_contains(strtolower($msg),'timed out')) return 'The MySQL connection timed out. Check the Host/Port and make sure remote MySQL access is enabled if the database is on a different server.';
    if($code==='1142' || str_contains($msg,'CREATE command denied')) return 'This MySQL account cannot create databases/tables. On Hostinger choose “Hostinger / shared hosting” and use a database that you already created in hPanel.';
    return 'Database connection failed. Check Host, Port, Database name, User and Password. Technical detail: '.preg_replace('/password=[^;\s]*/i','password=***',$msg);
}
function read_database_setting(PDO $pdo,string $key,string $default=''): string
{
    try{ $st=$pdo->prepare('SELECT setting_value FROM settings WHERE setting_key=? LIMIT 1'); $st->execute([$key]); $v=$st->fetchColumn(); return $v===false?$default:(string)$v; }catch(Throwable){ return $default; }
}
function admin_count(PDO $pdo): int
{
    try{return (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();}catch(Throwable){return 0;}
}

ensure_install_dirs();
$config=installed_config();
if(!empty($config['installed'])){ header('Location: index.php'); exit; }
$step=max(1,min(7,(int)($_GET['step']??1)));
$_SESSION['install']??=[]; $state=&$_SESSION['install'];
if(isset($_GET['lang']) && in_array($_GET['lang'],['en','fr'],true)) $_SESSION['install_ui_lang']=$_GET['lang'];
$installLang=(string)($_SESSION['install_ui_lang']??($state['language']??'en')); if(!in_array($installLang,['en','fr'],true))$installLang='en';
$error='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        if($step===1){
            $mode=(string)($_POST['business_mode']??''); if(!in_array($mode,['retail','hospitality'],true)) throw new RuntimeException('Choose your business type.');
            if(!extension_loaded('pdo_mysql')) throw new RuntimeException('PDO MySQL is not enabled on this server. Smart POS needs the PHP PDO/MySQL extension before installation can continue.');
            if(!can_write_config()) throw new RuntimeException('The config folder is not writable. On Hostinger File Manager, set the config folder to permission 755 or 775, then reload this page.');
            if(!can_write_storage()) throw new RuntimeException('The storage folder is not writable. On Hostinger File Manager, set storage and its subfolders to permission 755 or 775, then reload this page.');
            $state['business_mode']=$mode; go(2);
        }
        if($step===2){
            $name=trim((string)($_POST['business_name']??'')); if($name==='') throw new RuntimeException('Enter your business name.');
            $currency=(string)($_POST['currency']??'XAF'); if(!in_array($currency,['XAF','EUR','USD'],true))$currency='XAF';
            $language=(string)($_POST['language']??'en'); if(!in_array($language,['en','fr'],true))$language='en';
            $theme=(string)($_POST['color_theme']??'ritzy_rose'); if(!array_key_exists($theme,installer_themes()))$theme='ritzy_rose';
            $state['business_name']=$name;$state['currency']=$currency;$state['language']=$language;$state['color_theme']=$theme;
            $_SESSION['install_ui_lang']=$language;$installLang=$language;$state['second_language']=post_bool('second_language');$state['customer_tax_field_enabled']=post_bool('customer_tax_field_enabled');$state['timezone']=trim((string)($_POST['timezone']??'Africa/Douala'))?:'Africa/Douala';go(3);
        }
        if($step===3){
            $mode=$state['business_mode']??'retail';
            if($mode==='retail'){
                $state['barcode']=post_bool('barcode');$state['product_search']=post_bool('product_search');$state['product_pictures']=post_bool('product_pictures');$state['walk_in']=post_bool('walk_in');$state['warehouses']=post_bool('warehouses');$state['expiry']=post_bool('expiry');
                $state['tables']='0';$state['kitchen']='0';$state['bar_station']='0';$state['hookah']='0';$state['takeaway']='0';$state['delivery']='0';
            }else{
                $state['tables']=post_bool('tables');$state['bar_station']=post_bool('bar_station');$state['takeaway']=post_bool('takeaway');$state['delivery']=post_bool('delivery');$state['kitchen']=post_bool('kitchen');$state['hookah']=post_bool('hookah');
                $dest=['none','bar','kitchen','hookah']; foreach(['drinks'=>'bar','food'=>'kitchen','hookah_route'=>'hookah','other'=>'none'] as $rk=>$default){$v=(string)($_POST['route_'.$rk]??$default);$state['route_'.$rk]=in_array($v,$dest,true)?$v:$default;}
                $areas=array_values(array_filter(array_map('trim',preg_split('/\r?\n/',(string)($_POST['areas']??'Main Bar'))?:[])));$state['areas']=$areas?:['Main Bar'];$state['table_count']=max(0,min(200,(int)($_POST['table_count']??20)));$state['default_seats']=max(1,min(30,(int)($_POST['default_seats']??4)));
                $state['warehouses']='1';$state['expiry']='0';$state['barcode']='1';$state['product_search']='1';$state['product_pictures']='1';$state['walk_in']='1';
            } go(4);
        }
        if($step===4){
            foreach(['cash','momo','orange','card','bank','credit'] as $m)$state['pay_'.$m]=post_bool('pay_'.$m);
            $state['pay_layaway']=(($state['business_mode']??'retail')==='retail')?post_bool('pay_layaway'):'0';
            if(($state['pay_cash']??'0')==='0'&&($state['pay_momo']??'0')==='0'&&($state['pay_orange']??'0')==='0'&&($state['pay_card']??'0')==='0'&&($state['pay_bank']??'0')==='0')throw new RuntimeException('Choose at least one payment method.');
            $state['staff_roles']=array_values(array_intersect($_POST['staff_roles']??[],['cashier','storekeeper','manager','customer_care','waiter','bartender','chef','hookah']));go(5);
        }
        if($step===5){
            $dbMode=(string)($_POST['db_mode']??'existing'); if(!in_array($dbMode,['existing','create'],true))$dbMode='existing';
            $dbName=trim((string)($_POST['db_name']??'')); if($dbName==='') throw new RuntimeException('Enter the database name.');
            if($dbMode==='create' && !preg_match('/^[A-Za-z0-9_]+$/',$dbName))throw new RuntimeException('For local/VPS database creation, the database name can only contain letters, numbers and underscores.');
            $state['db_mode']=$dbMode;$state['db_host']=trim((string)($_POST['db_host']??'localhost'))?:'localhost';$state['db_port']=(string)max(1,min(65535,(int)($_POST['db_port']??3306)));$state['db_name']=$dbName;$state['db_user']=trim((string)($_POST['db_user']??''));$state['db_pass']=(string)($_POST['db_pass']??'');$state['sample_data']=post_bool('sample_data');
            if($state['db_user']==='')throw new RuntimeException('Enter the database user. On Hostinger, do not use root; copy the MySQL user from hPanel.');
            if(!can_write_config())throw new RuntimeException('Database credentials are ready to test, but the config folder is not writable. On Hostinger set config permission to 755 or 775 before continuing.');
            try{
                if($dbMode==='create'){
                    $pdo0=db_from_state($state,false);$pdo0->exec('CREATE DATABASE IF NOT EXISTS `'.$dbName.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                }
                $pdo=db_from_state($state,true);$pdo->query('SELECT 1')->fetchColumn();test_database_permissions($pdo);
                $state['db_server_version']=(string)$pdo->query('SELECT VERSION()')->fetchColumn();
                $schema=schema_sql();$expected=schema_table_names($schema);$existing=existing_tables($pdo);
                if(!$existing){$state['db_install_state']='empty';go(6);}
                $unexpected=array_values(array_diff($existing,$expected));
                if($unexpected){throw new RuntimeException('This database already contains tables that do not belong to Smart POS (for example: '.implode(', ',array_slice($unexpected,0,4)).'). Use a new empty database so existing data is not overwritten.');}
                $admins=admin_count($pdo);
                $hasSettings=in_array('settings',$existing,true);
                if($admins>0 && $hasSettings){
                    if(!isset($_POST['reconnect_existing']))throw new RuntimeException('An existing Smart POS installation was found in this database. If this is the installation that previously reached the last setup step, tick “Reconnect existing Smart POS database” and test again.');
                    $state['db_install_state']='existing_smartpos';
                    $state['business_name']=read_database_setting($pdo,'business_name',$state['business_name']??'Smart POS');
                    $state['business_mode']=read_database_setting($pdo,'business_mode',$state['business_mode']??'retail');
                    $state['color_theme']=read_database_setting($pdo,'color_theme',$state['color_theme']??'ritzy_rose');
                    $state['timezone']=read_database_setting($pdo,'timezone',$state['timezone']??'Africa/Douala');go(6);
                }
                if(!isset($_POST['repair_failed_install']))throw new RuntimeException('An incomplete Smart POS installation was found in this database. No active administrator was found. Tick “Repair failed installation” to remove only these incomplete Smart POS tables and restart safely.');
                drop_smartpos_tables($pdo,$expected);$state['db_install_state']='empty';go(6);
            }catch(Throwable $e){throw new RuntimeException(db_friendly_error($e,$state));}
        }
        if($step===6){
            foreach(['db_host','db_port','db_name','db_user','db_pass'] as $k)if(!array_key_exists($k,$state))go(5);
            $pdo=db_from_state($state,true);
            if(($state['db_install_state']??'empty')==='existing_smartpos'){
                $email=mb_strtolower(trim((string)($_POST['admin_email']??'')));$pass=(string)($_POST['admin_password']??'');
                if(!filter_var($email,FILTER_VALIDATE_EMAIL)||$pass==='')throw new RuntimeException('Enter the administrator email and password used for the existing Smart POS installation.');
                $st=$pdo->prepare("SELECT id,password_hash FROM users WHERE email=? AND role='admin' AND is_active=1 LIMIT 1");$st->execute([$email]);$admin=$st->fetch();
                if(!$admin||!password_verify($pass,(string)$admin['password_hash']))throw new RuntimeException('Administrator verification failed. Use the admin email and password that belong to this existing database.');
                set_setting($pdo,'color_theme',read_database_setting($pdo,'color_theme','ritzy_rose'));set_setting($pdo,'app_version',read_database_setting($pdo,'app_version','1.8.3'));write_config_file($state);$state['admin_email']=$email;$state['complete']=true;go(7);
            }
            $name=trim((string)($_POST['admin_name']??''));$email=mb_strtolower(trim((string)($_POST['admin_email']??'')));$pass=(string)($_POST['admin_password']??'');$pass2=(string)($_POST['admin_password2']??'');
            if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Enter a valid administrator name and email.');if(strlen($pass)<8)throw new RuntimeException('Administrator password must be at least 8 characters.');if($pass!==$pass2)throw new RuntimeException('Passwords do not match.');
            $existing=existing_tables($pdo);if($existing)throw new RuntimeException('The selected database is no longer empty. Go back to the database step and test it again before installation.');
            execute_schema($pdo,schema_sql());
            $pdo->beginTransaction();
            try{
                $st=$pdo->prepare('INSERT INTO users(name,email,password_hash,role,language) VALUES(?,?,?,?,?)');$st->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT),'admin',$state['language']??'en']);$adminId=(int)$pdo->lastInsertId();
                $settings=[
                    'business_name'=>$state['business_name']??'Smart POS','business_mode'=>$state['business_mode']??'retail','currency'=>$state['currency']??'XAF','language'=>$state['language']??'en','second_language'=>$state['second_language']??'1','timezone'=>$state['timezone']??'Africa/Douala','interface_mode'=>'simple','color_theme'=>$state['color_theme']??'ritzy_rose',
                    'feature_barcode'=>$state['barcode']??'1','feature_product_search'=>$state['product_search']??'1','feature_product_pictures'=>$state['product_pictures']??'1','feature_walk_in'=>$state['walk_in']??'1','feature_warehouses'=>$state['warehouses']??'0','feature_expiry'=>$state['expiry']??'0','feature_tables'=>$state['tables']??'0','feature_kitchen'=>$state['kitchen']??'0','feature_bar'=>$state['bar_station']??'0','feature_hookah'=>$state['hookah']??'0','feature_takeaway'=>$state['takeaway']??'0','feature_delivery'=>$state['delivery']??'0','feature_customer_care'=>'1','feature_loyalty'=>'1','feature_debts'=>$state['pay_credit']??'0','feature_vouchers'=>(($state['business_mode']??'')==='hospitality'?'1':'0'),'feature_recipes'=>(($state['business_mode']??'')==='hospitality'?'1':'0'),'feature_reservations'=>'0',
                    'payment_cash'=>$state['pay_cash']??'1','payment_momo'=>$state['pay_momo']??'1','payment_orange'=>$state['pay_orange']??'1','payment_card'=>$state['pay_card']??'0','payment_bank'=>$state['pay_bank']??'0','payment_credit'=>$state['pay_credit']??'0','require_shift'=>'1','require_stock_shift'=>'1','customer_tax_field_enabled'=>$state['customer_tax_field_enabled']??'0','allow_debt'=>$state['pay_credit']??'0','allow_layaway'=>$state['pay_layaway']??'1','feature_layaway'=>(($state['business_mode']??'retail')==='retail'&&($state['pay_layaway']??'1')==='1'?'1':'0'),'pos_sounds'=>'1','business_logo'=>'','birthday_reminders'=>'1','birthday_reminder_days'=>'7',
                    'website_enabled'=>'1','website_stock_location_id'=>'0','website_contact_email'=>'','website_contact_phone'=>'','website_contact_address'=>'','website_hero_title'=>'','website_hero_subtitle'=>'','website_hero_rotating_titles'=>'','website_showcase_image_path'=>'','website_latest_title'=>'Watch Our Latest Stories','website_latest_subtitle'=>'Step inside our world with curated looks straight from our team.','website_shop_title'=>'Our Products','website_shop_subtitle'=>'Select your perfect style from the categories or browse our promotional collection.','website_home_product_limit'=>'4','website_product_slider_min_ms'=>'2400','website_product_slider_jitter_ms'=>'800','website_eur_xaf_rate'=>'655.957','website_usd_xaf_rate'=>'550','website_about_title'=>'About Us','website_about_text'=>'','website_about_image_path'=>'','website_boutique_heading'=>'Visit Our Boutique','website_boutique_name'=>'','website_boutique_note'=>'','website_boutique_map_url'=>'','website_social_facebook'=>'','website_social_instagram'=>'','website_social_tiktok'=>'','website_social_whatsapp'=>'','website_social_youtube'=>'','website_social_x'=>'','website_video_enabled'=>'0','website_video_scope'=>'hero','website_video_overlay'=>'58','website_video_brightness'=>'82','website_video_position'=>'center center','website_video_tone'=>'navy','website_video_speed'=>'1','website_video_autoplay'=>'1','website_video_loop'=>'1','website_video_muted'=>'1','table_warning_minutes'=>'10','low_stock_default'=>'10','app_version'=>'1.8.3'
                ];foreach($settings as $k=>$v)set_setting($pdo,$k,(string)$v);
                $walkIn=$pdo->prepare('INSERT INTO customers(name,notes,is_active) VALUES(?,?,1)');$walkIn->execute(['Walk-in Customer','System customer used for anonymous / walk-in POS sales.']);$walkInId=(int)$pdo->lastInsertId();set_setting($pdo,'walk_in_customer_id',(string)$walkInId);set_setting($pdo,'default_customer_id',(string)$walkInId);
                $accountNames=['cash'=>'Cash Drawer','momo'=>'MTN Mobile Money','orange'=>'Orange Money','card'=>'Card Receipts','bank'=>'Bank Account'];$as=$pdo->prepare('INSERT INTO accounts(name,payment_method,opening_balance,is_default,is_active) VALUES(?,?,0,1,1)');foreach($accountNames as $method=>$accountName){if(($state['pay_'.$method]??'0')==='1')$as->execute([$accountName,$method]);}
                $pdo->exec("INSERT INTO stock_locations(name,location_type,is_default) VALUES ('Main Store','store',1)");$mainStore=(int)$pdo->lastInsertId();set_setting($pdo,'website_stock_location_id',(string)$mainStore);
                if(($state['business_mode']??'')==='retail')$pdo->exec("INSERT INTO stock_locations(name,location_type,is_default) VALUES ('Shop Floor','shop',0)");$mainBar=null;
                if(($state['business_mode']??'')==='hospitality'){$pdo->exec("INSERT INTO stock_locations(name,location_type,is_default) VALUES ('Main Bar','bar',0)");$mainBar=(int)$pdo->lastInsertId();if(($state['kitchen']??'0')==='1')$pdo->exec("INSERT INTO stock_locations(name,location_type,is_default) VALUES ('Kitchen','kitchen',0)");}
                $categories=(($state['business_mode']??'')==='retail')?[['Groceries','Produits alimentaires','retail','none'],['Drinks','Boissons','both','none'],['Household','Maison','retail','none']]:[['Drinks','Boissons','hospitality',$state['route_drinks']??'bar'],['Food','Repas','hospitality',$state['route_food']??'kitchen'],['Hookah','Chicha','hospitality',$state['route_hookah_route']??'hookah'],['Other','Autre','both',$state['route_other']??'none']];
                $catIds=[];$cs=$pdo->prepare('INSERT INTO categories(name,name_fr,business_scope,destination,sort_order) VALUES(?,?,?,?,?)');foreach($categories as $i=>$c){if($c[0]==='Hookah'&&($state['hookah']??'0')!=='1')continue;$cs->execute([$c[0],$c[1],$c[2],$c[3],$i]);$catIds[$c[0]]=(int)$pdo->lastInsertId();}
                if(($state['tables']??'0')==='1'){$areas=$state['areas']??['Main Bar'];$count=(int)($state['table_count']??20);$seats=(int)($state['default_seats']??4);$ts=$pdo->prepare('INSERT INTO pos_tables(name,area,seats) VALUES(?,?,?)');for($i=1;$i<=$count;$i++){$area=$areas[($i-1)%count($areas)];$ts->execute(['T'.$i,$area,$seats]);}}
                if(($state['sample_data']??'0')==='1'){$ps=$pdo->prepare('INSERT INTO products(category_id,sku,barcode,name,name_fr,item_type,unit,sale_price,cost_price,track_stock,low_stock_threshold) VALUES(?,?,?,?,?,?,?,?,?,?,?)');$samples=(($state['business_mode']??'')==='retail')?[[$catIds['Groceries']??null,'RICE5','1000001','Rice 5kg','Riz 5kg','retail','bag',12000,9500,1,5],[$catIds['Groceries']??null,'OIL1','1000002','Cooking Oil','Huile','retail','bottle',2500,1900,1,10],[$catIds['Drinks']??null,'WATER','1000003','Water','Eau','retail','bottle',500,300,1,20]]:[[$catIds['Drinks']??null,'BEER','2000001','Beer','Bière','menu','bottle',1500,900,1,24],[$catIds['Drinks']??null,'GUINNESS','2000002','Guinness','Guinness','menu','bottle',1800,1100,1,18],[$catIds['Food']??null,'FRICE','2000003','Fried Rice','Riz sauté','menu','plate',4000,1800,0,0]];foreach($samples as $p){$ps->execute($p);$pid=(int)$pdo->lastInsertId();if($p[9]){$st=$pdo->prepare('INSERT INTO product_stock(product_id,location_id,qty) VALUES(?,?,?)');$st->execute([$pid,$mainStore,100]);if(($state['business_mode']??'')==='hospitality'&&$mainBar&&($catIds['Drinks']??0)===$p[0])$st->execute([$pid,$mainBar,48]);}}}
                $pdo->commit();write_config_file($state);$state['admin_email']=$email;$state['complete']=true;go(7);
            }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        }
    }catch(Throwable $e){$error=db_friendly_error($e,$state);}
}

$mode=$state['business_mode']??'retail';$installLang=(string)($_SESSION['install_ui_lang']??($state['language']??$installLang));if(!in_array($installLang,['en','fr'],true))$installLang='en';$progress=(int)round((($step-1)/6)*100);$serverReady=['pdo'=>extension_loaded('pdo_mysql'),'config'=>can_write_config(),'storage'=>can_write_storage()];
ob_start();
?><!doctype html>
<html lang="<?=h($installLang)?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="icon" type="image/png" sizes="32x32" href="assets/icons/favicon-32.png"><link rel="shortcut icon" href="assets/icons/favicon.ico"><link rel="apple-touch-icon" sizes="180x180" href="assets/icons/apple-touch-icon.png"><title>Install Smart POS</title>
<style>
:root{--ink:#172033;--muted:#667085;--line:#e5e9f1;--brand:#315ef8;--brand2:#7c4dff;--soft:#f5f7fc;--danger:#b42318;--good:#087f5b;--shadow:0 20px 60px rgba(22,32,51,.12)}*{box-sizing:border-box}body{margin:0;font:16px/1.45 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;color:var(--ink);background:radial-gradient(circle at 80% 10%,rgba(124,77,255,.10),transparent 28%),linear-gradient(145deg,#f4f7ff,#fff 52%,#fff5fa);min-height:100vh}.shell{max-width:900px;margin:0 auto;padding:28px 18px 60px}.install-top{display:flex;justify-content:space-between;align-items:center;gap:12px}.brand{font-weight:950;letter-spacing:-.04em;font-size:27px;background:linear-gradient(90deg,var(--brand),var(--brand2));-webkit-background-clip:text;background-clip:text;color:transparent}.install-lang{display:flex;gap:5px;background:#fff;border:1px solid var(--line);border-radius:10px;padding:3px}.install-lang a{padding:6px 9px;border-radius:7px;text-decoration:none;color:var(--muted);font-weight:800;font-size:13px}.install-lang a.active{background:var(--brand);color:#fff}.card{background:#fff;border:1px solid var(--line);border-radius:24px;box-shadow:var(--shadow);padding:28px;margin-top:18px}.progress{height:7px;background:#edf0f7;border-radius:99px;overflow:hidden;margin:18px 0}.progress span{display:block;height:100%;background:linear-gradient(90deg,var(--brand),var(--brand2));width:<?=$progress?>%}.step{font-size:13px;font-weight:850;color:var(--brand);text-transform:uppercase;letter-spacing:.08em}h1{font-size:clamp(28px,5vw,42px);line-height:1.05;margin:8px 0 10px}p{color:var(--muted)}.choices{display:grid;grid-template-columns:repeat(2,1fr);gap:14px;margin:24px 0}.choice{border:2px solid var(--line);border-radius:18px;padding:20px;cursor:pointer;display:block;position:relative}.choice:has(input:checked){border-color:var(--brand);background:#f3f6ff;box-shadow:0 0 0 3px rgba(49,94,248,.08)}.choice input{position:absolute;opacity:0}.choice strong{display:block;font-size:18px;margin-bottom:6px}.field{margin:15px 0}.field label{display:block;font-weight:800;margin-bottom:7px}.field small{display:block;color:var(--muted);margin-top:5px}.input,select,textarea{width:100%;min-height:52px;border:1px solid #cbd3e2;border-radius:12px;padding:12px 14px;font:inherit;background:#fff}textarea{min-height:110px}.check{display:flex;align-items:flex-start;gap:10px;padding:10px 0}.check input{width:22px;height:22px;accent-color:var(--brand);flex:0 0 auto}.check small{display:block;color:var(--muted)}.grid2{display:grid;grid-template-columns:1fr 1fr;gap:14px}.btn{display:inline-flex;align-items:center;justify-content:center;min-height:54px;padding:0 22px;border:0;border-radius:14px;font-weight:900;font-size:16px;text-decoration:none;cursor:pointer}.btn-primary{background:linear-gradient(135deg,var(--brand),var(--brand2));color:#fff;box-shadow:0 10px 25px rgba(49,94,248,.18)}.btn-secondary{background:var(--soft);color:var(--ink)}.actions{display:flex;gap:10px;justify-content:space-between;margin-top:24px}.error{padding:13px 15px;border-radius:12px;background:#fff1f0;color:var(--danger);border:1px solid #f4c7c3;margin:15px 0;font-weight:650}.summary{background:var(--soft);border-radius:16px;padding:18px}.summary div{display:flex;justify-content:space-between;gap:15px;padding:7px 0;border-bottom:1px solid #e2e6ef}.summary div:last-child{border-bottom:0}.ready{text-align:center;padding:20px 0}.tick{width:72px;height:72px;border-radius:50%;display:grid;place-items:center;background:#e9fff6;color:var(--good);margin:0 auto 16px}.mobile-phase-nav{display:none}.routing-row{display:grid;grid-template-columns:1fr minmax(180px,.7fr);gap:12px;align-items:center;padding:12px 0;border-bottom:1px solid #e6eaf2}.mini-step{font-size:13px;font-weight:900;color:var(--brand);text-transform:uppercase;letter-spacing:.06em;margin-bottom:8px}.install-credit{text-align:center;color:var(--muted);font-size:12px;line-height:1.5;margin:18px 0 0}.install-credit strong{color:var(--ink)}.readiness{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:18px 0}.ready-item{padding:10px 12px;border-radius:12px;background:#f7f9fc;border:1px solid var(--line);font-size:13px;font-weight:750}.ready-item.ok{background:#effaf5;border-color:#bfe8d4;color:#0b6b49}.ready-item.bad{background:#fff2f1;border-color:#f1c8c5;color:#9f2720}.hostinger-note{background:#eff4ff;border:1px solid #cedcff;border-radius:15px;padding:14px;margin:14px 0}.hostinger-note strong{color:#2347b9}.hostinger-note ol{margin:8px 0 0;padding-left:20px;color:#52617b}.advanced-recovery{margin-top:12px;border:1px dashed #cfd6e4;border-radius:12px;padding:10px 13px}.advanced-recovery summary{cursor:pointer;font-weight:850}.theme-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:12px 0}.theme-option{position:relative;border:2px solid var(--line);border-radius:15px;padding:10px;cursor:pointer;background:#fff}.theme-option:has(input:checked){border-color:var(--brand);box-shadow:0 0 0 3px rgba(49,94,248,.08)}.theme-option input{position:absolute;opacity:0}.swatches{height:42px;display:grid;grid-template-columns:repeat(4,1fr);gap:5px;padding:6px;border-radius:10px;background:var(--ts);margin-bottom:8px}.swatches i{display:block;border-radius:6px}.theme-option strong{font-size:13px}.theme-option small{display:block;font-size:11px;color:var(--muted);line-height:1.25;margin-top:2px}@media(max-width:700px){.shell{padding:14px 12px 40px}.card{border-radius:18px;padding:20px}.choices,.grid2,.routing-row{grid-template-columns:1fr}.actions{position:sticky;bottom:8px;background:#fff;padding-top:10px}.btn{width:100%}.has-mobile-phases .mobile-phase{display:none}.has-mobile-phases .mobile-phase.is-active{display:block}.has-mobile-phases .mobile-phase-nav{display:flex;gap:10px;margin-top:18px}.has-mobile-phases .desktop-actions{display:none}.readiness{grid-template-columns:1fr}.theme-grid{grid-template-columns:repeat(2,1fr)}}
</style></head><body><div class="shell"><div class="install-top"><div class="brand">Smart POS</div><div class="install-lang" aria-label="Language"><a class="<?=$installLang==='en'?'active':''?>" href="install.php?step=<?=$step?>&lang=en">EN</a><a class="<?=$installLang==='fr'?'active':''?>" href="install.php?step=<?=$step?>&lang=fr">FR</a></div></div><div class="progress"><span></span></div><div class="card"><div class="step">Step <?=$step?> of 7</div><?php if($error):?><div class="error"><?=h($error)?></div><?php endif;?>
<?php if($step===1):?>
<h1>Let's set up your business.</h1><p>One Smart POS. Different business modes. Same simple experience.</p><div class="readiness"><div class="ready-item <?=$serverReady['pdo']?'ok':'bad'?>"><?=$serverReady['pdo']?'✓':'×'?> PDO MySQL</div><div class="ready-item <?=$serverReady['config']?'ok':'bad'?>"><?=$serverReady['config']?'✓':'×'?> Config writable</div><div class="ready-item <?=$serverReady['storage']?'ok':'bad'?>"><?=$serverReady['storage']?'✓':'×'?> Storage writable</div></div><form method="post"><div class="choices"><label class="choice"><input type="radio" name="business_mode" value="retail" <?=$mode==='retail'?'checked':''?>><strong>SHOP / SUPERMARKET</strong><span>Customers bring products and pay at checkout.</span></label><label class="choice"><input type="radio" name="business_mode" value="hospitality" <?=$mode==='hospitality'?'checked':''?>><strong>BAR / RESTAURANT</strong><span>Customers order from tables, the bar or the online menu.</span></label></div><div class="actions"><span></span><button class="btn btn-primary">NEXT</button></div></form>
<?php elseif($step===2):?>
<h1>Tell us about your business</h1><form method="post" class="has-mobile-phases"><div class="mobile-phase is-active"><div class="mini-step">Business · 1 of 4</div><div class="field"><label>What is your business called?</label><input class="input" name="business_name" value="<?=h($state['business_name']??'')?>" required></div><div class="mobile-phase-nav"><a class="btn btn-secondary" href="install.php?step=1">BACK</a><button type="button" class="btn btn-primary phase-next">CONTINUE</button></div></div><div class="mobile-phase"><div class="mini-step">Business · 2 of 4</div><div class="field"><label>Choose your currency</label><select name="currency"><?php foreach(['XAF','EUR','USD'] as $c):?><option <?=($state['currency']??'XAF')===$c?'selected':''?>><?=h($c)?></option><?php endforeach;?></select></div><div class="mobile-phase-nav"><button type="button" class="btn btn-secondary phase-back">BACK</button><button type="button" class="btn btn-primary phase-next">CONTINUE</button></div></div><div class="mobile-phase"><div class="mini-step">Language · 3 of 4</div><div class="field"><label>Choose your language</label><select name="language"><option value="en" <?=($state['language']??'en')==='en'?'selected':''?>>English</option><option value="fr" <?=($state['language']??'')==='fr'?'selected':''?>>Français</option></select></div><label class="check"><input type="checkbox" name="second_language" <?=($state['second_language']??'1')==='1'?'checked':''?>><span>Enable second language (English / Français)</span></label><label class="check"><input type="checkbox" name="customer_tax_field_enabled" <?=($state['customer_tax_field_enabled']??'0')==='1'?'checked':''?>><span>Show customer Tax / VAT number field <small>Optional. Town and quarter are always available.</small></span></label><div class="field"><label>Timezone</label><input class="input" name="timezone" value="<?=h($state['timezone']??'Africa/Douala')?>"></div><div class="mobile-phase-nav"><button type="button" class="btn btn-secondary phase-back">BACK</button><button type="button" class="btn btn-primary phase-next">CONTINUE</button></div></div><div class="mobile-phase"><div class="mini-step">Appearance · 4 of 4</div><h3>Choose a color theme</h3><p>These modern themes apply to both the POS and your public website.</p><div class="theme-grid"><?php foreach(installer_themes() as $key=>$th):?><label class="theme-option"><input type="radio" name="color_theme" value="<?=h($key)?>" <?=($state['color_theme']??'ritzy_rose')===$key?'checked':''?>><span class="swatches" style="--ts:<?=h($th[5])?>"><i style="background:<?=h($th[2])?>"></i><i style="background:<?=h($th[3])?>"></i><i style="background:<?=h($th[4])?>"></i><i style="background:#fff;border:1px solid #ddd"></i></span><strong><?=h($th[0])?></strong><small><?=h($th[1])?></small></label><?php endforeach;?></div><div class="mobile-phase-nav"><button type="button" class="btn btn-secondary phase-back">BACK</button><button class="btn btn-primary">NEXT</button></div></div><div class="actions desktop-actions"><a class="btn btn-secondary" href="install.php?step=1">BACK</a><button class="btn btn-primary">NEXT</button></div></form>
<?php elseif($step===3 && $mode==='retail'):?>
<h1>How do you sell?</h1><form method="post"><label class="check"><input type="checkbox" name="barcode" checked><span>Barcode scanner</span></label><label class="check"><input type="checkbox" name="product_search" checked><span>Product search</span></label><label class="check"><input type="checkbox" name="product_pictures" checked><span>Product pictures</span></label><label class="check"><input type="checkbox" name="walk_in" checked><span>Walk-in customers</span></label><label class="check"><input type="checkbox" name="warehouses"><span>More than one stock place</span></label><label class="check"><input type="checkbox" name="expiry"><span>Track expiry dates</span></label><div class="actions"><a class="btn btn-secondary" href="install.php?step=2">BACK</a><button class="btn btn-primary">NEXT</button></div></form>
<?php elseif($step===3):?>
<h1>How do you serve customers?</h1><form method="post" class="has-mobile-phases"><div class="mobile-phase is-active"><div class="mini-step">Service · 1 of 3</div><label class="check"><input type="checkbox" name="tables" checked><span>Tables</span></label><label class="check"><input type="checkbox" name="bar_station" checked><span>Bar Counter</span></label><label class="check"><input type="checkbox" name="takeaway"><span>Takeaway</span></label><label class="check"><input type="checkbox" name="delivery"><span>Delivery</span></label><label class="check"><input type="checkbox" name="kitchen" checked><span>Kitchen</span></label><label class="check"><input type="checkbox" name="hookah"><span>Hookah / Shisha</span></label><div class="mobile-phase-nav"><a class="btn btn-secondary" href="install.php?step=2">BACK</a><button type="button" class="btn btn-primary phase-next">CONTINUE</button></div></div><div class="mobile-phase"><div class="mini-step">Tables · 2 of 3</div><div class="grid2"><div class="field"><label>How many tables?</label><input class="input" type="number" min="0" max="200" name="table_count" value="<?=h($state['table_count']??20)?>"></div><div class="field"><label>Default seats</label><input class="input" type="number" min="1" max="30" name="default_seats" value="<?=h($state['default_seats']??4)?>"></div></div><div class="field"><label>Serving areas · one per line</label><textarea name="areas"><?=h(isset($state['areas'])?implode("\n",$state['areas']):"Main Bar\nVIP\nTerrace")?></textarea></div><p>Tables are created automatically as T1, T2, T3… You can rename them later.</p><div class="mobile-phase-nav"><button type="button" class="btn btn-secondary phase-back">BACK</button><button type="button" class="btn btn-primary phase-next">CONTINUE</button></div></div><div class="mobile-phase"><div class="mini-step">Order routing · 3 of 3</div><p>Where should orders go? Smart POS remembers this so staff do not choose every time.</p><div class="routing-row"><strong>Drinks</strong><select name="route_drinks"><option value="bar" selected>Bar</option><option value="none">No preparation</option><option value="kitchen">Kitchen</option></select></div><div class="routing-row"><strong>Food</strong><select name="route_food"><option value="kitchen" selected>Kitchen</option><option value="bar">Bar</option><option value="none">No preparation</option></select></div><div class="routing-row"><strong>Hookah</strong><select name="route_hookah_route"><option value="hookah" selected>Hookah Station</option><option value="bar">Bar</option><option value="none">No preparation</option></select></div><div class="routing-row"><strong>Other</strong><select name="route_other"><option value="none" selected>No preparation needed</option><option value="bar">Bar</option><option value="kitchen">Kitchen</option></select></div><div class="mobile-phase-nav"><button type="button" class="btn btn-secondary phase-back">BACK</button><button class="btn btn-primary">NEXT</button></div></div><div class="actions desktop-actions"><a class="btn btn-secondary" href="install.php?step=2">BACK</a><button class="btn btn-primary">NEXT</button></div></form>
<?php elseif($step===4):?>
<h1>Payments and staff</h1><p>Choose only what you use. More can be enabled later.</p><form method="post" class="has-mobile-phases"><div class="mobile-phase is-active"><div class="mini-step">Payments · 1 of 2</div><h3>Which payments do you accept?</h3><?php foreach(['cash'=>'Cash','momo'=>'MTN Mobile Money','orange'=>'Orange Money','card'=>'Card','bank'=>'Bank Transfer','credit'=>'Pay Later / Credit'] as $k=>$label):?><label class="check"><input type="checkbox" name="pay_<?=h($k)?>" <?=in_array($k,['cash','momo','orange'],true)?'checked':''?>><span><?=h($label)?></span></label><?php endforeach;?><?php if($mode==='retail'):?><label class="check"><input type="checkbox" name="pay_layaway" checked><span>Layaway Payment — Pay Small Small &amp; Collect Later <small>Registered customer only; products stay in the shop until fully paid.</small></span></label><?php endif;?><div class="mobile-phase-nav"><a class="btn btn-secondary" href="install.php?step=3">BACK</a><button type="button" class="btn btn-primary phase-next">CONTINUE</button></div></div><div class="mobile-phase"><div class="mini-step">Staff · 2 of 2</div><h3>Who works here?</h3><?php $roles=$mode==='retail'?['cashier'=>'Cashier','storekeeper'=>'Storekeeper','manager'=>'Manager','customer_care'=>'Customer Care']:['waiter'=>'Waiter','cashier'=>'Cashier','bartender'=>'Bartender','chef'=>'Chef','hookah'=>'Hookah Attendant','manager'=>'Manager'];foreach($roles as $v=>$label):?><label class="check"><input type="checkbox" name="staff_roles[]" value="<?=h($v)?>" <?=in_array($v,['cashier','manager','waiter','bartender','chef'],true)?'checked':''?>><span><?=h($label)?></span></label><?php endforeach;?><p>You can add staff later.</p><div class="mobile-phase-nav"><button type="button" class="btn btn-secondary phase-back">BACK</button><button class="btn btn-primary">NEXT</button></div></div><div class="actions desktop-actions"><a class="btn btn-secondary" href="install.php?step=3">BACK</a><button class="btn btn-primary">NEXT</button></div></form>
<?php elseif($step===5):?>
<h1>Connect the database</h1><p>Choose the option that matches where Smart POS is installed.</p><form method="post"><div class="choices"><label class="choice"><input type="radio" name="db_mode" value="existing" <?=($state['db_mode']??'existing')==='existing'?'checked':''?>><strong>HOSTINGER / SHARED HOSTING</strong><span>Use a MySQL database you already created in your hosting control panel. Recommended for Hostinger, cPanel and Plesk.</span></label><label class="choice"><input type="radio" name="db_mode" value="create" <?=($state['db_mode']??'')==='create'?'checked':''?>><strong>LOCAL COMPUTER / VPS</strong><span>Smart POS may create the database if this MySQL user has CREATE DATABASE permission.</span></label></div><div class="hostinger-note"><strong>Hostinger setup</strong><ol><li>In hPanel create a MySQL database and a MySQL user first.</li><li>Copy the full database name and user exactly, including the Hostinger prefix.</li><li>Make sure that user is assigned to the database with all privileges.</li><li>Use the database Host shown in hPanel (commonly <b>localhost</b>) and port <b>3306</b>.</li></ol></div><div class="grid2"><div class="field"><label>Database Host</label><input class="input" name="db_host" value="<?=h($state['db_host']??'localhost')?>"><small>Hostinger: use the MySQL host shown in hPanel, not your website URL.</small></div><div class="field"><label>Port</label><input class="input" type="number" min="1" max="65535" name="db_port" value="<?=h($state['db_port']??'3306')?>"></div></div><div class="field"><label>Database name</label><input class="input" name="db_name" value="<?=h($state['db_name']??'')?>" placeholder="e.g. u123456789_smartpos"><small>On Hostinger the database is already created. Enter its full prefixed name.</small></div><div class="grid2"><div class="field"><label>Database user</label><input class="input" name="db_user" value="<?=h($state['db_user']??'')?>" placeholder="e.g. u123456789_posuser"><small>Do not use root on shared hosting.</small></div><div class="field"><label>Database password</label><input class="input" type="password" name="db_pass" value=""></div></div><label class="check"><input type="checkbox" name="sample_data" <?=($state['sample_data']??'0')==='1'?'checked':''?>><span>Add a few sample products so I can test immediately</span></label><details class="advanced-recovery"><summary>Installation recovery options</summary><label class="check"><input type="checkbox" name="reconnect_existing"><span>Reconnect existing Smart POS database <small>Use this if setup previously reached the final step but config/config.php was not saved.</small></span></label><label class="check"><input type="checkbox" name="repair_failed_install"><span>Repair failed installation <small>Only incomplete Smart POS tables with no administrator are removed. Unrelated databases are never erased.</small></span></label></details><div class="actions"><a class="btn btn-secondary" href="install.php?step=4">BACK</a><button class="btn btn-primary">TEST DATABASE &amp; CONTINUE</button></div></form>
<?php elseif($step===6):?>
<?php if(($state['db_install_state']??'empty')==='existing_smartpos'):?><h1>Reconnect this Smart POS</h1><p>The database connection works and an existing Smart POS installation was detected. Verify the administrator account so this copy can safely reconnect to it.</p><form method="post"><div class="field"><label>Administrator email</label><input class="input" type="email" name="admin_email" required></div><div class="field"><label>Administrator password</label><input class="input" type="password" name="admin_password" required></div><div class="summary"><div><span>Database</span><strong><?=h($state['db_name']??'')?></strong></div><div><span>Server</span><strong><?=h($state['db_server_version']??'Connected')?></strong></div><div><span>Business</span><strong><?=h($state['business_name']??'Smart POS')?></strong></div></div><div class="actions"><a class="btn btn-secondary" href="install.php?step=5">BACK</a><button class="btn btn-primary">VERIFY &amp; RECONNECT</button></div></form><?php else:?><h1>Create the administrator</h1><p>Database connection tested successfully<?=isset($state['db_server_version'])?' · MySQL '.h($state['db_server_version']):''?>.</p><form method="post"><div class="field"><label>Your name</label><input class="input" name="admin_name" required></div><div class="field"><label>Email</label><input class="input" type="email" name="admin_email" required></div><div class="grid2"><div class="field"><label>Password</label><input class="input" type="password" name="admin_password" minlength="8" required></div><div class="field"><label>Confirm password</label><input class="input" type="password" name="admin_password2" minlength="8" required></div></div><div class="summary"><div><span>Business</span><strong><?=h($state['business_name']??'')?></strong></div><div><span>Mode</span><strong><?=$mode==='retail'?'SHOP / SUPERMARKET':'BAR / RESTAURANT'?></strong></div><div><span>Database</span><strong><?=h($state['db_name']??'')?></strong></div><div><span>Connection</span><strong>TEST PASSED</strong></div></div><div class="actions"><a class="btn btn-secondary" href="install.php?step=5">BACK</a><button class="btn btn-primary">INSTALL SMART POS</button></div></form><?php endif;?>
<?php else:?>
<div class="ready"><div class="tick"><svg viewBox="0 0 24 24" width="38" height="38" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg></div><h1>Smart POS is ready.</h1><p><?=h($state['business_name']??'Smart POS')?> · <?=$mode==='retail'?'SHOP / SUPERMARKET':'BAR / RESTAURANT'?></p><div class="summary"><div><span>Database</span><strong>Connected</strong></div><div><span>Theme</span><strong><?=h(installer_themes()[$state['color_theme']??'ritzy_rose'][0]??'Ritzy Rose')?></strong></div><div><span>Website</span><strong>Enabled</strong></div><div><span>Task-first interface</span><strong>Enabled</strong></div></div><p>Open the public website first. All POS staff use Login from the website.</p><a class="btn btn-primary" href="index.php">OPEN WEBSITE</a></div>
<?php endif;?></div><div class="install-credit"><div>© <?=h(date('Y'))?> Smart POS. <?=$installLang==='fr'?'Tous droits réservés.':'All rights reserved.'?></div><div><?=$installLang==='fr'?'Développé par':'Developed by'?> <strong>Abongkeyung Landea Fungeh</strong></div></div></div><script>(function(){document.querySelectorAll('.has-mobile-phases').forEach(function(form){var phases=[].slice.call(form.querySelectorAll('.mobile-phase'));if(!phases.length)return;var i=0;function show(n){i=Math.max(0,Math.min(phases.length-1,n));phases.forEach(function(p,j){p.classList.toggle('is-active',j===i)});window.scrollTo({top:0,behavior:'smooth'});}form.querySelectorAll('.phase-next').forEach(function(b){b.addEventListener('click',function(){var current=phases[i];var required=[].slice.call(current.querySelectorAll('[required]'));if(required.some(function(el){return !el.reportValidity();}))return;show(i+1);});});form.querySelectorAll('.phase-back').forEach(function(b){b.addEventListener('click',function(){show(i-1);});});});})();</script></body></html><?php $installHtml=(string)ob_get_clean();echo smartpos_translate_html($installHtml,$installLang);?>
