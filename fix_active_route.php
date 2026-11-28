<?php
$path = 'D:\pos\app\Helpers\functions.php';
$content = file_get_contents($path);
$old = 'function active_route(string $prefix): bool
{
    $route = "/" . trim((string)($_GET["route"] ?? "/"), "/");
    return $route === $prefix || str_starts_with($route, rtrim($prefix, "/") . "/");
}';
$new = 'function active_route(string $prefix): bool
{
    $route = "/" . trim((string)($_GET["route"] ?? "/"), "/");
    return $route === $prefix;
}';
if (strpos($content, $old) !== false) {
    $content = str_replace($old, $new, $content);
    file_put_contents($path, $content);
    echo "active_route function updated\n";
} else {
    echo "Pattern not found\n";
}
