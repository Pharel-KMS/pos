<?php
namespace SmartPOS\Core;

final class CSRF
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['_csrf'];
    }
    public static function field(): string { return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">'; }
    public static function check(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') return;
        $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!$token || empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], (string)$token)) {
            if (is_ajax()) json_response(['ok' => false, 'message' => 'Your session changed. Please try again.'], 419);
            Session::flash('error', 'Your session changed. Please try again.');
            redirect($_SERVER['HTTP_REFERER'] ?? url('/dashboard'));
        }
    }
}
