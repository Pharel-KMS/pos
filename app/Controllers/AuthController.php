<?php
namespace SmartPOS\Controllers;
use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;
use SmartPOS\Core\CSRF;
use SmartPOS\Core\Session;

final class AuthController extends Controller
{
    public function loginForm(): void
    {
        if (Auth::check()) redirect(url('/dashboard'));
        site_render('site/login', ['title'=>site_t('staff_title')]);
    }
    public function login(): void
    {
        CSRF::check();
        if (Auth::login((string)($_POST['email'] ?? ''), (string)($_POST['password'] ?? ''))) redirect(url('/dashboard'));
        Session::flash('error', 'Email or password is not correct.');
        redirect(url('/login'));
    }
    public function logout(): void { Auth::logout(); redirect(site_url('/')); }
    public function language(): void
    {
        $this->requireLogin(); $this->csrf();
        $lang=$_POST['language'] ?? 'en'; if(!in_array($lang,['en','fr'],true)) $lang='en';
        $this->db->query('UPDATE users SET language=? WHERE id=?',[$lang,Auth::id()]); Auth::refresh();
        redirect($_SERVER['HTTP_REFERER'] ?? url('/dashboard'));
    }
}
