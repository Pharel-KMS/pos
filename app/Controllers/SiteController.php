<?php
namespace SmartPOS\Controllers;

use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;
use SmartPOS\Core\CSRF;
use SmartPOS\Services\InventoryService;

final class SiteController extends Controller
{
    private function publicWebsiteGuard(): void
    {
        if(setting('website_enabled','1')==='1' || Auth::check()) return;
        site_render('site/maintenance',['title'=>site_t('website_unavailable')]);
        exit;
    }

    private function hospitalitySite(): bool
    {
        return business_mode()==='hospitality';
    }

    private function stockLocationForDestination(string $destination): int
    {
        return match($destination){
            'bar' => location_by_type('bar'),
            'kitchen' => location_by_type('kitchen'),
            'hookah' => location_by_type('bar'),
            default => website_stock_location_id(),
        } ?: website_stock_location_id();
    }

    private function products(string $where='1=1', array $params=[], int $limit=100): array
    {
        $rows=$this->db->rows("SELECT p.*,c.name category_name,c.name_fr category_name_fr,COALESCE(c.destination,'none') destination FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.is_active=1 AND p.not_for_sale=0 AND p.website_visible=1 AND {$where} ORDER BY p.website_featured DESC,p.website_sort_order ASC,c.sort_order ASC,p.name ASC LIMIT ".max(1,min(300,$limit)),$params);
        $inv=new InventoryService($this->db);
        foreach($rows as &$r){
            $location=$this->hospitalitySite()?$this->stockLocationForDestination((string)($r['destination']??'none')):website_stock_location_id();
            $a=$inv->availableToSell((int)$r['id'],$location);
            $r['available_qty']=$a===null?999999.0:$a;
            $r['untracked']=$a===null;
            $r['website_stock_location_id']=$location;
        }
        unset($r);
        if($rows){
            $byProduct=[];foreach($rows as $idx=>$row){$id=(int)$row['id'];$rows[$idx]['gallery_paths']=[];if(!empty($row['image_path']))$rows[$idx]['gallery_paths'][]=$row['image_path'];$byProduct[$id]=$idx;}
            try{
                $ids=array_keys($byProduct);$ph=implode(',',array_fill(0,count($ids),'?'));
                $gallery=$this->db->rows("SELECT product_id,image_path FROM product_images WHERE is_active=1 AND product_id IN ({$ph}) ORDER BY sort_order,id",$ids);
                foreach($gallery as $img){$pid=(int)$img['product_id'];if(!isset($byProduct[$pid]))continue;$idx=$byProduct[$pid];if(!in_array($img['image_path'],$rows[$idx]['gallery_paths'],true))$rows[$idx]['gallery_paths'][]=$img['image_path'];}
            }catch(\Throwable){}
        }
        return $rows;
    }

    private function publicStories(): array
    {
        try{return $this->db->rows('SELECT * FROM website_stories WHERE is_active=1 ORDER BY sort_order,id LIMIT 30');}catch(\Throwable){return [];}
    }

    private function categories(): array
    {
        $scope=$this->hospitalitySite()?" AND c.business_scope IN ('hospitality','both')":"";
        return $this->db->rows("SELECT c.id,c.name,c.name_fr,c.destination,COUNT(p.id) product_count FROM categories c JOIN products p ON p.category_id=c.id AND p.is_active=1 AND p.not_for_sale=0 AND p.website_visible=1 WHERE c.is_active=1 {$scope} GROUP BY c.id ORDER BY c.sort_order,c.name");
    }

    private function cartDetails(): array
    {
        $cart=site_cart(); if(!$cart) return ['items'=>[],'total'=>0.0,'count'=>0];
        $ids=array_values(array_filter(array_map('intval',array_keys($cart)))); if(!$ids) return ['items'=>[],'total'=>0.0,'count'=>0];
        $ph=implode(',',array_fill(0,count($ids),'?'));
        $rows=$this->db->rows("SELECT p.*,c.name category_name,c.name_fr category_name_fr,COALESCE(c.destination,'none') destination FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.id IN ({$ph}) AND p.is_active=1 AND p.not_for_sale=0 AND p.website_visible=1",$ids);
        $inv=new InventoryService($this->db);$items=[];$total=0.0;$count=0;
        foreach($rows as $p){
            $qty=max(0,(int)($cart[(int)$p['id']]??0)); if($qty<=0)continue;
            $location=$this->hospitalitySite()?$this->stockLocationForDestination((string)$p['destination']):website_stock_location_id();
            $available=$inv->availableToSell((int)$p['id'],$location);$available=$available===null?999999.0:$available;
            $qty=(int)min($qty,max(0,floor($available)));if($qty<=0)continue;
            $p['qty']=$qty;$p['available_qty']=$available;$p['website_stock_location_id']=$location;$p['line_total']=$qty*(float)$p['sale_price'];
            $items[]=$p;$total+=$p['line_total'];$count+=$qty;
        }
        return ['items'=>$items,'total'=>round($total,2),'count'=>$count];
    }

    private function activeHospitalityOrder(bool $allowPaymentStage=true): ?array
    {
        if(!$this->hospitalitySite()) return null;
        $token=trim((string)($_SESSION['_hospitality_order_token']??''));
        if($token==='') return null;
        $allowed=$allowPaymentStage?"('pending','confirmed','assigned','awaiting_payment')":"('pending','confirmed','assigned')";
        $order=$this->db->row("SELECT wo.*,c.name customer_name,c.phone customer_phone,t.name table_name,u.name waiter_name,o.status hospitality_status FROM website_orders wo JOIN customers c ON c.id=wo.customer_id LEFT JOIN pos_tables t ON t.id=wo.table_id LEFT JOIN users u ON u.id=wo.waiter_id LEFT JOIN orders o ON o.id=wo.hospitality_order_id WHERE wo.channel='hospitality' AND wo.public_token=? AND wo.status IN {$allowed} LIMIT 1",[$token]);
        if(!$order && $allowPaymentStage) unset($_SESSION['_hospitality_order_token']);
        return $order ?: null;
    }

    private function hospitalityOrderByToken(string $token): ?array
    {
        $token=trim($token); if($token==='') return null;
        return $this->db->row("SELECT wo.*,c.name customer_name,c.phone customer_phone,t.name table_name,u.name waiter_name,o.status hospitality_status FROM website_orders wo JOIN customers c ON c.id=wo.customer_id LEFT JOIN pos_tables t ON t.id=wo.table_id LEFT JOIN users u ON u.id=wo.waiter_id LEFT JOIN orders o ON o.id=wo.hospitality_order_id WHERE wo.channel='hospitality' AND wo.public_token=? LIMIT 1",[$token]) ?: null;
    }

    private function syncWebsiteTotals(int $websiteOrderId): void
    {
        $subtotal=(float)($this->db->value('SELECT COALESCE(SUM(line_total),0) FROM website_order_items WHERE website_order_id=?',[$websiteOrderId])??0);
        $this->db->query('UPDATE website_orders SET subtotal=?,total=?,updated_at=NOW() WHERE id=?',[$subtotal,$subtotal,$websiteOrderId]);
        $hid=(int)($this->db->value('SELECT hospitality_order_id FROM website_orders WHERE id=?',[$websiteOrderId])??0);
        if($hid>0){
            $hsubtotal=(float)($this->db->value("SELECT COALESCE(SUM(line_total),0) FROM order_items WHERE order_id=? AND status!='cancelled'",[$hid])??0);
            $order=$this->db->row('SELECT discount,tax FROM orders WHERE id=?',[$hid])?:['discount'=>0,'tax'=>0];
            $discount=min($hsubtotal,max(0,(float)$order['discount']));$tax=max(0,(float)$order['tax']);$total=max(0,$hsubtotal-$discount+$tax);
            $this->db->query("UPDATE orders SET subtotal=?,discount=?,total=?,status=CASE WHEN status IN ('waiting_payment','paid','cancelled') THEN status ELSE 'open' END,updated_at=NOW() WHERE id=?",[$hsubtotal,$discount,$total,$hid]);
            $this->db->query('UPDATE website_orders SET subtotal=?,total=? WHERE id=?',[$hsubtotal,$total,$websiteOrderId]);
        }
    }

    private function insertHospitalityWebsiteItem(int $websiteOrderId,array $item,?int $hospitalityOrderId=null): void
    {
        $destination=(string)($item['destination']??'none');
        $location=(int)($item['website_stock_location_id']??$this->stockLocationForDestination($destination));
        $webItemId=$this->db->insert('website_order_items',[
            'website_order_id'=>$websiteOrderId,'product_id'=>$item['id'],'product_name'=>$item['name'],'qty'=>$item['qty'],'unit_price'=>$item['sale_price'],'cost_price'=>$item['cost_price'],'line_total'=>$item['line_total'],
            'stock_location_id'=>$location,'destination'=>$destination,'reservation_active'=>1,
        ]);
        if($hospitalityOrderId){
            $orderItemId=$this->db->insert('order_items',[
                'order_id'=>$hospitalityOrderId,'product_id'=>$item['id'],'product_name'=>$item['name'],'qty'=>$item['qty'],'unit_price'=>$item['sale_price'],'cost_price'=>$item['cost_price'],'line_total'=>$item['line_total'],'destination'=>$destination,'status'=>'draft','round_no'=>0,
            ]);
            $this->db->query('UPDATE website_order_items SET order_item_id=? WHERE id=?',[$orderItemId,$webItemId]);
        }
    }

    public function home(): void
    {
        $this->publicWebsiteGuard();
        $homeLimit=max(2,min(8,(int)setting('website_home_product_limit','4')));$featured=$this->products('p.website_featured=1',[],$homeLimit); if(!$featured)$featured=$this->products('1=1',[],$homeLimit);
        if($this->hospitalitySite()){
            site_render('site/hospitality_home',['title'=>setting('business_name','Smart POS'),'featured'=>$featured,'categories'=>$this->categories(),'activeOrder'=>$this->activeHospitalityOrder()]);
            return;
        }
        site_render('site/home',['title'=>setting('business_name','Smart POS'),'featured'=>$featured,'categories'=>$this->categories(),'stories'=>$this->publicStories()]);
    }

    public function shop(): void
    {
        if($this->hospitalitySite()){redirect(site_url('/menu'));return;}
        $this->publicWebsiteGuard();
        $q=trim((string)($_GET['q']??''));$cat=(int)($_GET['category']??0);$where='1=1';$params=[];
        if($q!==''){$where.=' AND (p.name LIKE ? OR p.name_fr LIKE ? OR p.brand LIKE ? OR p.website_description LIKE ? OR p.website_specs LIKE ? OR c.name LIKE ? OR c.name_fr LIKE ?)';$like='%'.$q.'%';$params=[$like,$like,$like,$like,$like,$like,$like];}
        if($cat>0){$where.=' AND p.category_id=?';$params[]=$cat;}
        site_render('site/shop',['title'=>site_t('shop'),'products'=>$this->products($where,$params,300),'categories'=>$this->categories(),'q'=>$q,'categoryId'=>$cat]);
    }

    public function menu(): void
    {
        $this->publicWebsiteGuard();
        if(!$this->hospitalitySite()){redirect(site_url('/shop'));return;}
        $q=trim((string)($_GET['q']??''));$cat=(int)($_GET['category']??0);$where="p.item_type IN ('menu','retail','service')";$params=[];
        if($q!==''){$where.=' AND (p.name LIKE ? OR p.name_fr LIKE ? OR c.name LIKE ? OR c.name_fr LIKE ?)';$like='%'.$q.'%';$params=[$like,$like,$like,$like];}
        if($cat>0){$where.=' AND p.category_id=?';$params[]=$cat;}
        site_render('site/menu',['title'=>site_t('menu'),'products'=>$this->products($where,$params,300),'categories'=>$this->categories(),'q'=>$q,'categoryId'=>$cat,'activeOrder'=>$this->activeHospitalityOrder()]);
    }

    public function product(string $id): void
    {
        $this->publicWebsiteGuard();
        $rows=$this->products('p.id=?',[(int)$id],1);$product=$rows[0]??null;if(!$product)throw new \RuntimeException('Product not found.');
        site_render('site/product',['title'=>$product['name'],'product'=>$product]);
    }

    public function cart(): void
    {
        $this->publicWebsiteGuard();
        site_render('site/cart',array_merge(['title'=>$this->hospitalitySite()?site_t('order_basket'):site_t('shopping_list'),'hospitality'=>$this->hospitalitySite(),'activeOrder'=>$this->activeHospitalityOrder()],$this->cartDetails()));
    }

    public function addCart(): void
    {
        $this->publicWebsiteGuard();CSRF::check();$id=(int)($_POST['product_id']??0);$qty=max(1,(int)($_POST['qty']??1));
        $p=$this->db->row("SELECT p.id,p.name,COALESCE(c.destination,'none') destination FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.id=? AND p.is_active=1 AND p.not_for_sale=0 AND p.website_visible=1",[$id]);if(!$p)throw new \RuntimeException('Product not found.');
        $location=$this->hospitalitySite()?$this->stockLocationForDestination((string)$p['destination']):website_stock_location_id();
        $available=(new InventoryService($this->db))->availableToSell($id,$location);if($available!==null && $available<1)throw new \RuntimeException($p['name'].' is out of stock.');
        $cart=site_cart();$cart[$id]=min((int)floor($available??999999),($cart[$id]??0)+$qty);site_cart_save($cart);
        $message=$this->hospitalitySite()?site_t('added_order_basket'):site_t('added_list');
        $wantsJson=(($_POST['ajax']??'')==='1') || str_contains(strtolower((string)($_SERVER['HTTP_ACCEPT']??'')),'application/json');
        if($wantsJson){header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>true,'count'=>site_cart_count(),'message'=>$message],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);return;}
        site_flash('success',$message);redirect($_SERVER['HTTP_REFERER']??site_url($this->hospitalitySite()?'/menu':'/cart'));
    }

    public function quickOrder(): void
    {
        $this->publicWebsiteGuard();CSRF::check();if($this->hospitalitySite())throw new \RuntimeException('Quick retail ordering is not available in bar / restaurant mode.');
        $id=(int)($_POST['product_id']??0);$qty=max(1,(int)($_POST['qty']??1));
        $rows=$this->products('p.id=?',[$id],1);$product=$rows[0]??null;if(!$product)throw new \RuntimeException('Product not found.');
        $available=(float)($product['available_qty']??0);if(empty($product['untracked']))$qty=min($qty,max(0,(int)floor($available)));if($qty<1)throw new \RuntimeException($product['name'].' is out of stock.');
        $name=trim((string)($_POST['name']??''));$phone=trim((string)($_POST['phone']??''));if($name===''||$phone==='')throw new \RuntimeException('Your name and phone number are required.');
        $fulfillment=in_array((string)($_POST['fulfillment']??''),['pickup','delivery'],true)?(string)$_POST['fulfillment']:'pickup';
        $address=trim((string)($_POST['address']??''));if($fulfillment==='delivery'&&$address==='')throw new \RuntimeException('Please enter the delivery area or address.');
        $email=trim((string)($_POST['email']??''));$notes=trim((string)($_POST['notes']??''));$loc=website_stock_location_id();$inv=new InventoryService($this->db);
        $this->db->begin();try{
            $this->db->query('SELECT qty FROM product_stock WHERE product_id=? AND location_id=? FOR UPDATE',[$id,$loc]);$inv->assertConsumable($id,(float)$qty,$loc);
            $customer=$this->db->row("SELECT * FROM customers WHERE is_active=1 AND phone=? AND id<>? ORDER BY id LIMIT 1",[$phone,walk_in_customer_id()]);if(!$customer&&$email!=='')$customer=$this->db->row("SELECT * FROM customers WHERE is_active=1 AND email=? AND id<>? ORDER BY id LIMIT 1",[$email,walk_in_customer_id()]);
            $cdata=['name'=>$name,'phone'=>$phone,'email'=>$email?:null,'address'=>$address?:null,'is_active'=>1];
            if($customer){$customerId=(int)$customer['id'];$this->db->update('customers',$cdata,'id=:id',['id'=>$customerId]);}else{$customerId=$this->db->insert('customers',$cdata);}
            $line=round($qty*(float)$product['sale_price'],2);
            $orderId=$this->db->insert('website_orders',['order_code'=>code('WEB'),'channel'=>'retail','customer_id'=>$customerId,'stock_location_id'=>$loc,'status'=>'pending','fulfillment'=>$fulfillment,'service_mode'=>$fulfillment,'payment_preference'=>'confirm_with_store','delivery_address'=>$address?:null,'notes'=>$notes?:null,'subtotal'=>$line,'total'=>$line]);
            $this->db->insert('website_order_items',['website_order_id'=>$orderId,'product_id'=>$id,'product_name'=>$product['name'],'qty'=>$qty,'unit_price'=>$product['sale_price'],'cost_price'=>$product['cost_price'],'line_total'=>$line,'stock_location_id'=>$loc,'destination'=>$product['destination']??'none','reservation_active'=>1]);
            $this->db->commit();$order=$this->db->row('SELECT * FROM website_orders WHERE id=?',[$orderId]);site_render('site/order_success',['title'=>site_t('order_received'),'order'=>$order]);
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
    }

    public function updateCart(): void
    {
        $this->publicWebsiteGuard();CSRF::check();$cart=site_cart();$inv=new InventoryService($this->db);
        foreach((array)($_POST['qty']??[]) as $id=>$qty){
            $id=(int)$id;$qty=max(0,(int)$qty);if($qty<=0){unset($cart[$id]);continue;}
            $destination=(string)($this->db->value("SELECT COALESCE(c.destination,'none') FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.id=?",[$id])??'none');
            $loc=$this->hospitalitySite()?$this->stockLocationForDestination($destination):website_stock_location_id();$a=$inv->availableToSell($id,$loc);$cart[$id]=(int)min($qty,floor($a??999999));
        }
        site_cart_save($cart);redirect(site_url('/cart'));
    }

    public function checkout(): void
    {
        $this->publicWebsiteGuard();$details=$this->cartDetails();if(!$details['items']){site_flash('error',$this->hospitalitySite()?site_t('empty_order_basket'):site_t('empty_list'));redirect(site_url($this->hospitalitySite()?'/menu':'/shop'));}
        if($this->hospitalitySite()){
            site_render('site/hospitality_checkout',array_merge(['title'=>site_t('send_order'),'activeOrder'=>$this->activeHospitalityOrder(false)],$details));return;
        }
        site_render('site/checkout',array_merge(['title'=>site_t('checkout_title')],$details));
    }

    public function placeOrder(): void
    {
        $this->publicWebsiteGuard();CSRF::check();
        if($this->hospitalitySite()){$this->placeHospitalityOrder();return;}
        $this->placeRetailOrder();
    }

    private function placeRetailOrder(): void
    {
        $details=$this->cartDetails();if(!$details['items'])throw new \RuntimeException('Your Shopping List is empty.');
        $name=trim((string)($_POST['name']??''));$phone=trim((string)($_POST['phone']??''));$email=trim((string)($_POST['email']??''));if($name===''||$phone==='')throw new \RuntimeException('Customer name and phone are required.');
        $town=trim((string)($_POST['town']??''));$quarter=trim((string)($_POST['quarter']??''));$address=trim((string)($_POST['address']??''));$fulfillment=in_array($_POST['fulfillment']??'',['pickup','delivery'],true)?$_POST['fulfillment']:'pickup';$pref=trim((string)($_POST['payment_preference']??''));$notes=trim((string)($_POST['notes']??''));$loc=website_stock_location_id();$inv=new InventoryService($this->db);
        $this->db->begin();try{
            foreach($details['items'] as $item){$this->db->query('SELECT qty FROM product_stock WHERE product_id=? AND location_id=? FOR UPDATE',[(int)$item['id'],$loc]);$inv->assertConsumable((int)$item['id'],(float)$item['qty'],$loc);}
            $customer=null;if($phone!=='')$customer=$this->db->row("SELECT * FROM customers WHERE is_active=1 AND phone=? AND id<>? ORDER BY id LIMIT 1",[$phone,walk_in_customer_id()]);if(!$customer && $email!=='')$customer=$this->db->row("SELECT * FROM customers WHERE is_active=1 AND email=? AND id<>? ORDER BY id LIMIT 1",[$email,walk_in_customer_id()]);
            $cdata=['name'=>$name,'phone'=>$phone,'email'=>$email?:null,'town'=>$town?:null,'quarter'=>$quarter?:null,'address'=>$address?:null,'is_active'=>1];
            if($customer){$customerId=(int)$customer['id'];$this->db->update('customers',$cdata,'id=:id',['id'=>$customerId]);}else{$customerId=$this->db->insert('customers',$cdata);}
            $orderId=$this->db->insert('website_orders',['order_code'=>code('WEB'),'channel'=>'retail','customer_id'=>$customerId,'stock_location_id'=>$loc,'status'=>'pending','fulfillment'=>$fulfillment,'service_mode'=>$fulfillment,'payment_preference'=>$pref?:null,'delivery_address'=>$address?:null,'notes'=>$notes?:null,'subtotal'=>$details['total'],'total'=>$details['total']]);
            foreach($details['items'] as $item)$this->db->insert('website_order_items',['website_order_id'=>$orderId,'product_id'=>$item['id'],'product_name'=>$item['name'],'qty'=>$item['qty'],'unit_price'=>$item['sale_price'],'cost_price'=>$item['cost_price'],'line_total'=>$item['line_total'],'stock_location_id'=>$loc,'destination'=>$item['destination']??'none','reservation_active'=>1]);
            $this->db->commit();site_cart_save([]);$order=$this->db->row('SELECT * FROM website_orders WHERE id=?',[$orderId]);site_render('site/order_success',['title'=>site_t('order_received'),'order'=>$order]);
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
    }

    private function placeHospitalityOrder(): void
    {
        $details=$this->cartDetails();if(!$details['items'])throw new \RuntimeException(site_t('empty_order_basket'));
        $active=$this->activeHospitalityOrder(false);$inv=new InventoryService($this->db);
        $this->db->begin();try{
            if($active){
                $websiteOrderId=(int)$active['id'];$hospitalityOrderId=(int)($active['hospitality_order_id']??0)?:null;
                if($hospitalityOrderId){
                    $linked=$this->db->row('SELECT status FROM orders WHERE id=? FOR UPDATE',[$hospitalityOrderId]);
                    if(!$linked || in_array($linked['status'],['waiting_payment','paid','cancelled'],true))throw new \RuntimeException(site_t('ordering_closed'));
                }
                foreach($details['items'] as $item){
                    $loc=(int)$item['website_stock_location_id'];$this->db->query('SELECT qty FROM product_stock WHERE product_id=? AND location_id=? FOR UPDATE',[(int)$item['id'],$loc]);$inv->assertConsumable((int)$item['id'],(float)$item['qty'],$loc);
                    $this->insertHospitalityWebsiteItem($websiteOrderId,$item,$hospitalityOrderId);
                }
                $this->syncWebsiteTotals($websiteOrderId);$this->db->commit();site_cart_save([]);site_flash('success',site_t('items_added_existing_order'));redirect(site_url('/my-order'));return;
            }
            $name=trim((string)($_POST['name']??''));$phone=trim((string)($_POST['phone']??''));if($name===''||$phone==='')throw new \RuntimeException(site_t('name_phone_required'));
            $email=trim((string)($_POST['email']??''));$guestCount=max(1,(int)($_POST['guest_count']??1));$notes=trim((string)($_POST['notes']??''));
            foreach($details['items'] as $item){$loc=(int)$item['website_stock_location_id'];$this->db->query('SELECT qty FROM product_stock WHERE product_id=? AND location_id=? FOR UPDATE',[(int)$item['id'],$loc]);$inv->assertConsumable((int)$item['id'],(float)$item['qty'],$loc);}
            $customer=$this->db->row("SELECT * FROM customers WHERE is_active=1 AND phone=? AND id<>? ORDER BY id LIMIT 1",[$phone,walk_in_customer_id()]);
            if(!$customer && $email!=='')$customer=$this->db->row("SELECT * FROM customers WHERE is_active=1 AND email=? AND id<>? ORDER BY id LIMIT 1",[$email,walk_in_customer_id()]);
            $cdata=['name'=>$name,'phone'=>$phone,'email'=>$email?:null,'is_active'=>1];if($customer){$customerId=(int)$customer['id'];$this->db->update('customers',$cdata,'id=:id',['id'=>$customerId]);}else{$customerId=$this->db->insert('customers',$cdata);}
            $token=bin2hex(random_bytes(24));$orderId=$this->db->insert('website_orders',['order_code'=>code('MENU'),'public_token'=>$token,'channel'=>'hospitality','customer_id'=>$customerId,'stock_location_id'=>website_stock_location_id(),'status'=>'pending','fulfillment'=>'pickup','service_mode'=>'dine_in','guest_count'=>$guestCount,'notes'=>$notes?:null,'subtotal'=>$details['total'],'total'=>$details['total']]);
            foreach($details['items'] as $item)$this->insertHospitalityWebsiteItem($orderId,$item,null);
            $this->db->commit();$_SESSION['_hospitality_order_token']=$token;site_cart_save([]);site_flash('success',site_t('order_sent_waiter'));redirect(site_url('/my-order'));
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
    }

    public function myOrder(): void
    {
        $this->publicWebsiteGuard();if(!$this->hospitalitySite()){redirect(site_url('/'));return;}
        $token=trim((string)($_GET['token']??($_SESSION['_hospitality_order_token']??'')));$order=$this->hospitalityOrderByToken($token);
        if(!$order){site_render('site/hospitality_order_status',['title'=>site_t('my_order'),'order'=>null,'items'=>[]]);return;}
        $_SESSION['_hospitality_order_token']=$order['public_token'];
        $items=$this->db->rows("SELECT woi.*,oi.status preparation_status FROM website_order_items woi LEFT JOIN order_items oi ON oi.id=woi.order_item_id WHERE woi.website_order_id=? ORDER BY woi.id",[(int)$order['id']]);
        site_render('site/hospitality_order_status',['title'=>site_t('my_order'),'order'=>$order,'items'=>$items]);
    }

    public function about(): void { $this->publicWebsiteGuard(); site_render('site/about',['title'=>site_t('about')]); }
    public function contact(): void { $this->publicWebsiteGuard(); site_render('site/contact',['title'=>site_t('contact')]); }
    public function sendMessage(): void
    {
        $this->publicWebsiteGuard();CSRF::check();$name=trim((string)($_POST['name']??''));$message=trim((string)($_POST['message']??''));if($name===''||$message==='')throw new \RuntimeException('Name and message are required.');$phone=trim((string)($_POST['phone']??''));$email=trim((string)($_POST['email']??''));$customerId=null;if($phone!=='')$customerId=(int)($this->db->value('SELECT id FROM customers WHERE phone=? AND is_active=1 LIMIT 1',[$phone])?:0)?:null;$this->db->insert('website_messages',['customer_id'=>$customerId,'name'=>$name,'phone'=>$phone?:null,'email'=>$email?:null,'message'=>$message]);site_flash('success',site_t('message_sent'));redirect(site_url('/contact'));
    }
    public function language(): void { CSRF::check();site_set_language((string)($_POST['language']??'en'));redirect($_SERVER['HTTP_REFERER']??site_url('/')); }

    public function setup(): void
    {
        $this->requireRole('admin');$locations=$this->db->rows('SELECT id,name FROM stock_locations WHERE is_active=1 ORDER BY is_default DESC,name');$stories=[];
        try{$stories=$this->db->rows('SELECT * FROM website_stories ORDER BY sort_order,id');}catch(\Throwable){}
        render('site/setup_admin',['title'=>'Website Studio','locations'=>$locations,'stories'=>$stories]);
    }
    public function saveSetup(): void
    {
        $this->requireRole('admin');
        $contentLength=(int)($_SERVER['CONTENT_LENGTH']??0);
        if($contentLength>0 && empty($_POST) && empty($_FILES)){
            throw new \RuntimeException('The upload was rejected by PHP before Smart POS could receive it. Increase upload_max_filesize and post_max_size on the server, then try again.');
        }
        $this->csrf();
        $text=['website_contact_email','website_contact_phone','website_contact_address','website_hero_title','website_hero_subtitle','website_hero_rotating_titles','website_latest_title','website_latest_subtitle','website_shop_title','website_shop_subtitle','website_about_title','website_about_text','website_boutique_heading','website_boutique_name','website_boutique_note','website_boutique_map_url','website_social_facebook','website_social_instagram','website_social_tiktok','website_social_whatsapp','website_social_youtube','website_social_x','website_video_scope','website_video_position','website_video_tone','website_video_speed','website_video_overlay','website_video_brightness','website_stock_location_id','website_home_product_limit','website_product_slider_min_ms','website_product_slider_jitter_ms','website_eur_xaf_rate','website_usd_xaf_rate'];
        $bool=['website_enabled','website_video_enabled','website_video_autoplay','website_video_loop','website_video_muted'];
        foreach($text as $k){$v=(string)($_POST[$k]??setting($k,''));$this->db->query('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',[$k,$v]);}
        foreach($bool as $k){$v=isset($_POST[$k])?'1':'0';$this->db->query('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',[$k,$v]);}
        $videoUploaded=$this->saveUpload('website_video_file','website_video_path',['video/mp4'=>'mp4','video/webm'=>'webm','video/ogg'=>'ogv','application/ogg'=>'ogv'],100*1024*1024);
        $posterUploaded=$this->saveUpload('website_video_poster','website_video_poster_path',['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'],8*1024*1024);
        $this->saveUpload('website_showcase_image','website_showcase_image_path',['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'],8*1024*1024);
        $this->saveUpload('website_about_image','website_about_image_path',['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'],8*1024*1024);
        if($videoUploaded)$this->db->query("INSERT INTO settings(setting_key,setting_value) VALUES('website_video_enabled','1') ON DUPLICATE KEY UPDATE setting_value='1'");
        $message=$videoUploaded?'Website Studio saved. Background video uploaded and enabled.':'Website Studio saved.';if($posterUploaded&&!$videoUploaded)$message='Website Studio saved. Video poster updated.';flash('success',$message);redirect(url('/site/setup'));
    }
    public function video(): void { $this->streamWebsiteMedia('website_video_path',true); }
    public function poster(): void { $this->streamWebsiteMedia('website_video_poster_path',false); }
    public function showcase(): void { $this->streamWebsiteMedia('website_showcase_image_path',false); }
    public function aboutImage(): void { $this->streamWebsiteMedia('website_about_image_path',false); }

    public function addStory(): void
    {
        $this->requireRole('admin');$this->csrf();$title=trim((string)($_POST['title']??''));if($title==='')throw new \RuntimeException('Story title is required.');
        $video=$this->storeSiteUpload('story_video_file',['video/mp4'=>'mp4','video/webm'=>'webm','video/ogg'=>'ogv','application/ogg'=>'ogv'],150*1024*1024,'story_video');
        if(!$video)throw new \RuntimeException('Choose a story video to upload.');
        $poster=$this->storeSiteUpload('story_poster_file',['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'],8*1024*1024,'story_poster');
        try{$id=$this->db->insert('website_stories',['title'=>$title,'title_fr'=>trim((string)($_POST['title_fr']??''))?:null,'description'=>trim((string)($_POST['description']??''))?:null,'description_fr'=>trim((string)($_POST['description_fr']??''))?:null,'video_path'=>$video,'poster_path'=>$poster,'sort_order'=>(int)($_POST['sort_order']??0),'is_active'=>isset($_POST['is_active'])?1:0]);}
        catch(\Throwable $e){$this->deleteStoredSitePath($video);$this->deleteStoredSitePath($poster);throw $e;}
        audit('add_website_story','website_story',$id);flash('success','Website story uploaded.');redirect(url('/site/setup'));
    }

    public function deleteStory(string $id): void
    {
        $this->requireRole('admin');$this->csrf();$story=$this->db->row('SELECT * FROM website_stories WHERE id=?',[(int)$id]);if(!$story)throw new \RuntimeException('Story not found.');
        $this->db->query('DELETE FROM website_stories WHERE id=?',[(int)$id]);$this->deleteStoredSitePath($story['video_path']??null);$this->deleteStoredSitePath($story['poster_path']??null);audit('delete_website_story','website_story',(int)$id);flash('success','Website story removed.');redirect(url('/site/setup'));
    }

    public function storyVideo(string $id): void
    {
        $story=$this->db->row('SELECT video_path FROM website_stories WHERE id=?',[(int)$id]);if(!$story)$this->mediaNotFound();$this->streamStoredSitePath((string)$story['video_path'],true);
    }
    public function storyPoster(string $id): void
    {
        $story=$this->db->row('SELECT poster_path FROM website_stories WHERE id=?',[(int)$id]);if(!$story||empty($story['poster_path']))$this->mediaNotFound();$this->streamStoredSitePath((string)$story['poster_path'],false);
    }
    private function streamWebsiteMedia(string $settingKey,bool $allowRange): never
    {
        $file=website_media_file($settingKey);if(!$file){http_response_code(404);header('Content-Type: text/plain; charset=utf-8');echo 'Media not found.';exit;}
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();$size=filesize($file);if($size===false){http_response_code(404);exit;}
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($file) ?: ($allowRange?'video/mp4':'application/octet-stream');header('Content-Type: '.$mime);header('Accept-Ranges: bytes');header('Cache-Control: public, max-age=3600');header('X-Content-Type-Options: nosniff');
        $start=0;$end=$size-1;$status=200;if($allowRange&&isset($_SERVER['HTTP_RANGE'])&&preg_match('/bytes=(\d*)-(\d*)/i',(string)$_SERVER['HTTP_RANGE'],$m)){if($m[1]!=='')$start=max(0,(int)$m[1]);if($m[2]!=='')$end=min($end,(int)$m[2]);if($m[1]===''&&$m[2]!==''){$suffix=(int)$m[2];$start=max(0,$size-$suffix);$end=$size-1;}if($start>$end||$start>=$size){header('Content-Range: bytes */'.$size);http_response_code(416);exit;}$status=206;}
        $length=$end-$start+1;http_response_code($status);header('Content-Length: '.$length);if($status===206)header('Content-Range: bytes '.$start.'-'.$end.'/'.$size);$fh=fopen($file,'rb');if(!$fh){http_response_code(500);exit;}fseek($fh,$start);$remaining=$length;while($remaining>0&&!feof($fh)){$chunk=fread($fh,min(1024*1024,$remaining));if($chunk===false||$chunk==='')break;echo $chunk;$remaining-=strlen($chunk);flush();}fclose($fh);exit;
    }
    private function mediaNotFound(): never { http_response_code(404);header('Content-Type: text/plain; charset=utf-8');echo 'Media not found.';exit; }
    private function streamStoredSitePath(string $relative,bool $allowRange): never
    {
        $relative=trim($relative);if($relative===''||!str_starts_with($relative,'site/'))$this->mediaNotFound();$file=BASE_PATH.'/storage/uploads/'.ltrim($relative,'/');$root=realpath(BASE_PATH.'/storage/uploads');$real=is_file($file)?realpath($file):false;if(!$root||!$real||!str_starts_with($real,$root.DIRECTORY_SEPARATOR))$this->mediaNotFound();
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();$size=filesize($real);if($size===false)$this->mediaNotFound();$mime=(new \finfo(FILEINFO_MIME_TYPE))->file($real)?:($allowRange?'video/mp4':'application/octet-stream');header('Content-Type: '.$mime);header('Accept-Ranges: bytes');header('Cache-Control: public, max-age=3600');header('X-Content-Type-Options: nosniff');$start=0;$end=$size-1;$status=200;
        if($allowRange&&isset($_SERVER['HTTP_RANGE'])&&preg_match('/bytes=(\d*)-(\d*)/i',(string)$_SERVER['HTTP_RANGE'],$m)){if($m[1]!=='')$start=max(0,(int)$m[1]);if($m[2]!=='')$end=min($end,(int)$m[2]);if($m[1]===''&&$m[2]!==''){$suffix=(int)$m[2];$start=max(0,$size-$suffix);$end=$size-1;}if($start>$end||$start>=$size){header('Content-Range: bytes */'.$size);http_response_code(416);exit;}$status=206;}
        $length=$end-$start+1;http_response_code($status);header('Content-Length: '.$length);if($status===206)header('Content-Range: bytes '.$start.'-'.$end.'/'.$size);$fh=fopen($real,'rb');if(!$fh){http_response_code(500);exit;}fseek($fh,$start);$remaining=$length;while($remaining>0&&!feof($fh)){$chunk=fread($fh,min(1024*1024,$remaining));if($chunk===false||$chunk==='')break;echo $chunk;$remaining-=strlen($chunk);flush();}fclose($fh);exit;
    }
    private function storeSiteUpload(string $input,array $types,int $max,string $prefix): ?string
    {
        if(!isset($_FILES[$input]))return null;$upload=$_FILES[$input];$error=(int)($upload['error']??UPLOAD_ERR_NO_FILE);if($error===UPLOAD_ERR_NO_FILE)return null;if($error!==UPLOAD_ERR_OK)throw new \RuntimeException('Media upload failed with code '.$error.'.');$tmp=(string)($upload['tmp_name']??'');if($tmp===''||!is_uploaded_file($tmp))throw new \RuntimeException('Uploaded media could not be verified.');if((int)($upload['size']??0)>$max)throw new \RuntimeException('Uploaded media is too large.');$mime=(new \finfo(FILEINFO_MIME_TYPE))->file($tmp);$ext=$types[$mime]??null;if(!$ext&&$mime==='application/octet-stream'){$clientExt=strtolower((string)pathinfo((string)($upload['name']??''),PATHINFO_EXTENSION));if(in_array($clientExt,array_values($types),true))$ext=$clientExt;}if(!$ext)throw new \RuntimeException('Unsupported media file type.');$dir=BASE_PATH.'/storage/uploads/site';if(!is_dir($dir)&&!mkdir($dir,0775,true)&&!is_dir($dir))throw new \RuntimeException('Could not create website media folder.');$file=$prefix.'_'.date('YmdHis').'_'.bin2hex(random_bytes(4)).'.'.$ext;if(!move_uploaded_file($tmp,$dir.'/'.$file))throw new \RuntimeException('Could not save uploaded media.');return 'site/'.$file;
    }
    private function deleteStoredSitePath(?string $relative): void
    {
        $relative=trim((string)$relative);if($relative===''||!str_starts_with($relative,'site/'))return;$file=BASE_PATH.'/storage/uploads/'.$relative;$root=realpath(BASE_PATH.'/storage/uploads');$real=is_file($file)?realpath($file):false;if($root&&$real&&str_starts_with($real,$root.DIRECTORY_SEPARATOR))@unlink($real);
    }

    private function saveUpload(string $input,string $settingKey,array $types,int $max): bool
    {
        if(!isset($_FILES[$input]))return false;$upload=$_FILES[$input];$error=(int)($upload['error']??UPLOAD_ERR_NO_FILE);if($error===UPLOAD_ERR_NO_FILE)return false;
        if($error!==UPLOAD_ERR_OK){$messages=[UPLOAD_ERR_INI_SIZE=>'The uploaded file is larger than the server upload_max_filesize limit.',UPLOAD_ERR_FORM_SIZE=>'The uploaded file is larger than the form upload limit.',UPLOAD_ERR_PARTIAL=>'The upload was interrupted before the file finished.',UPLOAD_ERR_NO_TMP_DIR=>'The server temporary upload folder is missing.',UPLOAD_ERR_CANT_WRITE=>'The server could not write the uploaded file.',UPLOAD_ERR_EXTENSION=>'A server extension stopped the upload.'];throw new \RuntimeException($messages[$error]??('Upload failed with code '.$error.'.'));}
        $tmp=(string)($upload['tmp_name']??'');if($tmp===''||!is_uploaded_file($tmp))throw new \RuntimeException('The uploaded file could not be verified.');if((int)($upload['size']??0)>$max)throw new \RuntimeException('Uploaded file is too large for Smart POS.');
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($tmp);$ext=$types[$mime]??null;if(!$ext&&$mime==='application/octet-stream'){$clientExt=strtolower((string)pathinfo((string)($upload['name']??''),PATHINFO_EXTENSION));if(in_array($clientExt,array_values($types),true))$ext=$clientExt;}if(!$ext)throw new \RuntimeException('Unsupported file type: '.($mime?:'unknown').'. Please use MP4, WebM or OGG for video.');
        $dir=BASE_PATH.'/storage/uploads/site';if(!is_dir($dir)&&!mkdir($dir,0775,true)&&!is_dir($dir))throw new \RuntimeException('Could not create the website media folder.');if(!is_writable($dir))throw new \RuntimeException('The website media folder is not writable by PHP.');$file=$settingKey.'_'.date('YmdHis').'_'.bin2hex(random_bytes(4)).'.'.$ext;if(!move_uploaded_file($tmp,$dir.'/'.$file))throw new \RuntimeException('Could not save uploaded file. Check server folder permissions.');
        $old=trim((string)setting($settingKey,''));$this->db->query('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',[$settingKey,'site/'.$file]);if($old!==''&&str_starts_with($old,'site/')){$oldFile=BASE_PATH.'/storage/uploads/'.$old;if(is_file($oldFile)&&realpath($oldFile)!==realpath($dir.'/'.$file))@unlink($oldFile);}return true;
    }
}
