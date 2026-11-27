<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

if (session_status() === PHP_SESSION_NONE) {
    $sessionDir = BASE_PATH . '/storage/sessions';
    if (!is_dir($sessionDir)) { @mkdir($sessionDir, 0777, true); }
    ini_set('session.save_path', $sessionDir);
    session_start();
}

spl_autoload_register(function (string $class): void {
    $prefix = 'SmartPOS\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require BASE_PATH . '/app/Helpers/functions.php';

set_exception_handler(function (Throwable $e): void {
    @file_put_contents(BASE_PATH . '/storage/logs/app.log', '[' . date('c') . '] ' . $e . PHP_EOL, FILE_APPEND);

    $status = 500;
    $message = 'Something went wrong. Your work has been kept where possible.';
    if ($e instanceof RuntimeException) {
        $status = 422;
        $message = trim($e->getMessage()) ?: 'The action could not be completed. Please check the information and try again.';
    } elseif ($e instanceof PDOException && (($e->errorInfo[0] ?? '') === '23000' || str_contains($e->getMessage(), 'Integrity constraint violation'))) {
        $status = 409;
        $message = 'This action could not be completed because a linked record is no longer valid. Please refresh the page or sign in again, then retry.';
    }

    http_response_code($status);
    if (is_ajax()) json_response(['ok' => false, 'message' => $message], $status);

    $businessName='Smart POS';
    try { $businessName=(string)setting('business_name','Smart POS'); } catch (Throwable) {}
    $errorHtml = '<!doctype html><html lang="' . e(language()) . '" data-theme="' . e(color_theme()) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . e($businessName) . '</title><link rel="icon" type="image/png" sizes="32x32" href="' . asset('icons/favicon-32.png') . '"><link rel="stylesheet" href="' . asset('css/app.css') . '"></head><body><main class="error-page"><div class="empty-card"><div class="status-icon warning">' . ui_icon('alert-triangle','ui-icon error-status-icon') . '</div><h1>Action could not be completed</h1><p>' . e($message) . '</p><div class="actions"><button class="btn btn-secondary" onclick="history.back()">Go Back</button><a class="btn btn-primary" href="' . url('/dashboard') . '">Go Home</a></div></div><div class="standalone-credit"><span>© ' . e(date('Y')) . ' Smart POS. ' . (language()==='fr'?'Tous droits réservés.':'All rights reserved.') . '</span><span>' . (language()==='fr'?'Développé par':'Developed by') . ' <strong>Abongkeyung Landea Fungeh</strong></span></div></main><script>try{const c=new(window.AudioContext||window.webkitAudioContext)(),o=createOscillator(),g=createGain();o.frequency.value=190;g.gain.value=.08;o.connect(g);g.connect(c.destination);o.start();o.stop(c.currentTime+.18)}catch(e){}</script></body></html>';
    echo smartpos_translate_html($errorHtml);
});
