<?php
$path = 'D:\pos\views/layouts/app.php';
$content = file_get_contents($path);

// Find the pattern: foreach ($flattenedMore as $item) { $nav[] = $item; } ... $route = ...
$old = 'foreach ($flattenedMore as $item) {
    $nav[] = $item;
}

$route = "/" . trim((string) ($_GET["route"] ?? "/"), "/");';

$new = 'foreach ($flattenedMore as $item) {
    $nav[] = $item;
}

// Remove duplicate menu items (same href) keeping first occurrence
$seen = [];
$uniqueNav = [];
foreach ($desktopNav as $item) {
    $href = $item[0];
    $path = strtok($href, "?");
    if (!isset($seen[$path])) {
        $seen[$path] = true;
        $uniqueNav[] = $item;
    }
}
$desktopNav = $uniqueNav;

$seen = [];
$uniqueNav = [];
foreach ($nav as $item) {
    $href = $item[0];
    $path = strtok($href, "?");
    if (!isset($seen[$path])) {
        $seen[$path] = true;
        $uniqueNav[] = $item;
    }
}
$nav = $uniqueNav;

$route = "/" . trim((string) ($_GET["route"] ?? "/"), "/");';

if (strpos($content, $old) !== false) {
    $content = str_replace($old, $new, $content);
    file_put_contents($path, $content);
    echo "SUCCESS: Deduplication code added\n";
} else {
    echo "Pattern not found\n";
    $idx = strpos($content, '$nav[] = $item;');
    if ($idx !== false) {
        echo "Found at: $idx\n";
        echo substr($content, $idx - 50, 100);
    }
}
