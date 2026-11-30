<?php
use SmartPOS\Core\Auth;
use SmartPOS\Core\CSRF;
use SmartPOS\Core\Database;
use SmartPOS\Core\Session;

require_once BASE_PATH . '/app/Helpers/translation_runtime.php';

function app_config(): array
{
    static $config = null;
    if ($config !== null) return $config;
    $file = BASE_PATH . '/config/config.php';
    $config = is_file($file) ? (require $file) : ['installed' => false, 'app_name' => 'Smart POS', 'app_timezone' => 'Africa/Douala'];
    return $config;
}

function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

function ui_icon(string $name, string $class = 'ui-icon'): string
{
    $icons = [
        'home' => '<path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 10.5V20h13v-9.5"/><path d="M9.5 20v-6h5v6"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'plus-circle' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
        'list' => '<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'credit-card' => '<rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="M2.5 10h19M6 15h3"/>',
        'receipt' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/><path d="M9 8h6M9 12h6M9 16h4"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'package' => '<path d="m3 7 9-4 9 4-9 4-9-4Z"/><path d="m3 7 9 4 9-4v10l-9 4-9-4V7Z"/><path d="M12 11v10"/>',
        'boxes' => '<path d="m7 3 4 2-4 2-4-2 4-2ZM3 5v5l4 2 4-2V5M17 3l4 2-4 2-4-2 4-2ZM13 5v5l4 2 4-2V5M12 12l4 2-4 2-4-2 4-2ZM8 14v5l4 2 4-2v-5"/>',
        'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/>',
        'repeat' => '<path d="m17 2 4 4-4 4"/><path d="M3 11V9a3 3 0 0 1 3-3h15M7 22l-4-4 4-4"/><path d="M21 13v2a3 3 0 0 1-3 3H3"/>',
        'heart' => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.6l-1-1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8Z"/>',
        'alert-triangle' => '<path d="M10.3 3.5 2.5 18a2 2 0 0 0 1.8 3h15.4a2 2 0 0 0 1.8-3L13.7 3.5a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>',
        'bar-chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'table' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M9 10v10M15 10v10"/>',
        'glass' => '<path d="M6 3h12l-1 9a5 5 0 0 1-10 0L6 3Z"/><path d="M12 17v4M9 21h6"/>',
        'utensils' => '<path d="M6 3v7M3 3v4a3 3 0 0 0 6 0V3M6 10v11M16 3v18M16 3c3 2 4 5 4 8h-4"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'download' => '<path d="M12 3v12M7 10l5 5 5-5M5 21h14"/>',
        'map-pin' => '<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
        'user' => '<circle cx="12" cy="7" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'user-plus' => '<circle cx="9" cy="7" r="4"/><path d="M2.5 21a7 7 0 0 1 13 0"/><path d="M19 8v6M16 11h6"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'log-out' => '<path d="M10 17l5-5-5-5M15 12H3M21 3v18h-7"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-2.8 2.8-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.6V21h-4v-.1a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1L4.2 17l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.6-1H3v-4h.1a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9L4.2 7 7 4.2l.1.1a1.7 1.7 0 0 0 1.9.3 1.7 1.7 0 0 0 1-1.6V3h4v.1a1.7 1.7 0 0 0 1 1.6 1.7 1.7 0 0 0 1.9-.3l.1-.1L19.8 7l-.1.1a1.7 1.7 0 0 0-.3 1.9 1.7 1.7 0 0 0 1.6 1h.1v4H21a1.7 1.7 0 0 0-1.6 1Z"/>',
        'warehouse' => '<path d="M3 21V8l9-5 9 5v13M7 21v-8h10v8M7 16h10"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'chevron-up' => '<path d="m6 15 6-6 6 6"/>',
        'rotate-ccw' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>',
        'x-circle' => '<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/>',
        'scan' => '<path d="M4 7V4h3M17 4h3v3M20 17v3h-3M7 20H4v-3M7 12h10"/>',
        'qr-code' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM19 14h2M19 17v4M14 19h3v2M10 12h2M12 10v2"/>',
        'tag' => '<path d="M20 13 13 20 4 11V4h7l9 9Z"/><circle cx="8.5" cy="8.5" r="1.5"/>',
        'message-circle' => '<path d="M21 11.5a8.4 8.4 0 0 1-9 8.5 9.4 9.4 0 0 1-4-.9L3 21l1.7-4.7A8.5 8.5 0 1 1 21 11.5Z"/><path d="M8 10.5h.01M12 10.5h.01M16 10.5h.01"/>',
        'maximize' => '<path d="M8 3H3v5M16 3h5v5M21 16v5h-5M3 16v5h5"/>',
        'minimize' => '<path d="M8 8H3V3M16 8h5V3M21 16h-5v5M3 16h5v5"/>',
        'pause-circle' => '<circle cx="12" cy="12" r="9"/><path d="M10 9v6M14 9v6"/>',
        'wallet' => '<path d="M4 6h14a2 2 0 0 1 2 2v10H4a2 2 0 0 1-2-2V6a3 3 0 0 1 3-3h12"/><path d="M16 11h6v4h-6a2 2 0 0 1 0-4Z"/>',
        'shopping-cart' => '<circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/><path d="M3 4h2l2.4 10.2a2 2 0 0 0 2 1.6H17a2 2 0 0 0 2-1.6L21 8H6"/>',
        'shopping-basket' => '<path d="m4 10 2 10h12l2-10H4Z"/><path d="m8 10 4-6 4 6M9 14v3M15 14v3"/>',
        'book-open' => '<path d="M3 5.5A3.5 3.5 0 0 1 6.5 2H11v17H6.5A3.5 3.5 0 0 0 3 22V5.5ZM21 5.5A3.5 3.5 0 0 0 17.5 2H13v17h4.5A3.5 3.5 0 0 1 21 22V5.5Z"/>',
        'clipboard' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4.5V3h6v1.5M8 10h8M8 14h8M8 18h5"/>',
        'smartphone' => '<rect x="6" y="2" width="12" height="20" rx="2"/><path d="M10 5h4M11 19h2"/>',
        'send' => '<path d="m3 11 18-8-8 18-2-7-8-3Z"/><path d="m11 14 10-11"/>',
        'sliders' => '<path d="M4 6h10M18 6h2M4 12h2M10 12h10M4 18h7M15 18h5"/><circle cx="16" cy="6" r="2"/><circle cx="8" cy="12" r="2"/><circle cx="13" cy="18" r="2"/>',
        'image' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 20"/>',
        'file-text' => '<path d="M6 2h8l4 4v16H6z"/><path d="M14 2v5h5M9 12h6M9 16h6"/>',
        'cake' => '<path d="M4 10h16v10H4zM3 14h18M8 10V7M12 10V7M16 10V7"/><path d="M8 7c1-1 1-2 0-3M12 7c1-1 1-2 0-3M16 7c1-1 1-2 0-3"/>',
        'truck' => '<path d="M3 6h11v10H3zM14 9h4l3 3v4h-7z"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',
        'star' => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
        'shield-check' => '<path d="M12 3 5 6v5c0 5 3 8 7 10 4-2 7-5 7-10V6l-7-3Z"/><path d="m9 12 2 2 4-4"/>',
        'arrow-right' => '<path d="M5 12h14M14 7l5 5-5 5"/>',
        'shopping-bag' => '<path d="M5 8h14l-1 12H6L5 8Z"/><path d="M8 8V6a4 4 0 0 1 8 0v2"/>',
        'log-in' => '<path d="M14 8l4 4-4 4M18 12H6"/><path d="M10 4H4v16h6"/>',
        'storefront' => '<path d="M4 10v10h16V10"/><path d="M3 4h18l-2 6H5L3 4Z"/><path d="M8 20v-6h8v6"/>',
        'video' => '<rect x="3" y="5" width="13" height="14" rx="2"/><path d="m16 10 5-3v10l-5-3"/>',
        'eye' => '<path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.5"/>',
        'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.5 2.1L8 10a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.9.7A2 2 0 0 1 22 16.9Z"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5h.01"/>',
        'x' => '<path d="m9 9 6 6M15 9l-6 6"/>',
        'circle' => '<circle cx="12" cy="12" r="8"/>'
    ];
    $body = $icons[$name] ?? $icons['circle'];
    return '<svg class="'.e($class).'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.$body.'</svg>';
}


function social_brand_icon(string $network, string $class='social-brand-icon'): string
{
    $network=strtolower(trim($network));
    // Local inline SVGs keep the real brand silhouettes available even when the shop Wi-Fi has no internet.
    $icons=[
        'facebook'=>'<path fill="currentColor" d="M13.6 22v-8.2h2.8l.4-3.2h-3.2V8.5c0-.9.3-1.6 1.6-1.6H17V4.1c-.3 0-1.4-.1-2.6-.1-2.6 0-4.4 1.6-4.4 4.5v2.1H7v3.2h3V22h3.6Z"/>',
        'instagram'=>'<rect x="3.2" y="3.2" width="17.6" height="17.6" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4.15" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="6.6" r="1.15" fill="currentColor"/>',
        'tiktok'=>'<path fill="currentColor" d="M14.2 3h3c.2 1.5 1.1 2.8 2.5 3.6v3.1a7.5 7.5 0 0 1-2.5-.8v6.4a6.3 6.3 0 1 1-5.5-6.2v3.2a3.2 3.2 0 1 0 2.5 3.1V3Z"/>',
        'whatsapp'=>'<path fill="currentColor" d="M12 3a8.5 8.5 0 0 0-7.3 12.8L3.5 20.5l4.8-1.2A8.5 8.5 0 1 0 12 3Zm0 14.2c-1.2 0-2.4-.3-3.4-1l-.2-.1-2.8.7.7-2.7-.2-.3A5.7 5.7 0 1 1 12 17.2Zm3.1-4.3c-.2-.1-1.1-.5-1.3-.6-.2-.1-.4-.1-.5.1l-.6.8c-.1.2-.3.2-.5.1a4.7 4.7 0 0 1-2.4-2.1c-.2-.3 0-.4.1-.5l.4-.5.2-.4c.1-.1 0-.3 0-.4l-.6-1.5c-.2-.4-.4-.4-.6-.4h-.5c-.2 0-.4.1-.6.3-.2.3-.8.8-.8 2s.8 2.3.9 2.5c.1.2 1.7 2.7 4.2 3.7.6.2 1 .4 1.4.4.6.2 1.1.1 1.5.1.5-.1 1.6-.7 1.8-1.3.2-.6.2-1.1.1-1.2 0-.2-.2-.2-.4-.3Z"/>',
        'youtube'=>'<path fill="currentColor" d="M21 8.1c-.2-1.3-1-2.2-2.3-2.4C16.8 5.4 14.4 5.3 12 5.3s-4.8.1-6.7.4C4 5.9 3.2 6.8 3 8.1c-.2 1.1-.3 2.5-.3 3.9s.1 2.8.3 3.9c.2 1.3 1 2.2 2.3 2.4 1.9.3 4.3.4 6.7.4s4.8-.1 6.7-.4c1.3-.2 2.1-1.1 2.3-2.4.2-1.1.3-2.5.3-3.9s-.1-2.8-.3-3.9ZM10.3 15.4V8.6l5.7 3.4-5.7 3.4Z"/>',
        'x'=>'<path fill="currentColor" d="M5.1 4h3.6l3.9 5.2L17.1 4h1.8l-5.5 6.5L19.5 20h-3.6l-4.4-5.8L6.6 20H4.8l5.9-7L5.1 4Zm3 1.4H7.7l8.9 13.2h.4L8.1 5.4Z"/>',
    ];
    $body=$icons[$network]??'<circle cx="12" cy="12" r="8" fill="currentColor"/>';
    return '<svg class="'.e($class).'" viewBox="0 0 24 24" aria-hidden="true" focusable="false">'.$body.'</svg>';
}

function website_social_links(): array
{
    $labels=['facebook'=>'Facebook','instagram'=>'Instagram','tiktok'=>'TikTok','whatsapp'=>'WhatsApp','youtube'=>'YouTube','x'=>'X'];
    $links=[];
    foreach($labels as $key=>$label){
        $value=trim((string)setting('website_social_'.$key,''));
        if($value!=='' && preg_match('#^https?://#i',$value))$links[$key]=['label'=>$label,'url'=>$value];
    }
    return $links;
}

function base_path(string $path = ''): string { return BASE_PATH . ($path ? '/' . ltrim($path, '/') : ''); }

function base_url(string $path = ''): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    $root = $scheme . '://' . $host . ($dir && $dir !== '.' ? $dir : '');
    return $root . ($path ? '/' . ltrim($path, '/') : '');
}

function url(string $route = '/'): string
{
    $parts = explode('?', $route, 2);
    $path = '/' . trim($parts[0], '/');
    if ($path === '//') $path = '/';
    $out = base_url('index.php?route=' . rawurlencode($path));
    if (isset($parts[1]) && $parts[1] !== '') $out .= '&' . $parts[1];
    return $out;
}

function install_url(int $step = 1): string { return base_url('install.php?step=' . $step); }
function asset(string $path): string { return base_url('assets/' . ltrim($path, '/')); }


function site_asset(string $path): string { $rel='assets/'.ltrim($path,'/'); $url=base_url($rel); $file=BASE_PATH.'/'.$rel; return is_file($file)?$url.'?v='.rawurlencode((string)filemtime($file)):$url; }
function site_upload_url(?string $path): ?string { if(!$path) return null; return base_url('storage/uploads/'.ltrim($path,'/')); }
function site_render(string $name, array $data = []): void
{
    $file=BASE_PATH.'/views/'.str_replace('.','/',$name).'.php';
    if(!is_file($file)) throw new RuntimeException('View not found: '.$name);
    extract($data,EXTR_SKIP); ob_start(); require $file; $content=(string)ob_get_clean();
    $layout=BASE_PATH.'/views/layouts/site.php'; extract(array_merge($data,compact('content')),EXTR_SKIP); require $layout;
}
function site_cart(): array { return is_array($_SESSION['_website_cart']??null)?$_SESSION['_website_cart']:[]; }
function site_cart_count(): int { return (int)array_sum(array_map('intval',site_cart())); }
function site_cart_save(array $cart): void { $_SESSION['_website_cart']=$cart; }
function site_flash(string $key, ?string $value=null){ if($value!==null){$_SESSION['_site_flash'][$key]=$value;return null;} $v=$_SESSION['_site_flash'][$key]??null;unset($_SESSION['_site_flash'][$key]);return $v; }

function site_url(string $route = '/'): string { return url($route); }
function site_language(): string
{
    $lang=(string)($_SESSION['site_language'] ?? setting('language','fr'));
    return in_array($lang,['en','fr'],true)?$lang:'en';
}
function site_set_language(string $lang): void { if(in_array($lang,['en','fr'],true)) $_SESSION['site_language']=$lang; }
function site_t(string $key): string
{
    static $tr=[
        'en'=>[
            'home'=>'Home','shop'=>'Shop','about'=>'About','contact'=>'Contact','cart'=>'Cart','shopping_list'=>'Shopping List','staff_login'=>'Login','open_pos'=>'Open POS',
            'premium_wigs'=>'Premium products • Trusted service','hero_1'=>'Quality that looks','hero_2'=>'exceptional.','hero_sub'=>'Discover carefully selected products from our store, with up-to-date availability and easy ordering.','shop_now'=>'Shop Now','featured'=>'FEATURED COLLECTION','popular'=>'Popular right now.','featured_sub'=>'Browse popular products currently available from our store.','view_collection'=>'View full collection','secure_orders'=>'Live availability','secure_orders_sub'=>'Up-to-date product availability','global_delivery'=>'Flexible collection','global_delivery_sub'=>'Pickup or delivery options','premium_quality'=>'Quality products','premium_quality_sub'=>'Carefully managed and selected','personal_care'=>'Personal service','personal_care_sub'=>'Questions? We are here',
            'latest_stories'=>'Watch Our Latest Stories','latest_stories_sub'=>'Step inside our world with curated looks straight from our team.',
            'collection'=>'THE COLLECTION','find_next'=>'Find what you need.','search_products'=>'Search products...','all'=>'All','in_stock'=>'In stock','out_of_stock'=>'Out of stock','only_left'=>'Only :qty left','add_cart'=>'Add to cart','added_cart'=>'Added to cart','add_list'=>'Add to Shopping List','added_list'=>'Added to your Shopping List','create_list'=>'Create Shopping List','your_list'=>'Your Shopping List','empty_list'=>'Your Shopping List is empty.','order_now'=>'Order Now','quick_order'=>'Quick Order','continue_shopping'=>'Continue shopping','checkout'=>'Checkout','remove'=>'Remove','total'=>'Total','qty'=>'Quantity','view_product'=>'View Details',
            'checkout_title'=>'Complete your order','customer_details'=>'Customer details','name'=>'Name','phone'=>'Phone','email'=>'Email','town'=>'Town','quarter'=>'Quarter','address'=>'Address','fulfillment'=>'How will you receive it?','pickup'=>'Collect from shop','delivery'=>'Delivery','payment_preference'=>'Payment preference','payment_note'=>'The store will confirm payment and collection or delivery details.','place_order'=>'Place order','order_received'=>'Order received','order_received_text'=>'Your order has been received and the requested items are being reserved while the store confirms your order.','order_code'=>'Order code','back_home'=>'Back to home',
            'about_title'=>'About us','about_text'=>'We combine carefully selected products with personal service to make browsing, ordering, collection and delivery simple.','contact_title'=>'Contact us','contact_sub'=>'Questions about a product, collection or order? Send us a message.','message'=>'Message','send_message'=>'Send message','message_sent'=>'Your message has been received.','quick_links'=>'QUICK LINKS','copyright'=>'All rights reserved.','developed_by'=>'Developed by',
            'staff_title'=>'Login','staff_sub'=>'Sign in with your staff account to continue to your workspace.','password'=>'Password','email_address'=>'Email address','sign_in'=>'Sign in','back_site'=>'Back to website','website_orders'=>'Website Orders','website_setup'=>'Website Setup','website_messages'=>'Website Messages','no_products'=>'No products match your search.','reserve_stock'=>'Stock is reserved when the order is submitted.','order_items'=>'Order items','payment_method'=>'Payment method','notes'=>'Notes','required'=>'Required','available'=>'Available','view_cart'=>'View cart','view_list'=>'View Shopping List','product'=>'Product','price'=>'Price','order_total'=>'Order total','update_cart'=>'Update cart','update_list'=>'Update Shopping List','website_unavailable'=>'Website temporarily unavailable','website_unavailable_text'=>'The public shop is temporarily unavailable. Staff can still sign in below.',
            'menu'=>'Menu','my_order'=>'My Order','order_basket'=>'Order Basket','your_order_basket'=>'Your order basket','empty_order_basket'=>'Your order basket is empty.','added_order_basket'=>'Added to your order basket','order_food_drinks'=>'Food & drinks ordering','hospitality_hero_title'=>'Order from your phone. Enjoy at your table.','hospitality_hero_sub'=>'Browse the live menu, send your order, keep adding items, and pay when you are ready.','view_menu'=>'View Menu','track_my_order'=>'Track My Order','hospitality_footer'=>'Food, drinks and table service made simple.','hospitality_about_title'=>'About our bar & restaurant','hospitality_about_text'=>'Browse our live menu, order food or drinks from your phone, keep adding to the same table bill, and let our waiter and cashier take care of the rest.','hospitality_contact_sub'=>'Questions about the menu, an order or table service? Send us a message.','table_service'=>'Table service','order_from_phone'=>'Order from your phone','order_from_phone_sub'=>'Choose food or drinks without waiting for a paper menu.','waiter_allocates_table'=>'A waiter takes over','waiter_allocates_table_sub'=>'Your waiter sees the order and allocates it to a table.','keep_adding'=>'Keep adding','keep_adding_sub'=>'Add more food or drinks to the same bill until payment is requested.','pay_when_ready'=>'Pay when ready','pay_when_ready_sub'=>'The cashier sees the live bill and processes payment when your table is ready.','popular_menu_items'=>'Popular on the menu','view_full_menu'=>'View full menu','choose_food_drinks'=>'Choose your food and drinks','menu_instruction'=>'Add what you want to the order basket. You can keep adding to the same table bill later.','active_order'=>'Active order','waiting_table'=>'Waiting for table','view_order'=>'View Order','search_menu'=>'Search food, drinks or menu items...','search'=>'Search','add_to_order'=>'Add to order','send_order'=>'Send Order','add_to_existing_order'=>'Add to Existing Order','existing_order_instruction'=>'These items will be added to the same live table bill.','first_order_instruction'=>'Tell us who is ordering, then send the basket to the waiter.','items_join_same_bill'=>'The new items will join your existing bill. The waiter will see them as a new unsent round.','who_is_ordering'=>'Who is ordering?','number_of_guests'=>'Number of guests','optional'=>'optional','order_note_example'=>'Example: no pepper, less ice, birthday table...','add_to_my_order'=>'Add to My Order','send_to_waiter'=>'Send to Waiter','name_phone_required'=>'Customer name and phone are required.','order_sent_waiter'=>'Order sent. A waiter will review it and allocate you to a table.','items_added_existing_order'=>'Items added to your existing order. The waiter can see the new round.','ordering_closed'=>'This bill is already waiting for payment, so new items cannot be added.','no_active_order'=>'No active order','start_from_menu'=>'Start from the menu and send your first food or drink order.','order_status_help'=>'This page updates as the waiter, bar, kitchen and cashier work on your order.','table_assigned'=>'Table assigned','payment'=>'Payment','done'=>'Done','status'=>'Status','table'=>'Table','waiter'=>'Waiter','not_assigned_yet'=>'Not assigned yet','public_status_pending'=>'Waiting for waiter','public_status_confirmed'=>'Confirmed','public_status_assigned'=>'Table active','public_status_awaiting_payment'=>'Waiting for payment','public_status_completed'=>'Paid / completed','public_status_cancelled'=>'Cancelled','waiter_will_allocate'=>'Your order is with the waiter. They will allocate it to a table before sending items to the bar or kitchen.','keep_ordering_until_bill'=>'Your table bill is open. You can keep adding food or drinks until the waiter requests payment.','cashier_processing'=>'Your bill is now with the cashier. New items are locked while payment is processed.','payment_complete_thanks'=>'Payment is complete. Thank you.','item_status_draft'=>'Waiting for waiter','item_status_pending'=>'Sent for preparation','item_status_preparing'=>'Being prepared','item_status_ready'=>'Ready','item_status_served'=>'Served','item_status_cancelled'=>'Cancelled','add_more_items'=>'Add More Items','what_happens_next'=>'What happens next?','next_waiter_review'=>'The waiter reviews your online order.','next_table_allocate'=>'The waiter allocates you to a table.','next_prepare'=>'Food/drink items are sent to the correct preparation station.','next_pay'=>'When you are finished, the bill goes to the cashier for payment.','auto_refresh_note'=>'Order status refreshes automatically.','basket_adds_to_active'=>'This basket will be added to active order','order_code_label'=>'Order','live_bill'=>'Live bill'
        ],
        'fr'=>[
            'home'=>'Accueil','shop'=>'Boutique','about'=>'À propos','contact'=>'Contact','cart'=>'Panier','shopping_list'=>'Liste d’achats','staff_login'=>'Connexion','open_pos'=>'Ouvrir le POS',
            'premium_wigs'=>'Produits premium • Service de confiance','hero_1'=>'Une qualité qui paraît','hero_2'=>'exceptionnelle.','hero_sub'=>'Découvrez les produits soigneusement sélectionnés de notre boutique, avec une disponibilité à jour et une commande facile.','shop_now'=>'Acheter','featured'=>'COLLECTION EN VEDETTE','popular'=>'Les favoris du moment.','featured_sub'=>'Découvrez les produits populaires actuellement disponibles dans notre boutique.','view_collection'=>'Voir toute la collection','secure_orders'=>'Disponibilité en direct','secure_orders_sub'=>'Disponibilité des produits à jour','global_delivery'=>'Retrait flexible','global_delivery_sub'=>'Retrait ou livraison','premium_quality'=>'Produits de qualité','premium_quality_sub'=>'Soigneusement gérés et sélectionnés','personal_care'=>'Service personnalisé','personal_care_sub'=>'Une question ? Nous sommes là',
            'latest_stories'=>'Nos dernières histoires','latest_stories_sub'=>'Plongez dans notre univers avec des looks sélectionnés par notre équipe.',
            'collection'=>'LA COLLECTION','find_next'=>'Trouvez ce qu’il vous faut.','search_products'=>'Rechercher des produits...','all'=>'Tous','in_stock'=>'En stock','out_of_stock'=>'Rupture de stock','only_left'=>'Plus que :qty','add_cart'=>'Ajouter au panier','added_cart'=>'Ajouté au panier','add_list'=>'Ajouter à la liste d’achats','added_list'=>'Ajouté à votre liste d’achats','create_list'=>'Créer une liste d’achats','your_list'=>'Votre liste d’achats','empty_list'=>'Votre liste d’achats est vide.','order_now'=>'Commander maintenant','quick_order'=>'Commande rapide','continue_shopping'=>'Continuer les achats','checkout'=>'Commander','remove'=>'Supprimer','total'=>'Total','qty'=>'Quantité','view_product'=>'Voir les détails',
            'checkout_title'=>'Finaliser votre commande','customer_details'=>'Coordonnées du client','name'=>'Nom','phone'=>'Téléphone','email'=>'E-mail','town'=>'Ville','quarter'=>'Quartier','address'=>'Adresse','fulfillment'=>'Comment souhaitez-vous recevoir la commande ?','pickup'=>'Retrait en boutique','delivery'=>'Livraison','payment_preference'=>'Mode de paiement souhaité','payment_note'=>'La boutique confirmera le paiement ainsi que les détails du retrait ou de la livraison.','place_order'=>'Passer la commande','order_received'=>'Commande reçue','order_received_text'=>'Votre commande a bien été reçue et les articles demandés sont en cours de réservation pendant la confirmation par la boutique.','order_code'=>'Code commande','back_home'=>'Retour à l’accueil',
            'about_title'=>'À propos','about_text'=>'Nous combinons des produits soigneusement sélectionnés avec un service personnalisé pour simplifier la découverte, la commande, le retrait et la livraison.','contact_title'=>'Contactez-nous','contact_sub'=>'Une question sur un produit, le retrait ou une commande ? Envoyez-nous un message.','message'=>'Message','send_message'=>'Envoyer','message_sent'=>'Votre message a bien été reçu.','quick_links'=>'LIENS RAPIDES','copyright'=>'Tous droits réservés.','developed_by'=>'Développé par',
            'staff_title'=>'Connexion','staff_sub'=>'Connectez-vous avec votre compte personnel pour accéder à votre espace de travail.','password'=>'Mot de passe','email_address'=>'Adresse e-mail','sign_in'=>'Se connecter','back_site'=>'Retour au site','website_orders'=>'Commandes du site','website_setup'=>'Configuration du site','website_messages'=>'Messages du site','no_products'=>'Aucun produit ne correspond à votre recherche.','reserve_stock'=>'Le stock est réservé lorsque la commande est envoyée.','order_items'=>'Articles commandés','payment_method'=>'Mode de paiement','notes'=>'Notes','required'=>'Obligatoire','available'=>'Disponible','view_cart'=>'Voir le panier','view_list'=>'Voir la liste d’achats','product'=>'Produit','price'=>'Prix','order_total'=>'Total commande','update_cart'=>'Mettre à jour le panier','update_list'=>'Mettre à jour la liste d’achats','website_unavailable'=>'Site temporairement indisponible','website_unavailable_text'=>'La boutique publique est temporairement indisponible. Le personnel peut toujours se connecter ci-dessous.',
            'menu'=>'Menu','my_order'=>'Ma commande','order_basket'=>'Panier de commande','your_order_basket'=>'Votre panier de commande','empty_order_basket'=>'Votre panier de commande est vide.','added_order_basket'=>'Ajouté à votre panier de commande','order_food_drinks'=>'Commande de repas et boissons','hospitality_hero_title'=>'Commandez depuis votre téléphone. Profitez à votre table.','hospitality_hero_sub'=>'Parcourez le menu en direct, envoyez votre commande, ajoutez encore des articles et payez quand vous êtes prêt.','view_menu'=>'Voir le menu','track_my_order'=>'Suivre ma commande','hospitality_footer'=>'Repas, boissons et service à table simplifiés.','hospitality_about_title'=>'À propos de notre bar & restaurant','hospitality_about_text'=>'Parcourez notre menu en direct, commandez repas ou boissons depuis votre téléphone, continuez à ajouter à la même note de table et laissez notre serveur et notre caissier s’occuper du reste.','hospitality_contact_sub'=>'Une question sur le menu, une commande ou le service à table ? Envoyez-nous un message.','table_service'=>'Service à table','order_from_phone'=>'Commandez depuis votre téléphone','order_from_phone_sub'=>'Choisissez repas ou boissons sans attendre un menu papier.','waiter_allocates_table'=>'Un serveur prend le relais','waiter_allocates_table_sub'=>'Votre serveur voit la commande et vous attribue une table.','keep_adding'=>'Continuez à ajouter','keep_adding_sub'=>'Ajoutez d’autres repas ou boissons à la même note jusqu’à la demande de paiement.','pay_when_ready'=>'Payez quand vous êtes prêt','pay_when_ready_sub'=>'Le caissier voit la note en direct et traite le paiement quand votre table est prête.','popular_menu_items'=>'Populaires au menu','view_full_menu'=>'Voir tout le menu','choose_food_drinks'=>'Choisissez vos repas et boissons','menu_instruction'=>'Ajoutez ce que vous voulez au panier. Vous pourrez continuer à ajouter sur la même note de table.','active_order'=>'Commande active','waiting_table'=>'En attente d’une table','view_order'=>'Voir la commande','search_menu'=>'Rechercher repas, boissons ou articles du menu...','search'=>'Rechercher','add_to_order'=>'Ajouter à la commande','send_order'=>'Envoyer la commande','add_to_existing_order'=>'Ajouter à la commande existante','existing_order_instruction'=>'Ces articles seront ajoutés à la même note de table en direct.','first_order_instruction'=>'Indiquez qui commande, puis envoyez le panier au serveur.','items_join_same_bill'=>'Les nouveaux articles rejoindront votre note existante. Le serveur les verra comme une nouvelle tournée non envoyée.','who_is_ordering'=>'Qui commande ?','number_of_guests'=>'Nombre de clients','optional'=>'facultatif','order_note_example'=>'Exemple : sans piment, moins de glace, table anniversaire...','add_to_my_order'=>'Ajouter à ma commande','send_to_waiter'=>'Envoyer au serveur','name_phone_required'=>'Le nom et le téléphone du client sont obligatoires.','order_sent_waiter'=>'Commande envoyée. Un serveur va la vérifier et vous attribuer une table.','items_added_existing_order'=>'Articles ajoutés à votre commande existante. Le serveur voit la nouvelle tournée.','ordering_closed'=>'Cette note est déjà en attente de paiement ; aucun nouvel article ne peut être ajouté.','no_active_order'=>'Aucune commande active','start_from_menu'=>'Commencez par le menu et envoyez votre première commande de repas ou boisson.','order_status_help'=>'Cette page se met à jour pendant que le serveur, le bar, la cuisine et le caissier traitent votre commande.','table_assigned'=>'Table attribuée','payment'=>'Paiement','done'=>'Terminé','status'=>'Statut','table'=>'Table','waiter'=>'Serveur','not_assigned_yet'=>'Pas encore attribué','public_status_pending'=>'En attente du serveur','public_status_confirmed'=>'Confirmée','public_status_assigned'=>'Table active','public_status_awaiting_payment'=>'En attente de paiement','public_status_completed'=>'Payée / terminée','public_status_cancelled'=>'Annulée','waiter_will_allocate'=>'Votre commande est chez le serveur. Il vous attribuera une table avant d’envoyer les articles au bar ou à la cuisine.','keep_ordering_until_bill'=>'Votre note de table est ouverte. Vous pouvez continuer à ajouter repas ou boissons jusqu’à la demande de paiement.','cashier_processing'=>'Votre note est maintenant chez le caissier. Les nouveaux articles sont bloqués pendant le paiement.','payment_complete_thanks'=>'Paiement terminé. Merci.','item_status_draft'=>'En attente du serveur','item_status_pending'=>'Envoyé en préparation','item_status_preparing'=>'En préparation','item_status_ready'=>'Prêt','item_status_served'=>'Servi','item_status_cancelled'=>'Annulé','add_more_items'=>'Ajouter des articles','what_happens_next'=>'Que se passe-t-il ensuite ?','next_waiter_review'=>'Le serveur vérifie votre commande en ligne.','next_table_allocate'=>'Le serveur vous attribue une table.','next_prepare'=>'Les repas/boissons sont envoyés au bon poste de préparation.','next_pay'=>'Quand vous avez terminé, la note est envoyée au caissier pour paiement.','auto_refresh_note'=>'Le statut de la commande se rafraîchit automatiquement.','basket_adds_to_active'=>'Ce panier sera ajouté à la commande active','order_code_label'=>'Commande','live_bill'=>'Note en direct'
        ]
    ];
    $lang=site_language(); return $tr[$lang][$key] ?? $tr['en'][$key] ?? $key;
}
function website_stock_location_id(): int
{
    $id=(int)setting('website_stock_location_id','0');
    if($id>0){ try{ if((int)(Database::instance()->value('SELECT id FROM stock_locations WHERE id=? AND is_active=1 LIMIT 1',[$id])?:0)>0) return $id; }catch(Throwable){} }
    return default_stock_location();
}
function website_logo_url(): string { return business_logo_url() ?: site_asset('images/ritzy-logo.png'); }
function website_media_file(string $settingKey): ?string
{
    $relative=trim((string)setting($settingKey,''));
    if($relative==='' || !str_starts_with($relative,'site/')) return null;
    $file=BASE_PATH.'/storage/uploads/'.ltrim($relative,'/');
    $uploadsRoot=realpath(BASE_PATH.'/storage/uploads');
    $real=is_file($file)?realpath($file):false;
    if(!$uploadsRoot || !$real || !str_starts_with($real,$uploadsRoot.DIRECTORY_SEPARATOR)) return null;
    return $real;
}
function website_video_url(): ?string { return website_media_file('website_video_path') ? url('/site-media/video') : null; }
function website_video_poster_url(): ?string { return website_media_file('website_video_poster_path') ? url('/site-media/poster') : null; }
function website_showcase_image_url(): ?string { return website_media_file('website_showcase_image_path') ? url('/site-media/showcase') : null; }
function website_about_image_url(): ?string { return website_media_file('website_about_image_path') ? url('/site-media/about-image') : null; }
function website_story_video_url(int $id): string { return url('/site-media/story/'.$id); }
function website_story_poster_url(int $id): string { return url('/site-media/story-poster/'.$id); }

function product_image_url(?string $path): ?string
{
    if (!$path) return null;
    return base_url('storage/uploads/' . ltrim($path, '/'));
}
function product_card_image(?string $path): string
{
    return $path ? (string)product_image_url($path) : asset('images/product-placeholder.svg');
}

function business_logo_path(): ?string
{
    $path=trim((string)setting('business_logo',''));
    return $path!=='' ? $path : null;
}
function business_logo_url(): ?string
{
    $path=business_logo_path();
    return $path ? product_image_url($path) : null;
}

function customer_tax_field_enabled(): bool
{
    return setting('customer_tax_field_enabled','0') === '1';
}

function product_generated_barcode(int $productId): string
{
    return 'SP'.str_pad((string)$productId,10,'0',STR_PAD_LEFT);
}

function normalize_whatsapp_phone(?string $phone): ?string
{
    $digits=preg_replace('/\D+/', '', (string)$phone) ?? '';
    if($digits==='') return null;
    if(str_starts_with($digits,'00')) $digits=substr($digits,2);
    // Cameroon-friendly default: local numbers are normally 9 digits.
    if(strlen($digits)===9) $digits='237'.$digits;
    if(strlen($digits)<10 || strlen($digits)>15) return null;
    return $digits;
}

function whatsapp_link(?string $phone, string $message): ?string
{
    $normalized=normalize_whatsapp_phone($phone);
    if(!$normalized) return null;
    return 'https://wa.me/'.$normalized.'?text='.rawurlencode($message);
}

function manifest_url(): string { return base_url('manifest.webmanifest'); }
function sw_url(): string { return base_url('service-worker.js'); }
function csrf_field(): string { return CSRF::field(); }
function csrf_token(): string { return CSRF::token(); }
function redirect(string $to): never { header('Location: ' . $to); exit; }
function current_user(): ?array { return Auth::user(); }
function is_ajax(): bool { return strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest' || str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json'); }
function json_response(array $data, int $status = 200): never { $data=smartpos_translate_response($data); http_response_code($status); header('Content-Type: application/json; charset=utf-8'); echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
function flash(string $key, ?string $value = null) { if($value !== null) return Session::flash($key,$value); $msg=Session::flash($key); return is_string($msg)?smartpos_translate_phrase($msg):$msg; }
function old(string $key, $default = '') { return $_SESSION['_old'][$key] ?? $default; }
function money($amount, ?string $currency = null): string
{
    $currency ??= setting('currency', 'XAF');
    $n = (float)$amount;
    if ($currency === 'USD') return '$' . number_format($n, 2);
    if ($currency === 'EUR') return number_format($n, 2, ',', ' ') . ' €';
    return number_format($n, 0, '.', ' ') . ' XAF';
}
function short_money($amount): string
{
    $currency = setting('currency', 'XAF');
    if ($currency === 'XAF') return number_format((float)$amount, 0, '.', ' ') . ' F';
    return money($amount, $currency);
}
function setting(string $key, $default = null)
{
    static $settings = null;
    if ($settings === null) {
        $settings = [];
        try {
            if (!app_config()['installed']) return $default;
            foreach (Database::instance()->rows('SELECT setting_key, setting_value FROM settings') as $row) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable) { $settings = []; }
    }
    return $settings[$key] ?? $default;
}
function feature(string $key, bool $default = false): bool
{
    $value = setting('feature_' . $key, $default ? '1' : '0');
    return in_array((string)$value, ['1','true','on','yes'], true);
}
function business_mode(): string { return (string)setting('business_mode', 'retail'); }
function interface_mode(): string { return (string)setting('interface_mode', 'simple'); }

function smartpos_themes(): array
{
    // Bright, contemporary palettes shared by the POS and the customer website.
    // Every theme keeps strong contrast so buttons remain obvious to first-time users.
    return [
        'ritzy_rose' => ['name'=>'Ritzy Rose','description'=>'Rose pink, navy and pearl white','primary'=>'#F23F86','primary2'=>'#FF5B98','soft'=>'#FFF1F7','ink'=>'#1B2233','muted'=>'#687289','line'=>'#E8EAF0','bg'=>'#F7F9FC','navy'=>'#0B1428','rgb'=>'242,63,134'],
        'sapphire_luxe' => ['name'=>'Sapphire Luxe','description'=>'Electric sapphire, indigo and ice white','primary'=>'#315EF8','primary2'=>'#6D5DFB','soft'=>'#EEF3FF','ink'=>'#162033','muted'=>'#64708A','line'=>'#E2E8F3','bg'=>'#F6F8FD','navy'=>'#0D1830','rgb'=>'49,94,248'],
        'emerald_noir' => ['name'=>'Emerald Noir','description'=>'Emerald green, charcoal and clean ivory','primary'=>'#0EA97A','primary2'=>'#087F67','soft'=>'#ECFBF5','ink'=>'#142820','muted'=>'#60736B','line'=>'#DCEBE4','bg'=>'#F6FAF8','navy'=>'#0B211A','rgb'=>'14,169,122'],
        'royal_plum' => ['name'=>'Royal Plum','description'=>'Royal violet, magenta and soft lilac','primary'=>'#7C4DFF','primary2'=>'#C13BCE','soft'=>'#F7F1FF','ink'=>'#251B32','muted'=>'#71677E','line'=>'#E9E0F1','bg'=>'#FAF8FD','navy'=>'#21142D','rgb'=>'124,77,255'],
        'coral_night' => ['name'=>'Coral Night','description'=>'Modern coral, warm orange and midnight blue','primary'=>'#FF5C67','primary2'=>'#FF8A5B','soft'=>'#FFF1F0','ink'=>'#20283A','muted'=>'#6D7588','line'=>'#ECE4E2','bg'=>'#FBF8F7','navy'=>'#111A2E','rgb'=>'255,92,103'],
        'aqua_electric' => ['name'=>'Aqua Electric','description'=>'Aqua cyan, ocean blue and bright white','primary'=>'#08A9C7','primary2'=>'#2786F5','soft'=>'#ECFBFE','ink'=>'#14293A','muted'=>'#647585','line'=>'#DDEAF0','bg'=>'#F5FAFC','navy'=>'#0B2133','rgb'=>'8,169,199'],
        'neon_orchid' => ['name'=>'Neon Orchid','description'=>'Luminous orchid, hot pink and deep ink','primary'=>'#B026FF','primary2'=>'#FF3CAC','soft'=>'#FAF0FF','ink'=>'#25152E','muted'=>'#74637D','line'=>'#EBDDF0','bg'=>'#FBF8FD','navy'=>'#190B25','rgb'=>'176,38,255'],
        'electric_indigo' => ['name'=>'Electric Indigo','description'=>'Clean indigo glow with vivid violet accents','primary'=>'#4F46E5','primary2'=>'#8B5CF6','soft'=>'#F0F0FF','ink'=>'#1E2140','muted'=>'#6B6F8D','line'=>'#E2E3F3','bg'=>'#F8F8FE','navy'=>'#11142D','rgb'=>'79,70,229'],
        'aurora_cyan' => ['name'=>'Aurora Cyan','description'=>'Bright cyan flowing into modern mint','primary'=>'#00B8F5','primary2'=>'#00D6A3','soft'=>'#EAFBFF','ink'=>'#102D38','muted'=>'#607B84','line'=>'#D9EDF1','bg'=>'#F5FBFC','navy'=>'#07242F','rgb'=>'0,184,245'],
        'hyper_fuchsia' => ['name'=>'Hyper Fuchsia','description'=>'Fashion fuchsia with premium violet depth','primary'=>'#FF2D95','primary2'=>'#7C3AED','soft'=>'#FFF0F8','ink'=>'#2E1830','muted'=>'#7B647B','line'=>'#F0DDE9','bg'=>'#FCF8FB','navy'=>'#211029','rgb'=>'255,45,149'],
        'laser_blue' => ['name'=>'Laser Blue','description'=>'Laser blue, digital teal and crisp white','primary'=>'#007CF0','primary2'=>'#00C9B7','soft'=>'#EAF7FF','ink'=>'#10273B','muted'=>'#61798D','line'=>'#D9E9F2','bg'=>'#F5FAFD','navy'=>'#071E33','rgb'=>'0,124,240'],
        'ruby_glow' => ['name'=>'Ruby Glow','description'=>'Vibrant ruby with soft rose highlights','primary'=>'#F43F5E','primary2'=>'#FB7185','soft'=>'#FFF0F2','ink'=>'#321A20','muted'=>'#81686D','line'=>'#F0DEE1','bg'=>'#FDF8F9','navy'=>'#2A1017','rgb'=>'244,63,94'],
        'solar_amber' => ['name'=>'Solar Amber','description'=>'Glowing amber with energetic tangerine','primary'=>'#F59E0B','primary2'=>'#F97316','soft'=>'#FFF7E8','ink'=>'#352513','muted'=>'#806F5C','line'=>'#EFE4D2','bg'=>'#FCFAF6','navy'=>'#2A1A09','rgb'=>'245,158,11'],
        'arctic_mint' => ['name'=>'Arctic Mint','description'=>'Fresh mint, turquoise and near-black teal','primary'=>'#10B981','primary2'=>'#2DD4BF','soft'=>'#EBFCF6','ink'=>'#123129','muted'=>'#627B74','line'=>'#D9ECE6','bg'=>'#F5FBF9','navy'=>'#08251F','rgb'=>'16,185,129'],
        'cosmic_violet' => ['name'=>'Cosmic Violet','description'=>'Violet glow blended with polished pink','primary'=>'#8B5CF6','primary2'=>'#EC4899','soft'=>'#F6F0FF','ink'=>'#281D3A','muted'=>'#766A84','line'=>'#E8DFF1','bg'=>'#FAF8FD','navy'=>'#1B112B','rgb'=>'139,92,246'],
        'glacier_teal' => ['name'=>'Glacier Teal','description'=>'Deep teal with an icy cyan glow','primary'=>'#0F9D91','primary2'=>'#22D3EE','soft'=>'#ECFBFA','ink'=>'#123033','muted'=>'#637C7E','line'=>'#DAEBEC','bg'=>'#F6FBFB','navy'=>'#08272B','rgb'=>'15,157,145'],
        'electric_lime' => ['name'=>'Electric Lime','description'=>'Modern lime energy grounded by forest ink','primary'=>'#65A30D','primary2'=>'#84CC16','soft'=>'#F4FBEA','ink'=>'#223016','muted'=>'#6D7A63','line'=>'#E2EBD8','bg'=>'#F9FBF6','navy'=>'#152109','rgb'=>'101,163,13'],
        'midnight_gold' => ['name'=>'Midnight Gold','description'=>'Premium digital gold over midnight navy','primary'=>'#D4A72C','primary2'=>'#F5C84C','soft'=>'#FFF8E7','ink'=>'#302815','muted'=>'#7A715C','line'=>'#ECE4D1','bg'=>'#FCFAF5','navy'=>'#171406','rgb'=>'212,167,44'],
        'cherry_neon' => ['name'=>'Cherry Neon','description'=>'High-impact cherry red with pink neon lift','primary'=>'#E11D48','primary2'=>'#FF4D8D','soft'=>'#FFF0F4','ink'=>'#321922','muted'=>'#816671','line'=>'#EFDDE3','bg'=>'#FDF8FA','navy'=>'#290E17','rgb'=>'225,29,72'],
        'cobalt_pulse' => ['name'=>'Cobalt Pulse','description'=>'Cobalt blue pulsing into luminous cyan','primary'=>'#2563EB','primary2'=>'#06B6D4','soft'=>'#EDF4FF','ink'=>'#152845','muted'=>'#64758E','line'=>'#DCE6F2','bg'=>'#F6F9FD','navy'=>'#0A1C36','rgb'=>'37,99,235'],
        'peach_flame' => ['name'=>'Peach Flame','description'=>'Warm coral-peach with a modern golden glow','primary'=>'#FF6B6B','primary2'=>'#FFB347','soft'=>'#FFF2EE','ink'=>'#35201E','muted'=>'#816C68','line'=>'#EFE0DC','bg'=>'#FCF9F7','navy'=>'#291411','rgb'=>'255,107,107'],
    ];
}
function color_theme(): string
{
    $theme=(string)setting('color_theme','ritzy_rose');
    return array_key_exists($theme,smartpos_themes()) ? $theme : 'ritzy_rose';
}
function theme_palette(?string $theme=null): array
{
    $themes=smartpos_themes(); $theme=$theme ?: color_theme();
    return $themes[$theme] ?? $themes['ritzy_rose'];
}
function theme_meta_color(): string { return (string)theme_palette()['primary']; }
function language(): string { return current_user()['language'] ?? (string)setting('language', 'fr'); }
function t(string $key, array $replace = []): string
{
    static $tr = null;
    if ($tr === null) $tr = require BASE_PATH . '/app/Helpers/translations.php';
    $lang = language();
    $text = $tr[$lang][$key] ?? $tr['en'][$key] ?? $key;
    foreach ($replace as $k => $v) $text = str_replace(':' . $k, (string)$v, $text);
    return $text;
}
function view(string $name, array $data = []): void
{
    $file = BASE_PATH . '/views/' . str_replace('.', '/', $name) . '.php';
    if (!is_file($file)) throw new RuntimeException('View not found: ' . $name);
    extract($data, EXTR_SKIP);
    ob_start();
    require $file;
    $html = (string)ob_get_clean();
    echo smartpos_translate_html($html);
}
function render(string $name, array $data = []): void
{
    ob_start(); view($name, $data); $content = ob_get_clean();
    view('layouts/app', array_merge($data, compact('content')));
}
function active_route(string $prefix): bool
{
    $route = '/' . trim((string)($_GET['route'] ?? '/'), '/');
    return $route === $prefix;
}
function code(string $prefix): string { return $prefix . '-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6)); }
function today_range(): array { return [date('Y-m-d 00:00:00'), date('Y-m-d 23:59:59')]; }
function audit(string $action, string $entity, ?int $entityId = null, array $meta = []): void
{
    try {
        Database::instance()->insert('audit_logs', [
            'user_id' => Auth::id(), 'action' => $action, 'entity_type' => $entity,
            'entity_id' => $entityId, 'details_json' => $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable) {}
}
function human_order_status(string $status): string
{
    $label=[
        'open' => 'ORDERING', 'sent' => 'BEING PREPARED', 'preparing' => 'BEING PREPARED',
        'ready' => 'READY TO SERVE', 'served' => 'SERVED', 'wants_bill' => 'WANTS BILL',
        'waiting_payment' => 'WAITING PAYMENT', 'paid' => 'PAID', 'cancelled' => 'CANCELLED'
    ][$status] ?? strtoupper(str_replace('_', ' ', $status));
    return smartpos_translate_phrase($label);
}
function human_table_status(?array $order): array
{
    if (!$order) return [smartpos_translate_phrase('FREE'), 'green'];
    $result=match ($order['status']) {
        'open' => ['ORDERING', 'blue'], 'sent','preparing' => ['BEING PREPARED', 'blue'],
        'ready' => ['READY', 'orange'], 'served' => ['SERVED', 'blue'], 'wants_bill','waiting_payment' => ['WANTS BILL', 'red'],
        default => ['SERVING', 'blue']
    };
    $result[0]=smartpos_translate_phrase($result[0]); return $result;
}
function payment_label(string $method): string
{
    $label=['cash'=>'Cash','momo'=>'MTN MoMo','orange'=>'Orange Money','card'=>'Card','bank'=>'Bank Transfer','credit'=>'Pay Later','voucher'=>'Voucher'][$method] ?? ucfirst($method);
    return smartpos_translate_phrase($label);
}
function default_stock_location(): int
{
    try {
        $configured=(int)setting('default_stock_location_id','0');
        if($configured>0){
            $valid=(int)(Database::instance()->value('SELECT id FROM stock_locations WHERE id=? AND is_active=1 LIMIT 1',[$configured]) ?: 0);
            if($valid>0) return $valid;
        }
        return (int)(Database::instance()->value('SELECT id FROM stock_locations WHERE is_default=1 AND is_active=1 ORDER BY id LIMIT 1') ?: 1);
    } catch (Throwable) { return 1; }
}
function location_by_type(string $type, ?int $fallback = null): int
{
    try { return (int)(Database::instance()->value('SELECT id FROM stock_locations WHERE location_type=? AND is_active=1 ORDER BY id LIMIT 1', [$type]) ?: ($fallback ?? default_stock_location())); }
    catch (Throwable) { return $fallback ?? default_stock_location(); }
}
function enabled_payment_methods(): array
{
    $all=['cash'=>'Cash','momo'=>'MTN MoMo','orange'=>'Orange Money','card'=>'Card','bank'=>'Bank Transfer','credit'=>'Pay Later'];
    $out=[]; foreach($all as $k=>$v) if (setting('payment_'.$k, $k==='cash'?'1':'0')==='1') $out[$k]=$v; return $out;
}
function enabled_tender_methods(): array
{
    $m=enabled_payment_methods(); unset($m['credit']); return $m;
}
function debt_allowed(): bool
{
    return feature('debts') && setting('allow_debt','1')==='1';
}

function walk_in_customer_id(): int
{
    try {
        $db=Database::instance();
        $configured=(int)setting('walk_in_customer_id','0');
        if($configured>0){
            $valid=(int)($db->value('SELECT id FROM customers WHERE id=? AND is_active=1 LIMIT 1',[$configured]) ?: 0);
            if($valid>0) return $valid;
        }
        $existing=(int)($db->value("SELECT id FROM customers WHERE name='Walk-in Customer' AND is_active=1 ORDER BY id LIMIT 1") ?: 0);
        if($existing<=0){
            $existing=$db->insert('customers',['name'=>'Walk-in Customer','notes'=>'System customer used for anonymous / walk-in POS sales.','is_active'=>1]);
        }
        $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('walk_in_customer_id',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)",[(string)$existing]);
        $default=(int)setting('default_customer_id','0');
        if($default<=0) $db->query("INSERT INTO settings(setting_key,setting_value) VALUES('default_customer_id',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)",[(string)$existing]);
        return $existing;
    } catch (Throwable) { return 0; }
}
function is_walk_in_customer(?int $customerId): bool
{
    return $customerId!==null && $customerId>0 && $customerId===walk_in_customer_id();
}

function birthday_reminder_days(): int
{
    $days=(int)setting('birthday_reminder_days','7');
    return max(0,min(60,$days));
}
function upcoming_customer_birthdays(?int $days = null, int $limit = 50): array
{
    if(setting('birthday_reminders','1')!=='1') return [];
    $days=$days===null?birthday_reminder_days():max(0,min(366,$days));
    $limit=max(1,min(250,$limit));
    try {
        $db=Database::instance();
        $walkIn=walk_in_customer_id();
        $params=[]; $where="birthday IS NOT NULL AND is_active=1";
        if($walkIn>0){ $where.=" AND id<>?"; $params[]=$walkIn; }
        $rows=$db->rows("SELECT id,name,phone,email,birthday FROM customers WHERE {$where} ORDER BY name",$params);
        $today=new DateTimeImmutable('today'); $out=[];
        foreach($rows as $row){
            $raw=(string)($row['birthday']??''); if($raw==='') continue;
            try{$born=new DateTimeImmutable($raw);}catch(Throwable){continue;}
            $month=(int)$born->format('n'); $day=(int)$born->format('j');
            $year=(int)$today->format('Y');
            $next=(new DateTimeImmutable(sprintf('%04d-%02d-01',$year,$month)))->modify('+'.($day-1).' days');
            if($next<$today) $next=(new DateTimeImmutable(sprintf('%04d-%02d-01',$year+1,$month)))->modify('+'.($day-1).' days');
            $until=(int)$today->diff($next)->format('%a'); if($until>$days) continue;
            $turning=max(0,(int)$next->format('Y')-(int)$born->format('Y'));
            $label=$until===0?'Today':($until===1?'Tomorrow':'In '.$until.' days');
            $row['next_birthday']=$next->format('Y-m-d'); $row['days_until']=$until; $row['reminder_label']=$label; $row['turning_age']=$turning;
            $out[]=$row;
        }
        usort($out,fn($a,$b)=>($a['days_until']<=>$b['days_until']) ?: strcasecmp((string)$a['name'],(string)$b['name']));
        return array_slice($out,0,$limit);
    } catch(Throwable) { return []; }
}
function role_home_label(string $role): string
{
    $label=['waiter'=>'My Tables','bartender'=>'Bar Orders','chef'=>'Kitchen','hookah'=>'Hookah','cashier'=>'Payments','storekeeper'=>'Store Work','customer_care'=>'Customer Care'][$role] ?? 'Home';
    return smartpos_translate_phrase($label);
}


function format_qty($qty, int $maxDecimals = 3): string
{
    $n=(float)$qty;
    if(abs($n-round($n))<0.000001) return number_format($n,0,'.',' ');
    return rtrim(rtrim(number_format($n,$maxDecimals,'.',' '),'0'),'.');
}
function variance_label($difference): string
{
    $d=round((float)$difference,2);
    $label=abs($d)<0.01 ? 'BALANCED' : ($d<0 ? 'SHORTAGE' : 'OVERAGE');
    return smartpos_translate_phrase($label);
}
function variance_class($difference): string
{
    $d=round((float)$difference,2);
    if(abs($d)<0.01) return 'balanced';
    return $d<0 ? 'shortage' : 'overage';
}
function role_more_sections(): array
{
    $role=(string)(current_user()['role']??''); $mode=business_mode(); $sections=[];
    $add=function(string $section,string $label,string $href) use (&$sections): void { $sections[$section]??=[]; $sections[$section][]=[$label,$href]; };
    if(in_array($role,['admin','manager'],true)){
        if(in_array($mode,['hospitality','hybrid'],true)){
            $add('Operations','Bar Counter','/tables');
            if(feature('kitchen'))$add('Operations','Kitchen','/station/kitchen');
            if(feature('bar'))$add('Operations','Bar Station','/station/bar');
            if(feature('hookah'))$add('Operations','Hookah','/station/hookah');
            if(feature('reservations'))$add('Operations','Reservations','/reservations');
            $add('Operations','Manage Tables','/tables/manage');
        }
        if(in_array($mode,['retail','hybrid'],true)){$add('Operations','New Sale','/sell');if(feature('layaway'))$add('Operations','Layaway Payments','/layaways');$add('Operations','Returns','/returns');}
        $add('Operations','Refund Approvals','/refunds');
        $add('Business','Products / Menu','/products'); $add('Business','Categories','/categories'); $add('Business','Purchases','/purchases'); $add('Business','Suppliers','/suppliers');
        $add('Business','Stock','/stock'); $add('Business','Stock Places','/stock/locations'); $add('Business','Expenses','/expenses'); $add('Business','Accounts','/accounts');
        if(feature('customer_care',true)){$add('People','Customers','/customers');$add('People','Customer Care','/customer-care');$add('People','Campaigns','/campaigns');$add('People','WhatsApp Broadcast','/whatsapp-broadcasts');}
        if(feature('debts'))$add('People','Debts','/debts'); if(feature('vouchers'))$add('People','Vouchers','/vouchers'); $add('People','Staff','/staff');
        $add('Website','View Website','/'); $add('Website','Website Orders','/website-orders'); $add('Website','Website Messages','/website-messages'); if($role==='admin')$add('Website','Website Setup','/site/setup');
        $add('Loyalty','Fidélité & Points','/loyalty');
        $add('Loyalty','Paliers VIP','/loyalty/tiers');
        $add('Loyalty','Règles de Points','/loyalty/rules');
        $add('Loyalty','Récompenses','/loyalty/rewards');
        $add('Catalogue','Attributs & Nuancier','/attributes');
        $add('Catalogue','Arborescence Catégories','/category-hierarchy');
        $add('Management','Shift Reconciliation','/shifts'); $add('Management','Storekeeper Reconciliation','/stock-reconciliations'); $add('Management','Accounting Reports','/reports/accounting'); $add('Management','Stock Reports','/reports/stock'); $add('Management','All Reports','/reports'); $add('Management','Advanced Features','/advanced');
        if($role==='admin')$add('Management','Settings','/settings');
    } elseif($role==='accountant'){
        $add('Accounting','Shift Reconciliation','/shifts');$add('Accounting','Storekeeper Reconciliation','/stock-reconciliations');if(feature('layaway'))$add('Accounting','Layaway Payments','/layaways');$add('Accounting','Accounting Reports','/reports/accounting');$add('Accounting','Stock Reports','/reports/stock');$add('Accounting','Accounts','/accounts');$add('Accounting','Expenses','/expenses');$add('Accounting','Refund Approvals','/refunds');$add('Accounting','All Reports','/reports');$add('Accounting','Advanced Accounting','/advanced?section=accounting');
    } elseif($role==='storekeeper'){
        foreach([['Store Home','/storekeeper'],['My Stock Shift','/storekeeper/shift'],['My Reconciliations','/storekeeper/history'],['Products / Menu','/products'],['Categories','/categories'],['Receive Stock','/purchases/new'],['Purchases','/purchases'],['Suppliers','/suppliers'],['Stock','/stock'],['Stock Places','/stock/locations'],['Count Stock','/stock/count'],['Move Stock','/stock/transfer'],['Wastage / Breakage','/stock/loss'],['Stock Reports','/reports/stock']] as $x)$add('Stock Work',$x[0],$x[1]);
    } elseif($role==='cashier'){
        $add('My Work','My Shift','/cashier/shift');$add('My Work','Website Orders','/website-orders');
        if(in_array($mode,['retail','hybrid'],true)){$add('My Work','New Sale','/sell');if(feature('layaway'))$add('My Work','Layaway Payments','/layaways');$add('My Work','Held Sales','/held-sales');$add('My Work','Return Request','/returns');}
        if(in_array($mode,['hospitality','hybrid'],true)){$add('My Work','Payments','/cashier');$add('My Work','Refunds','/refunds');}
        $add('People','Customers','/customers'); if(feature('debts'))$add('People','Debts','/debts'); if(feature('vouchers'))$add('People','Vouchers','/vouchers');
    } elseif($role==='waiter'){
        $add('My Work','My Tables','/tables');$add('My Work','Online Menu Orders','/website-orders?channel=hospitality');$add('My Work','My Orders','/orders');$add('People','Customers','/customers');if(feature('reservations'))$add('My Work','Reservations','/reservations');
    } elseif($role==='customer_care'){
        $add('Customer Care','Customer Care','/customer-care');$add('Customer Care','Website Orders','/website-orders');$add('Customer Care','Website Messages','/website-messages');$add('Customer Care','Customers','/customers');$add('Customer Care','WhatsApp Broadcast','/whatsapp-broadcasts');if(feature('layaway'))$add('Customer Care','Layaway Payments','/layaways');$add('Customer Care','Campaigns','/campaigns');if(feature('debts'))$add('Customer Care','Debts','/debts');if(feature('vouchers'))$add('Customer Care','Vouchers','/vouchers');
    } elseif(in_array($role,['bartender','chef','hookah'],true)){
        $station=$role==='bartender'?'bar':($role==='chef'?'kitchen':'hookah');$add('My Work',ucfirst($station).' Orders','/station/'.$station);$add('My Work','Ready','/station/'.$station.'?status=ready');
    }
    $add('Account','Messages','/messages'); $add('Account','My Profile','/profile'); $add('Account','Sign Out','/logout');
    return $sections;
}

/** Generate a self-contained Code 128-B SVG for printable Stocky-style barcode labels. */
function code128_svg(string $text, int $barHeight = 54, int $module = 2): string
{
    $text = preg_replace('/[^\x20-\x7E]/', '', $text) ?? '';
    if ($text === '') return '';
    $patterns = [
        '212222','222122','222221','121223','121322','131222','122213','122312','132212','221213','221312','231212',
        '112232','122132','122231','113222','123122','123221','223211','221132','221231','213212','223112','312131',
        '311222','321122','321221','312212','322112','322211','212123','212321','232121','111323','131123','131321',
        '112313','132113','132311','211313','231113','231311','112133','112331','132131','113123','113321','133121',
        '313121','211331','231131','213113','213311','213131','311123','311321','331121','312113','312311','332111',
        '314111','221411','431111','111224','111422','121124','121421','141122','141221','112214','112412','122114',
        '122411','142112','142211','241211','221114','413111','241112','134111','111242','121142','121241','114212',
        '124112','124211','411212','421112','421211','212141','214121','412121','111143','111341','131141','114113',
        '114311','411113','411311','113141','114131','311141','411131','211412','211214','211232','2331112'
    ];
    $codes=[104]; $checksum=104; $pos=1;
    foreach(str_split($text) as $ch){ $c=ord($ch)-32; $codes[]=$c; $checksum += $c*$pos; $pos++; }
    $codes[]=$checksum%103; $codes[]=106;
    $quiet=10*$module; $width=$quiet*2;
    foreach($codes as $c){ foreach(str_split($patterns[$c]) as $w) $width += ((int)$w)*$module; }
    $svg='<svg xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Barcode '.e($text).'" width="'.$width.'" height="'.($barHeight+24).'" viewBox="0 0 '.$width.' '.($barHeight+24).'">';
    $svg.='<rect width="100%" height="100%" fill="white"/>';
    $x=$quiet;
    foreach($codes as $c){ $black=true; foreach(str_split($patterns[$c]) as $w){ $px=((int)$w)*$module; if($black)$svg.='<rect x="'.$x.'" y="0" width="'.$px.'" height="'.$barHeight.'" fill="black"/>'; $x += $px; $black=!$black; } }
    $svg.='<text x="'.($width/2).'" y="'.($barHeight+18).'" text-anchor="middle" font-family="monospace" font-size="12">'.e($text).'</text></svg>';
    return $svg;
}

