<?php
namespace SmartPOS\Controllers;
use SmartPOS\Core\Controller;
use SmartPOS\Core\Auth;
final class SettingsController extends Controller
{
    public function index(): void { $this->requireRole('admin'); render('settings/index',['title'=>'Settings']); }
    public function save(): void
    {
        $this->requireRole('admin'); $this->csrf();
        $theme=(string)($_POST['color_theme'] ?? color_theme());
        if(!array_key_exists($theme, smartpos_themes())) $theme='ritzy_rose';
        $_POST['color_theme']=$theme;
        $textKeys=['business_name','business_mode','currency','language','second_language','interface_mode','color_theme'];
        $boolKeys=['pos_sounds','require_shift','require_stock_shift','allow_debt','allow_layaway','birthday_reminders','customer_tax_field_enabled','payment_cash','payment_momo','payment_orange','payment_card','payment_bank','payment_credit','feature_layaway','feature_tables','feature_kitchen','feature_bar','feature_hookah','feature_reservations','feature_takeaway','feature_delivery','feature_customer_care','feature_loyalty','feature_debts','feature_vouchers','feature_recipes','feature_expiry','feature_warehouses'];
        foreach($textKeys as $key){ $value=(string)($_POST[$key] ?? setting($key,'')); $this->db->query('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',[$key,$value]); }
        foreach($boolKeys as $key){ $value=isset($_POST[$key])?'1':'0'; $this->db->query('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',[$key,$value]); }
        $birthdayDays=max(0,min(60,(int)($_POST['birthday_reminder_days'] ?? birthday_reminder_days())));
        $this->db->query('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',['birthday_reminder_days',(string)$birthdayDays]);

        // Business logo: safe raster formats only. Keep the stored value relative to storage/uploads.
        $currentLogo=trim((string)setting('business_logo',''));
        $newLogo=$currentLogo;
        if(isset($_POST['remove_business_logo'])){
            $newLogo='';
            if($currentLogo!=='' && str_starts_with($currentLogo,'branding/')){
                $oldFile=BASE_PATH.'/storage/uploads/'.$currentLogo;
                if(is_file($oldFile)) @unlink($oldFile);
            }
        }
        if(!empty($_FILES['business_logo']['tmp_name']) && is_uploaded_file($_FILES['business_logo']['tmp_name'])){
            if((int)($_FILES['business_logo']['size'] ?? 0)>4*1024*1024) throw new \RuntimeException('Company logo is too large. Maximum 4 MB.');
            $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($_FILES['business_logo']['tmp_name']);
            $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime] ?? null;
            if(!$ext) throw new \RuntimeException('Use a JPG, PNG or WEBP company logo.');
            $dir=BASE_PATH.'/storage/uploads/branding'; if(!is_dir($dir) && !mkdir($dir,0775,true) && !is_dir($dir)) throw new \RuntimeException('Could not create the branding upload folder.');
            $file='company_logo_'.date('YmdHis').'_'.bin2hex(random_bytes(4)).'.'.$ext;
            if(!move_uploaded_file($_FILES['business_logo']['tmp_name'],$dir.'/'.$file)) throw new \RuntimeException('Could not save the company logo.');
            if($currentLogo!=='' && $currentLogo!==$newLogo && str_starts_with($currentLogo,'branding/')){ $oldFile=BASE_PATH.'/storage/uploads/'.$currentLogo; if(is_file($oldFile)) @unlink($oldFile); }
            if($currentLogo!=='' && str_starts_with($currentLogo,'branding/')){ $oldFile=BASE_PATH.'/storage/uploads/'.$currentLogo; if(is_file($oldFile) && basename($oldFile)!==$file) @unlink($oldFile); }
            $newLogo='branding/'.$file;
        }
        $this->db->query('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',['business_logo',$newLogo]);

        // When the administrator changes the business language, change the current
        // administrator account too so the interface switches immediately. Other
        // staff retain their own EN/FR profile preference and can change it anytime.
        $lang=in_array((string)($_POST['language']??''),['en','fr'],true)?(string)$_POST['language']:'en';
        $this->db->query('UPDATE users SET language=? WHERE id=?',[$lang,Auth::id()]); Auth::refresh();
        flash('success','Settings saved.'); redirect(url('/settings'));
    }
}
