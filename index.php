<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';

if(!app_config()['installed']) { header('Location: '.base_url('install.php')); exit; }
date_default_timezone_set(app_config()['app_timezone'] ?? 'Africa/Douala');

use SmartPOS\Core\Router;
use SmartPOS\Controllers\AuthController;
use SmartPOS\Controllers\DashboardController;
use SmartPOS\Controllers\RetailController;
use SmartPOS\Controllers\HospitalityController;
use SmartPOS\Controllers\StationController;
use SmartPOS\Controllers\CashierController;
use SmartPOS\Controllers\CatalogController;
use SmartPOS\Controllers\StockController;
use SmartPOS\Controllers\PeopleController;
use SmartPOS\Controllers\PurchaseController;
use SmartPOS\Controllers\ExpenseController;
use SmartPOS\Controllers\ReportsController;
use SmartPOS\Controllers\SettingsController;
use SmartPOS\Controllers\MoreController;
use SmartPOS\Controllers\SearchController;
use SmartPOS\Controllers\ReservationController;
use SmartPOS\Controllers\AccountController;
use SmartPOS\Controllers\CampaignController;
use SmartPOS\Controllers\RefundController;
use SmartPOS\Controllers\ShiftController;
use SmartPOS\Controllers\AdvancedController;
use SmartPOS\Controllers\ProfileController;
use SmartPOS\Controllers\MessageController;
use SmartPOS\Controllers\StorekeeperController;
use SmartPOS\Controllers\StockReconciliationController;
use SmartPOS\Controllers\LayawayController;
use SmartPOS\Controllers\WhatsAppBroadcastController;
use SmartPOS\Controllers\SiteController;
use SmartPOS\Controllers\WebsiteOrderController;
use SmartPOS\Controllers\WebsiteMessageController;
use SmartPOS\Controllers\LoyaltyController;
use SmartPOS\Controllers\AttributesController;
$r=new Router();
$r->get('/',[SiteController::class,'home']); $r->get('/site-media/video',[SiteController::class,'video']); $r->get('/site-media/poster',[SiteController::class,'poster']); $r->get('/site-media/showcase',[SiteController::class,'showcase']); $r->get('/site-media/about-image',[SiteController::class,'aboutImage']); $r->get('/site-media/story/{id}',[SiteController::class,'storyVideo']); $r->get('/site-media/story-poster/{id}',[SiteController::class,'storyPoster']); $r->get('/shop',[SiteController::class,'shop']); $r->get('/menu',[SiteController::class,'menu']); $r->get('/my-order',[SiteController::class,'myOrder']); $r->get('/site-product/{id}',[SiteController::class,'product']); $r->post('/quick-order',[SiteController::class,'quickOrder']); $r->get('/cart',[SiteController::class,'cart']); $r->post('/cart/add',[SiteController::class,'addCart']); $r->post('/cart/update',[SiteController::class,'updateCart']); $r->get('/checkout',[SiteController::class,'checkout']); $r->post('/checkout',[SiteController::class,'placeOrder']); $r->get('/about',[SiteController::class,'about']); $r->get('/contact',[SiteController::class,'contact']); $r->post('/contact',[SiteController::class,'sendMessage']); $r->post('/site-language',[SiteController::class,'language']);
$r->get('/login',[AuthController::class,'loginForm']); $r->post('/login',[AuthController::class,'login']); $r->get('/logout',[AuthController::class,'logout']); $r->post('/language',[AuthController::class,'language']);
$r->get('/dashboard',[DashboardController::class,'index']); $r->get('/search',[SearchController::class,'index']);

$r->get('/storekeeper',[StorekeeperController::class,'index']); $r->get('/storekeeper/shift',[StorekeeperController::class,'shift']); $r->post('/storekeeper/shift/start',[StorekeeperController::class,'startShift']); $r->get('/storekeeper/shift/close',[StorekeeperController::class,'closeForm']); $r->post('/storekeeper/shift/close',[StorekeeperController::class,'closeShift']); $r->get('/storekeeper/history',[StorekeeperController::class,'history']);
$r->get('/stock-reconciliations',[StockReconciliationController::class,'index']); $r->get('/stock-reconciliations/{id}',[StockReconciliationController::class,'show']); $r->post('/stock-reconciliations/{id}/reconcile',[StockReconciliationController::class,'reconcile']); $r->get('/stock-reconciliations/{id}/print',[StockReconciliationController::class,'print']);

$r->get('/layaways',[LayawayController::class,'index']); $r->get('/layaways/{id}',[LayawayController::class,'show']); $r->post('/layaways/{id}/payment',[LayawayController::class,'pay']); $r->post('/layaways/{id}/collect',[LayawayController::class,'collect']); $r->get('/layaways/{id}/print',[LayawayController::class,'print']); $r->get('/layaways/{id}/payment-receipt/{batchId}',[LayawayController::class,'paymentReceipt']);

$r->get('/sell',[RetailController::class,'sell']); $r->post('/sell/customer',[RetailController::class,'selectCustomer']); $r->post('/sell/add',[RetailController::class,'add']); $r->post('/sell/update',[RetailController::class,'updateCart']); $r->post('/sell/clear',[RetailController::class,'clear']); $r->post('/sell/hold',[RetailController::class,'hold']); $r->get('/held-sales',[RetailController::class,'held']); $r->get('/held-sales/resume/{id}',[RetailController::class,'resume']); $r->get('/sell/payment',[RetailController::class,'payment']); $r->post('/sell/checkout',[RetailController::class,'checkout']); $r->get('/receipt/sale/{id}',[RetailController::class,'receipt']); $r->get('/returns',[RetailController::class,'returns']); $r->post('/returns/process',[RetailController::class,'processReturn']);

$r->get('/tables',[HospitalityController::class,'tables']); $r->get('/tables/manage',[HospitalityController::class,'manageTables']); $r->post('/tables/manage',[HospitalityController::class,'saveTable']); $r->get('/tables/open/{id}',[HospitalityController::class,'openTableForm']); $r->post('/tables/open',[HospitalityController::class,'openTable']); $r->post('/orders/counter',[HospitalityController::class,'counter']); $r->get('/orders',[HospitalityController::class,'orders']); $r->get('/hospitality/order/{id}',[HospitalityController::class,'order']); $r->post('/orders/add-item',[HospitalityController::class,'addItem']); $r->post('/orders/update-item',[HospitalityController::class,'updateItem']); $r->post('/orders/remove-item',[HospitalityController::class,'removeItem']); $r->post('/orders/discount',[HospitalityController::class,'applyDiscount']); $r->post('/orders/note',[HospitalityController::class,'updateNote']); $r->post('/orders/send',[HospitalityController::class,'send']); $r->post('/orders/served',[HospitalityController::class,'markServed']); $r->post('/orders/request-payment',[HospitalityController::class,'requestPayment']); $r->post('/orders/cancel',[HospitalityController::class,'cancel']);
$r->get('/station/{station}',[StationController::class,'index']); $r->post('/station/start',[StationController::class,'start']); $r->post('/station/ready',[StationController::class,'ready']);

$r->get('/cashier',[CashierController::class,'index']); $r->get('/cashier/payment/{id}',[CashierController::class,'payment']); $r->post('/cashier/pay',[CashierController::class,'pay']); $r->get('/receipt/order/{id}',[CashierController::class,'receipt']); $r->get('/cashier/shift',[CashierController::class,'shift']); $r->post('/cashier/shift/start',[CashierController::class,'startShift']); $r->post('/cashier/shift/close',[CashierController::class,'closeShift']);

$r->post('/products/scan',[CatalogController::class,'scanLookup']); $r->get('/products',[CatalogController::class,'products']); $r->get('/products/new',[CatalogController::class,'form']); $r->get('/products/edit/{id}',[CatalogController::class,'form']); $r->post('/products/save',[CatalogController::class,'save']); $r->post('/products/gallery/delete/{id}',[CatalogController::class,'deleteGalleryImage']); $r->get('/products/label/{id}',[CatalogController::class,'label']); $r->get('/categories',[CatalogController::class,'categories']); $r->post('/categories/save',[CatalogController::class,'saveCategory']); $r->post('/categories/quick',[CatalogController::class,'quickCategory']); $r->get('/products/recipe/{id}',[CatalogController::class,'recipe']); $r->post('/products/recipe/add',[CatalogController::class,'addRecipe']); $r->post('/products/recipe/remove',[CatalogController::class,'removeRecipe']);
$r->get('/attributes',[AttributesController::class,'index']); $r->get('/attributes/new',[AttributesController::class,'new']); $r->get('/attributes/edit/{id}',[AttributesController::class,'edit']); $r->post('/attributes/save',[AttributesController::class,'save']); $r->post('/attributes/delete/{id}',[AttributesController::class,'delete']); $r->get('/attributes/{id}/values',[AttributesController::class,'values']); $r->post('/attributes/{id}/values/save',[AttributesController::class,'saveValue']); $r->post('/attributes/{id}/values/delete/{valueId}',[AttributesController::class,'deleteValue']); $r->get('/category-hierarchy',[AttributesController::class,'categoryTree']);
$r->get('/category-hierarchy/new',[AttributesController::class,'categoryNew']);
$r->get('/category-hierarchy/edit/{id}',[AttributesController::class,'categoryEdit']);
$r->post('/category-hierarchy/save',[AttributesController::class,'categorySave']);
$r->post('/category-hierarchy/delete/{id}',[AttributesController::class,'categoryDelete']);

// Administration fidélité : paliers, règles, récompenses
$r->get('/loyalty/tiers',[LoyaltyController::class,'tiers']);
$r->get('/loyalty/tiers/new',[LoyaltyController::class,'tierNew']);
$r->get('/loyalty/tiers/edit/{id}',[LoyaltyController::class,'tierEdit']);
$r->post('/loyalty/tiers/save',[LoyaltyController::class,'tierSave']);
$r->post('/loyalty/tiers/delete/{id}',[LoyaltyController::class,'tierDelete']);
$r->get('/loyalty/rules',[LoyaltyController::class,'rules']);
$r->get('/loyalty/rules/new',[LoyaltyController::class,'ruleNew']);
$r->get('/loyalty/rules/edit/{id}',[LoyaltyController::class,'ruleEdit']);
$r->post('/loyalty/rules/save',[LoyaltyController::class,'ruleSave']);
$r->post('/loyalty/rules/delete/{id}',[LoyaltyController::class,'ruleDelete']);
$r->get('/loyalty/rewards',[LoyaltyController::class,'rewards']);
$r->get('/loyalty/rewards/new',[LoyaltyController::class,'rewardNew']);
$r->get('/loyalty/rewards/edit/{id}',[LoyaltyController::class,'rewardEdit']);
$r->post('/loyalty/rewards/save',[LoyaltyController::class,'rewardSave']);
$r->post('/loyalty/rewards/delete/{id}',[LoyaltyController::class,'rewardDelete']);

$r->get('/stock',[StockController::class,'index']); $r->get('/stock/locations',[StockController::class,'locations']); $r->post('/stock/locations',[StockController::class,'saveLocation']); $r->get('/stock/transfer',[StockController::class,'transferForm']); $r->post('/stock/transfer',[StockController::class,'transfer']); $r->post('/stock/adjust',[StockController::class,'adjust']); $r->get('/stock/count',[StockController::class,'countForm']); $r->post('/stock/count',[StockController::class,'count']); $r->get('/stock/loss',[StockController::class,'lossForm']); $r->post('/stock/loss',[StockController::class,'loss']);
$r->get('/purchases',[PurchaseController::class,'index']); $r->get('/purchases/new',[PurchaseController::class,'create']); $r->post('/purchases',[PurchaseController::class,'store']); $r->get('/expenses',[ExpenseController::class,'index']); $r->post('/expenses',[ExpenseController::class,'store']);

$r->get('/customers',[PeopleController::class,'customers']); $r->post('/customers/save',[PeopleController::class,'saveCustomer']); $r->get('/customers/{id}',[PeopleController::class,'customer']); $r->get('/suppliers',[PeopleController::class,'suppliers']); $r->post('/suppliers/save',[PeopleController::class,'saveSupplier']); $r->get('/staff',[PeopleController::class,'staff']); $r->post('/staff/save',[PeopleController::class,'saveStaff']); $r->get('/customer-care',[PeopleController::class,'care']); $r->post('/customer-care/add',[PeopleController::class,'addCare']); $r->post('/customer-care/complete',[PeopleController::class,'completeCare']); $r->get('/debts',[PeopleController::class,'debts']); $r->post('/debts/payment',[PeopleController::class,'debtPayment']); $r->get('/vouchers',[PeopleController::class,'vouchers']); $r->post('/vouchers/create',[PeopleController::class,'createVoucher']); $r->post('/vouchers/cancel',[PeopleController::class,'cancelVoucher']); $r->get('/vouchers/print/{id}',[PeopleController::class,'printVoucher']); $r->post('/debts/note',[PeopleController::class,'debtNote']);

$r->get('/reservations',[ReservationController::class,'index']); $r->post('/reservations',[ReservationController::class,'store']); $r->post('/reservations/status',[ReservationController::class,'status']);
$r->get('/accounts',[AccountController::class,'index']); $r->post('/accounts/save',[AccountController::class,'save']); $r->post('/accounts/transaction',[AccountController::class,'transaction']);
$r->get('/campaigns',[CampaignController::class,'index']); $r->post('/campaigns',[CampaignController::class,'save']); $r->post('/campaigns/launch',[CampaignController::class,'launch']); $r->post('/campaigns/complete',[CampaignController::class,'complete']);
$r->get('/whatsapp-broadcasts',[WhatsAppBroadcastController::class,'index']); $r->post('/whatsapp-broadcasts',[WhatsAppBroadcastController::class,'create']); $r->get('/whatsapp-broadcasts/{id}',[WhatsAppBroadcastController::class,'show']); $r->get('/whatsapp-broadcasts/{id}/open/{recipientId}',[WhatsAppBroadcastController::class,'open']); $r->post('/whatsapp-broadcasts/{id}/recipient-status',[WhatsAppBroadcastController::class,'recipientStatus']); $r->post('/whatsapp-broadcasts/{id}/complete',[WhatsAppBroadcastController::class,'complete']);
$r->get('/shifts',[ShiftController::class,'index']); $r->get('/shifts/{id}',[ShiftController::class,'show']); $r->get('/shifts/{id}/stock/print',[ShiftController::class,'stockPrint']); $r->get('/shifts/{id}/print',[ShiftController::class,'printReconciliation']); $r->post('/shifts/{id}/reconcile',[ShiftController::class,'reconcile']);
$r->get('/refunds',[RefundController::class,'index']); $r->post('/refunds/request',[RefundController::class,'request']); $r->post('/refunds/{id}/review',[RefundController::class,'review']); $r->post('/refunds/{id}/execute',[RefundController::class,'execute']); $r->post('/refunds/process',[RefundController::class,'process']);
$r->get('/reports',[ReportsController::class,'index']); $r->get('/reports/daily',[ReportsController::class,'daily']); $r->get('/reports/accounting',[ReportsController::class,'accounting']); $r->get('/reports/stock',[ReportsController::class,'stock']); $r->get('/reports/stock-state',[ReportsController::class,'stock_state']); $r->get('/reports/stock-rotation',[ReportsController::class,'stock_rotation']); $r->get('/reports/stock-dormant',[ReportsController::class,'stock_dormant']); $r->get('/reports/stock-alerts',[ReportsController::class,'stock_alerts']); $r->get('/reports/stock-inventory',[ReportsController::class,'stock_inventory']); $r->get('/reports/hospitality',[ReportsController::class,'hospitality']); $r->get('/reports/customers',[ReportsController::class,'customers']); $r->get('/reports/cash',[ReportsController::class,'cash']); $r->get('/reports/audit',[ReportsController::class,'audit']); $r->get('/reports/export',[ReportsController::class,'export']);
$r->get('/advanced',[AdvancedController::class,'index']); $r->post('/advanced/action',[AdvancedController::class,'action']); $r->post('/advanced/products/import',[AdvancedController::class,'importProducts']); $r->post('/advanced/purchases/import',[AdvancedController::class,'importPurchases']); $r->get('/advanced/products/export',[AdvancedController::class,'exportProducts']); $r->get('/advanced/barcodes',[AdvancedController::class,'barcodeLabels']); $r->get('/advanced/backup',[AdvancedController::class,'backup']);
$r->get('/profile',[ProfileController::class,'index']); $r->post('/profile',[ProfileController::class,'save']);
$r->get('/messages',[MessageController::class,'index']); $r->get('/messages/{id}',[MessageController::class,'conversation']); $r->post('/messages/send',[MessageController::class,'send']);
$r->get('/website-orders',[WebsiteOrderController::class,'index']); $r->get('/website-orders/{id}',[WebsiteOrderController::class,'show']); $r->post('/website-orders/{id}/confirm',[WebsiteOrderController::class,'confirm']); $r->post('/website-orders/{id}/allocate',[WebsiteOrderController::class,'allocate']); $r->post('/website-orders/{id}/cancel',[WebsiteOrderController::class,'cancel']); $r->get('/website-orders/{id}/payment',[WebsiteOrderController::class,'payment']); $r->post('/website-orders/{id}/complete',[WebsiteOrderController::class,'complete']);
$r->get('/website-messages',[WebsiteMessageController::class,'index']); $r->get('/website-messages/{id}',[WebsiteMessageController::class,'show']); $r->post('/website-messages/{id}/resolve',[WebsiteMessageController::class,'resolve']);
$r->get('/site/setup',[SiteController::class,'setup']); $r->post('/site/setup',[SiteController::class,'saveSetup']); $r->post('/site/stories/add',[SiteController::class,'addStory']); $r->post('/site/stories/delete/{id}',[SiteController::class,'deleteStory']);
$r->get('/settings',[SettingsController::class,'index']); $r->post('/settings',[SettingsController::class,'save']); $r->get('/more',[MoreController::class,'index']);

$r->get('/loyalty',[LoyaltyController::class,'index']); $r->get('/loyalty/{id}',[LoyaltyController::class,'show']); $r->post('/loyalty/{id}/earn',[LoyaltyController::class,'earn']); $r->post('/loyalty/{id}/redeem',[LoyaltyController::class,'redeem']); $r->get('/loyalty/{id}/referral',[LoyaltyController::class,'referral']); $r->post('/loyalty/{id}/vip',[LoyaltyController::class,'vip']);

$r->dispatch();
