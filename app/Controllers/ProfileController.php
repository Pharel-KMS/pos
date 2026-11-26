<?php
namespace SmartPOS\Controllers;
use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;

final class ProfileController extends Controller
{
    public function index(): void { $this->requireLogin(); render('profile/index',['title'=>'My Profile','user'=>$this->db->row('SELECT id,name,email,phone,role,language,last_login_at,created_at FROM users WHERE id=?',[Auth::id()])]); }
    public function save(): void
    {
        $this->requireLogin(); $this->csrf(); $name=trim((string)($_POST['name']??'')); $email=mb_strtolower(trim((string)($_POST['email']??'')));
        if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new \RuntimeException('Enter a valid name and email.');
        $exists=$this->db->value('SELECT id FROM users WHERE email=? AND id<>?',[$email,Auth::id()]); if($exists) throw new \RuntimeException('That email is already used.');
        $data=['name'=>$name,'email'=>$email,'phone'=>trim((string)($_POST['phone']??''))?:null,'language'=>in_array($_POST['language']??'', ['en','fr'],true)?$_POST['language']:'en'];
        if(!empty($_POST['password'])){ if(strlen((string)$_POST['password'])<6) throw new \RuntimeException('Password must be at least 6 characters.'); $data['password_hash']=password_hash((string)$_POST['password'],PASSWORD_DEFAULT); }
        $this->db->update('users',$data,'id=:id',['id'=>Auth::id()]); audit('profile_update','user',Auth::id()); Auth::refresh(); flash('success','Profile updated.'); redirect(url('/profile'));
    }
}
