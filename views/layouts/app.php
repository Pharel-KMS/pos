<?php
use SmartPOS\Core\Auth;

$user = current_user() ?? [];
$role = $user["role"] ?? "";
$mode = business_mode() ?? "";

$nav = [];

if (in_array($role, ["bartender", "chef", "hookah"], true)) {
    $station = $role === "bartender" ? "bar" : ($role === "chef" ? "kitchen" : "hookah");
    $stationIcon = $role === "chef" ? "utensils" : ($role === "bartender" ? "glass" : "circle");
    $nav = [
        ["/station/" . $station, t($station), $stationIcon],
        ["/station/" . $station . "?status=preparing", t("preparing"), "clock"],
        ["/station/" . $station . "?status=ready", t("ready"), "check-circle"],
    ];
} elseif ($role === "waiter") {
    $nav = [
        ["/tables", t("my_tables"), "table"],
        ["/tables", t("new_order"), "plus-circle"],
        ["/orders", t("my_orders"), "list"],
    ];
} elseif ($role === "cashier" && $mode === "retail") {
    $nav = [
        ["/sell", t("sell"), "plus-circle"],
        ["/held-sales", "Held", "receipt"],
        ["/customers", t("customers"), "users"],
    ];
} elseif ($role === "cashier" && $mode === "hybrid") {
    $nav = [
        ["/sell", t("sell"), "plus-circle"],
        ["/cashier", t("payments"), "credit-card"],
        ["/orders", t("orders"), "list"],
    ];
} elseif ($role === "cashier" && $mode === "hospitality") {
    $nav = [
        ["/cashier", t("payments"), "credit-card"],
        ["/orders", t("open_bills"), "receipt"],
        ["/cashier/shift", t("shift"), "clock"],
    ];
} elseif ($role === "storekeeper") {
    $nav = [
        ["/storekeeper", "Home", "home"],
        ["/purchases/new", t("receive"), "download"],
        ["/stock/count", t("count"), "check-circle"],
        ["/stock/transfer", "Move", "repeat"],
    ];
} elseif ($role === "customer_care") {
    $nav = [
        ["/customer-care", t("care"), "heart"],
        ["/customers", t("customers"), "users"],
        ["/debts", t("debts"), "alert-triangle"],
    ];
} elseif ($role === "accountant") {
    $nav = [
        ["/reports/accounting", "Accounting", "bar-chart"],
        ["/shifts", "Shifts", "clock"],
        ["/reports/stock", "Stock", "package"],
    ];
} elseif ($mode === "hybrid") {
    $nav = [
        ["/dashboard", t("home"), "home"],
        ["/sell", t("sell"), "plus-circle"],
        ["/tables", t("tables"), "table"],
        ["/orders", t("orders"), "list"],
    ];
} elseif ($mode === "hospitality") {
    $nav = [
        ["/dashboard", t("home"), "home"],
        ["/tables", t("tables"), "table"],
        ["/orders", t("orders"), "list"],
        ["/customers", t("customers"), "users"],
    ];
} else {
    $nav = [
        ["/dashboard", t("home"), "home"],
        ["/sell", t("sell"), "plus-circle"],
        ["/stock", t("stock"), "package"],
        ["/customers", t("customers"), "users"],
    ];
}

$searchPlaceholder = in_array($mode, ["hospitality", "hybrid"], true) ? t("search_hospitality") : t("search_retail");
$desktopNav = $nav;

if (in_array($role, ["admin", "manager"], true)) {
    $extra = [];
    if ($mode === "hybrid") {
        $extra[] = ["/stock", t("stock"), "package"];
    }
    $extra[] = ["/reports", t("reports"), "bar-chart"];
    foreach ($extra as $it) {
        $desktopNav[] = $it;
    }
}

$businessName = (string) setting("business_name", "My Business");
$businessLogo = business_logo_url();
$moreSections = role_more_sections();
$birthdayHeaderReminders = [];
if (feature("customer_care", true) && in_array($role, ["admin", "manager", "customer_care"], true)) {
    $birthdayHeaderReminders = upcoming_customer_birthdays(null, 99);
}
$birthdayReminderCount = count($birthdayHeaderReminders);

$moreIcons = [
    "/dashboard" => "home",
    "/sell" => "plus-circle",
    "/held-sales" => "receipt",
    "/returns" => "rotate-ccw",
    "/refunds" => "rotate-ccw",
    "/cashier" => "credit-card",
    "/cashier/shift" => "clock",
    "/tables" => "table",
    "/tables/manage" => "table",
    "/orders" => "list",
    "/station/bar" => "glass",
    "/station/kitchen" => "utensils",
    "/station/hookah" => "circle",
    "/reservations" => "calendar",
    "/products" => "package",
    "/categories" => "tag",
    "/purchases" => "download",
    "/purchases/new" => "download",
    "/suppliers" => "users",
    "/stock" => "package",
    "/stock/locations" => "map-pin",
    "/stock/count" => "check-circle",
    "/stock/transfer" => "repeat",
    "/stock/loss" => "alert-triangle",
    "/expenses" => "wallet",
    "/accounts" => "bar-chart",
    "/customers" => "users",
    "/layaways" => "package",
    "/customer-care" => "heart",
    "/campaigns" => "mail",
    "/whatsapp-broadcasts" => "message-circle",
    "/debts" => "alert-triangle",
    "/vouchers" => "receipt",
    "/staff" => "users",
    "/shifts" => "clock",
    "/stock-reconciliations" => "check-circle",
    "/reports/accounting" => "bar-chart",
    "/reports/stock" => "package",
    "/reports" => "file-text",
    "/advanced" => "settings",
    "/settings" => "settings",
    "/storekeeper" => "home",
    "/storekeeper/shift" => "clock",
    "/storekeeper/history" => "file-text",
    "/website-orders" => "shopping-bag",
    "/website-messages" => "mail",
    "/site/setup" => "storefront",
    "/" => "globe",
    "/messages" => "mail",
    "/profile" => "user",
    "/logout" => "log-out",
    "/attributes" => "sliders",
    "/category-hierarchy" => "sitemap",
    "/loyalty/tiers" => "award",
    "/loyalty/rules" => "list",
    "/loyalty/rewards" => "gift",
];

$moreIcon = function (string $href) use ($moreIcons): string {
    $path = strtok($href, "?");
    return $moreIcons[$path] ?? "circle";
};

$flattenedMore = [];
foreach ($moreSections as $section => $items) {
    foreach ($items as [$label, $href]) {
        $path = strtok($href, "?");
        $ico = $moreIcons[$path] ?? "circle";
        $flattenedMore[] = [$href, $label, $ico];
    }
}

foreach ($flattenedMore as $item) {
    $desktopNav[] = $item;
}

foreach ($flattenedMore as $item) {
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

$route = "/" . trim((string) ($_GET["route"] ?? "/"), "/");
?>
<!doctype html>
<html lang="<?= e(language()) ?>" data-theme="<?= e(color_theme()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="<?= e(theme_meta_color()) ?>">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="smartpos-base" content="<?= e(base_url()) ?>">
    <meta name="smartpos-beep" content="<?= e(asset("audio/Beep.wav")) ?>">
    <title><?= e($title ?? "Smart POS") ?> · <?= e($businessName) ?></title>
    <link rel="icon" type="image/png" sizes="32x32" href="<?= e(asset("icons/favicon-32.png")) ?>">
    <link rel="icon" type="image/png" sizes="48x48" href="<?= e(asset("icons/favicon-48.png")) ?>">
    <link rel="shortcut icon" href="<?= e(asset("icons/favicon.ico")) ?>">
    <link rel="manifest" href="<?= e(manifest_url()) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(asset("icons/apple-touch-icon.png")) ?>">
    <link rel="stylesheet" href="<?= e(asset("css/style.css?v=3")) ?>">

</head>
<body data-pos-sounds="<?= e(setting("pos_sounds", "1")) ?>" data-route="<?= e($route) ?>">
    <div class="app">
        <header class="topbar">
            <div class="topbar-inner">
                <a class="brand" href="<?= e(url("/dashboard")) ?>">
                    <?php if ($businessLogo): ?>
                        <img class="brand-logo" width="30" height="30" src="<?= e($businessLogo) ?>" alt="<?= e($businessName) ?> logo">
                    <?php endif; ?>
                    <span class="brand-text">
                        <span class="brand-business"><?= e($businessName) ?></span>
                        <span class="business-name">Smart POS</span>
                    </span>
                </a>
                <form class="top-search" action="<?= e(base_url("index.php")) ?>" method="get">
                    <input type="hidden" name="route" value="/search">
                    <input name="q" placeholder="<?= e($searchPlaceholder) ?>">
                    <button aria-label="Search"><?= ui_icon("search") ?></button>
                </form>
                <?php if ($birthdayReminderCount > 0): ?>
                    <a class="birthday-reminder-chip" data-birthday-reminder data-birthday-count="<?= e($birthdayReminderCount) ?>" href="<?= e(url("/customer-care")) ?>" title="<?= e($birthdayReminderCount) ?> customer birthday reminder<?= ($birthdayReminderCount === 1 ? "" : "s") ?>" aria-label="Open <?= e($birthdayReminderCount) ?> customer birthday reminder<?= ($birthdayReminderCount === 1 ? "" : "s") ?>">
                        <?= ui_icon("cake") ?>
                        <span class="birthday-reminder-count"><?= e($birthdayReminderCount) ?></span>
                        <span class="birthday-reminder-label">Birthdays</span>
                    </a>
                <?php endif; ?>
                <div class="header-right">
                <a class="user-chip user-profile-link" href="<?= e(url("/profile")) ?>" title="Open My Profile" aria-label="Open profile for <?= e($user["name"] ?? "user") ?>">
                    <div class="avatar"><?= e(mb_strtoupper(mb_substr($user["name"] ?? "U", 0, 1))) ?></div>
                    <div class="user-meta">
                        <strong><?= e($user["name"] ?? "") ?></strong>
                        <small><?= e(ucwords(str_replace("_", " ", $role))) ?></small>
                    </div>
                    <span class="user-profile-chevron" aria-hidden="true"><?= ui_icon("chevron-down") ?></span>
                </a>
                <button type="button" class="sidebar-toggle" data-sidebar-toggle aria-label="Menu" aria-expanded="false" aria-controls="smartposSidebar"><?= ui_icon("menu") ?></button>
                </div>
            </div>
        </header>
        <aside class="sidebar" id="smartposSidebar" role="navigation" aria-hidden="true">
            <div class="sidebar-header">
                <button type="button" class="sidebar-close-btn" data-sidebar-close-btn aria-label="Fermer le menu"><?= ui_icon("x") ?></button>
            </div>
            <div class="sidebar-inner">
                <?php foreach ($desktopNav as [$href, $label, $ico]): ?>
                    <a class="sidebar-nav-link <?= active_route(strtok($href, "?")) ? "active" : "" ?>" href="<?= e(url($href)) ?>" data-sidebar-link>
                        <span class="nav-icon" aria-hidden="true"><?= ui_icon($ico) ?></span>
                        <span class="nav-label"><?= e($label) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </aside>
        <div class="sidebar-backdrop" id="smartposSidebarBackdrop" data-sidebar-backdrop></div>
        <?php if ($m = flash("success")): ?>
            <div class="flash">
                <div class="flash-success" data-feedback-type="success"><?= e($m) ?></div>
            </div>
        <?php endif; ?>
        <?php if ($m = flash("warning")): ?>
            <div class="flash">
                <div class="flash-warning" data-feedback-type="warning"><?= e($m) ?></div>
            </div>
        <?php endif; ?>
        <?php if ($m = flash("error")): ?>
            <div class="flash">
                <div class="flash-error" data-feedback-type="error"><?= e($m) ?></div>
            </div>
        <?php endif; ?>
        <main class="workspace"><?= $content ?></main>
        <div class="feedback-toast" id="smartposFeedback" role="status" aria-live="polite"></div>
        <div class="offline-bar">Offline · reconnect to the local POS server to save new work</div>
    </div>
    <script>
        window.SMARTPOS_LANG = <?= json_encode(language(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        window.SMARTPOS_I18N = <?= json_encode(smartpos_js_translation_payload(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>
    <script src="<?= e(asset("vendor/qrcode.js")) ?>"></script>
    <script src="<?= e(asset("js/script.js?v=5")) ?>"></script>
</body>
</html>


