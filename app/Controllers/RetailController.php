<?php
namespace SmartPOS\Controllers;

use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;
use SmartPOS\Core\Session;
use SmartPOS\Services\InventoryService;
use SmartPOS\Services\PaymentService;
use SmartPOS\Services\LayawayService;
use SmartPOS\Services\AccountService;
use SmartPOS\Services\LoyaltyService;

final class RetailController extends Controller
{
    private function guard(): void { $this->requireRole('admin','manager','cashier'); }
    private function cashierWorkflow(): void
    {
        if((current_user()['role']??'')==='cashier' && setting('require_shift','1')==='1'){
            $shift=(new PaymentService($this->db))->openShiftFor((int)Auth::id());
            if(!$shift){ flash('error','Start your shift before beginning sales.'); redirect(url('/cashier/shift')); }
        }
    }
    private function cart(): array { return Session::get('retail_cart', []); }
    private function saveCart(array $cart): void { Session::set('retail_cart',$cart); }
    private function cartTotal(array $cart): float { $t=0; foreach($cart as $row) $t += (float)$row['price']*(float)$row['qty']; return round($t,2); }

    private function cartPayload(array $cart, ?string $message=null): array
    {
        $qty=0; $items=[];
        foreach($cart as $row){
            $qty+=(float)$row['qty'];
            $items[]=[
                'id'=>(int)$row['id'],'name'=>(string)$row['name'],'qty'=>(float)$row['qty'],'qty_text'=>format_qty($row['qty']),
                'price'=>(float)$row['price'],'price_text'=>money($row['price']),'line_total'=>(float)$row['price']*(float)$row['qty'],
                'line_total_text'=>money((float)$row['price']*(float)$row['qty'])
            ];
        }
        $total=$this->cartTotal($cart);
        return ['ok'=>true,'message'=>$message,'items'=>$items,'count'=>$qty,'count_text'=>format_qty($qty),'total'=>$total,'total_text'=>money($total)];
    }

    private function selectedCustomerId(): int
    {
        $walkIn=walk_in_customer_id();
        $selected=(int)Session::get('retail_customer_id',$walkIn);
        if($selected<=0 || !(int)($this->db->value('SELECT id FROM customers WHERE id=? AND is_active=1 LIMIT 1',[$selected]) ?: 0)) $selected=$walkIn;
        Session::set('retail_customer_id',$selected);
        return $selected;
    }
    private function resetSelectedCustomer(): void { Session::set('retail_customer_id',walk_in_customer_id()); }

    public function sell(): void
    {
        $this->guard(); $this->cashierWorkflow();
        $q=trim((string)($_GET['q'] ?? ''));
        if(array_key_exists('category_id',$_GET)) Session::set('retail_category_id',max(0,(int)$_GET['category_id']));
        $categoryId=max(0,(int)Session::get('retail_category_id',0));
        $where="p.is_active=1 AND p.not_for_sale=0 AND p.item_type IN ('retail','menu','service')"; $params=[];
        if($categoryId>0){ $where.=' AND p.category_id=?'; $params[]=$categoryId; }
        if($q!==''){ $where.=' AND (p.name LIKE ? OR p.name_fr LIKE ? OR p.barcode LIKE ? OR p.sku LIKE ?)'; $like='%'.$q.'%'; array_push($params,$like,$like,$like,$like); }
        $limit=max(12,min(300,(int)setting('pos_items_per_page','80')));
        $products=$this->db->rows("SELECT p.*,c.name category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE {$where} ORDER BY c.sort_order,p.name LIMIT {$limit}",$params);
        $categories=$this->db->rows("SELECT c.id,c.name,c.name_fr,c.sort_order,COUNT(p.id) product_count FROM categories c LEFT JOIN products p ON p.category_id=c.id AND p.is_active=1 AND p.not_for_sale=0 AND p.item_type IN ('retail','menu','service') WHERE c.is_active=1 GROUP BY c.id,c.name,c.name_fr,c.sort_order HAVING product_count>0 ORDER BY c.sort_order,c.name");
        if($categoryId>0 && !$this->db->value('SELECT id FROM categories WHERE id=? AND is_active=1',[$categoryId])){ $categoryId=0; Session::set('retail_category_id',0); }
        $location=default_stock_location(); $inventory=new InventoryService($this->db);
        foreach($products as &$p){ $p['available_qty']=$inventory->availableToSell((int)$p['id'],$location); } unset($p);
        $stockLocationName=(string)($this->db->value('SELECT name FROM stock_locations WHERE id=?',[$location])??'Default Stock');
        $walkInId=walk_in_customer_id(); $selectedCustomerId=$this->selectedCustomerId();
        $customers=$this->db->rows('SELECT id,name,phone FROM customers WHERE is_active=1 ORDER BY CASE WHEN id=? THEN 0 WHEN id=? THEN 1 ELSE 2 END,name LIMIT 250',[$walkInId,$selectedCustomerId]);
        render('retail/sell',['title'=>'Sell','products'=>$products,'categories'=>$categories,'categoryId'=>$categoryId,'cart'=>$this->cart(),'customers'=>$customers,'selectedCustomerId'=>$selectedCustomerId,'walkInId'=>$walkInId,'q'=>$q,'stockLocationName'=>$stockLocationName]);
    }

    public function selectCustomer(): void
    {
        $this->guard(); $this->csrf();
        $walkIn=walk_in_customer_id(); $customerId=(int)($_POST['customer_id'] ?? 0);
        if($customerId<=0) $customerId=$walkIn;
        $customer=$this->db->row('SELECT id,name,phone FROM customers WHERE id=? AND is_active=1',[$customerId]);
        if(!$customer){ $customerId=$walkIn; $customer=$this->db->row('SELECT id,name,phone FROM customers WHERE id=?',[$customerId]); }
        if(!$customer) throw new \RuntimeException('Walk-in customer is not available. Run the Smart POS v1.5.3 upgrade.');
        Session::set('retail_customer_id',$customerId);
        if(is_ajax()) json_response(['ok'=>true,'message'=>'Customer selected: '.$customer['name'],'customer'=>$customer]);
        redirect(url('/sell'));
    }

    public function add(): void
    {
        $this->guard(); $this->csrf();
        $productId=(int)($_POST['product_id'] ?? 0); $barcode=trim((string)($_POST['barcode'] ?? $_POST['scan_code'] ?? ''));
        $product=$productId ? $this->db->row('SELECT * FROM products WHERE id=? AND is_active=1 AND not_for_sale=0',[$productId]) : null;
        if(!$product && $barcode!==''){
            $product=$this->db->row('SELECT * FROM products WHERE is_active=1 AND not_for_sale=0 AND (barcode=? OR sku=?) LIMIT 1',[$barcode,$barcode]);
            if(!$product){
                $variant=$this->db->row('SELECT pv.*,p.name product_name,p.sale_price product_sale_price,p.cost_price product_cost_price,p.unit,p.track_stock,p.item_type FROM product_variants pv JOIN products p ON p.id=pv.product_id WHERE pv.is_active=1 AND p.is_active=1 AND p.not_for_sale=0 AND (pv.barcode=? OR pv.sku=?) LIMIT 1',[$barcode,$barcode]);
                if($variant){ $product=['id'=>$variant['product_id'],'name'=>$variant['product_name'].' · '.$variant['name'],'sale_price'=>$variant['sale_price']?:$variant['product_sale_price'],'cost_price'=>$variant['cost_price']?:$variant['product_cost_price'],'unit'=>$variant['unit'],'track_stock'=>$variant['track_stock'],'item_type'=>$variant['item_type']]; }
            }
        }
        if(!$product){ if(is_ajax()) json_response(['ok'=>false,'message'=>'Product not found.'],404); flash('error','Product not found.'); redirect(url('/sell')); }
        $cart=$this->cart(); $id=(int)$product['id'];
        $newQty=(float)($cart[$id]['qty']??0)+1;
        if((int)($product['track_stock']??0)===1 && ($product['item_type']??'retail')!=='service'){
            $available=(new InventoryService($this->db))->availableToSell($id,default_stock_location()) ?? INF;
            if($newQty>$available+0.0001){$msg=$available<=0?'OUT OF STOCK. '.$product['name'].' cannot be sold until stock is received.':'Low stock. Only '.format_qty($available).' '.($product['unit']??'unit').' available.';if(is_ajax())json_response(['ok'=>false,'message'=>$msg],422);flash('error',$msg);redirect(url('/sell'));}
        }
        if(isset($cart[$id])) $cart[$id]['qty']=$newQty;
        else $cart[$id]=['id'=>$id,'name'=>$product['name'],'price'=>(float)$product['sale_price'],'cost'=>(float)$product['cost_price'],'qty'=>1,'unit'=>$product['unit']??'unit','track_stock'=>(int)($product['track_stock']??0)];
        $this->saveCart($cart);
        if(is_ajax()) json_response($this->cartPayload($cart,'Product added.'));
        redirect(url('/sell'));
    }

    public function updateCart(): void
    {
        $this->guard(); $this->csrf(); $id=(int)($_POST['product_id'] ?? 0); $qty=max(0,(float)($_POST['qty'] ?? 0));
        $cart=$this->cart();
        if(isset($cart[$id])) {
            if($qty<=0) unset($cart[$id]);
            else {
                if((int)($cart[$id]['track_stock']??0)===1){$available=(new InventoryService($this->db))->availableToSell($id,default_stock_location()) ?? INF;if($qty>$available+0.0001){$msg=$available<=0?'OUT OF STOCK. This product cannot be sold until stock is received.':'Low stock. Only '.format_qty($available).' '.($cart[$id]['unit']??'unit').' available.';if(is_ajax())json_response(['ok'=>false,'message'=>$msg],422);flash('error',$msg);redirect(url('/sell'));}}
                $cart[$id]['qty']=$qty;
            }
        }
        $this->saveCart($cart);
        if(is_ajax()) json_response($this->cartPayload($cart,'Basket updated.'));
        redirect(url('/sell'));
    }

    public function clear(): void { $this->guard(); $this->csrf(); $this->saveCart([]); $this->resetSelectedCustomer(); redirect(url('/sell')); }

    public function hold(): void
    {
        $this->guard(); $this->csrf(); $cart=$this->cart(); if(!$cart){ flash('error','There is no sale to hold.'); redirect(url('/sell')); }
        $total=$this->cartTotal($cart); $customerId=$this->selectedCustomerId();
        $this->db->begin(); try {
            $saleId=$this->db->insert('sales',['sale_code'=>code('HOLD'),'customer_id'=>$customerId,'cashier_id'=>Auth::id(),'shift_id'=>null,'status'=>'held','subtotal'=>$total,'total'=>$total,'amount_received'=>0,'change_amount'=>0,'notes'=>trim((string)($_POST['note'] ?? '')) ?: null]);
            foreach($cart as $r) $this->db->insert('sale_items',['sale_id'=>$saleId,'product_id'=>$r['id'],'product_name'=>$r['name'],'qty'=>$r['qty'],'unit_price'=>$r['price'],'cost_price'=>$r['cost'],'line_total'=>$r['qty']*$r['price']]);
            $this->db->commit(); $this->saveCart([]); $this->resetSelectedCustomer(); audit('hold_sale','sale',$saleId); flash('success','Sale held.');
        } catch(\Throwable $e){ $this->db->rollback(); throw $e; }
        redirect(url('/held-sales'));
    }

    public function held(): void
    {
        $this->guard(); $sales=$this->db->rows("SELECT s.*,c.name customer_name FROM sales s LEFT JOIN customers c ON c.id=s.customer_id WHERE s.status='held' ORDER BY s.created_at DESC");
        render('retail/held',['title'=>'Held Sales','sales'=>$sales]);
    }

    public function resume(string $id): void
    {
        $this->guard(); $sale=$this->db->row("SELECT * FROM sales WHERE id=? AND status='held'",[(int)$id]); if(!$sale){ flash('error','Held sale not found.'); redirect(url('/held-sales')); }
        $items=$this->db->rows('SELECT si.*,p.unit,p.track_stock FROM sale_items si JOIN products p ON p.id=si.product_id WHERE si.sale_id=?',[(int)$id]); $cart=[];
        foreach($items as $r) $cart[(int)$r['product_id']]=['id'=>(int)$r['product_id'],'name'=>$r['product_name'],'price'=>(float)$r['unit_price'],'cost'=>(float)$r['cost_price'],'qty'=>(float)$r['qty'],'unit'=>$r['unit']??'unit','track_stock'=>(int)($r['track_stock']??0)];
        $this->saveCart($cart); Session::set('retail_customer_id',(int)($sale['customer_id']?:walk_in_customer_id())); $this->db->query("UPDATE sales SET status='cancelled',notes=CONCAT(COALESCE(notes,''),' [resumed]') WHERE id=?",[(int)$id]);
        redirect(url('/sell'));
    }

    public function payment(): void
    {
        $this->guard(); $cart=$this->cart(); if(!$cart){ flash('error','Add products before payment.'); redirect(url('/sell')); }
        $walkInId=walk_in_customer_id(); $selectedCustomerId=$this->selectedCustomerId();
        $customers=$this->db->rows('SELECT id,name,phone FROM customers WHERE is_active=1 ORDER BY CASE WHEN id=? THEN 0 ELSE 1 END,name',[$walkInId]);
        $methods=enabled_payment_methods(); unset($methods['credit']);
        render('retail/payment',['title'=>'Payment','cart'=>$cart,'total'=>$this->cartTotal($cart),'customers'=>$customers,'methods'=>$methods,'selectedCustomerId'=>$selectedCustomerId,'walkInId'=>$walkInId,'layawayAllowed'=>(new LayawayService($this->db))->enabled()]);
    }

    public function checkout(): void
    {
        $this->guard(); $this->csrf(); $cart=$this->cart(); if(!$cart){ flash('error','Your sale is empty.'); redirect(url('/sell')); }
        $total=$this->cartTotal($cart); $walkInId=walk_in_customer_id(); $customerId=(int)($_POST['customer_id'] ?? $this->selectedCustomerId()); if($customerId<=0 || !(int)($this->db->value('SELECT id FROM customers WHERE id=? AND is_active=1 LIMIT 1',[$customerId]) ?: 0)) $customerId=$walkInId; Session::set('retail_customer_id',$customerId);
        $referralDiscount=0; $referralInfo=['applied'=>false];
        $referralCode=trim((string)($_POST['referral_code'] ?? ''));
        if($referralCode!=='' && $customerId!==$walkInId){
            $loyaltySvc=new LoyaltyService($this->db);
            $referrerId=$loyaltySvc->recordReferral($customerId,$referralCode);
            if($referrerId){
                $referralInfo=$loyaltySvc->applyReferralRewards($customerId,$total);
                $referralDiscount=(float)($referralInfo['welcome_discount']??0);
            }
        }
        if($referralDiscount>0){ $total=round($total-$referralDiscount,2); }
        $paymentService=new PaymentService($this->db); $shift=null;
        if(setting('require_shift','1')==='1') $shift=$paymentService->ensureShift();
        $paymentMode=(string)($_POST['payment_mode']??'single');
        if($paymentMode==='layaway') {
            $layaway=new LayawayService($this->db);
            if(!$layaway->enabled()){ flash('error','Layaway Payment is disabled by the administrator.'); redirect(url('/sell/payment')); }
            if($customerId===$walkInId){ flash('error','Register and select the customer before starting Pay Small Small & Collect Later. Walk-in Customer cannot use layaway.'); redirect(url('/sell/payment')); }
            $layRows=[]; foreach(['cash','momo','orange','card','bank'] as $m){ $amt=round(max(0,(float)($_POST['layaway_amount'][$m]??0)),2); if($amt>0)$layRows[]=['method'=>$m,'amount'=>$amt,'reference'=>trim((string)($_POST['layaway_reference'][$m]??''))?:null]; }
            try {
                $planId=$layaway->create($cart,$customerId,default_stock_location(),$layRows,$shift['id']??null,(float)($_POST['planned_installment_amount']??0),(string)($_POST['layaway_frequency']??'monthly'),($_POST['layaway_next_due_date']??'')?:null,($_POST['layaway_target_date']??'')?:null,trim((string)($_POST['layaway_note']??''))?:null,$_POST['layaway_change_method']??null);
                $this->saveCart([]); $this->resetSelectedCustomer(); audit('create_layaway','layaway',$planId,['customer_id'=>$customerId,'total'=>$total]);
                flash('success','Layaway plan created. The products are reserved and must stay in the shop until the full balance is paid.');
                redirect(url('/layaways/'.$planId));
            } catch(\Throwable $e){ flash('error',$e->getMessage()); redirect(url('/sell/payment')); }
        }
        $rows=[]; $shortfallAction=(string)($_POST['shortfall_action']??'complete');
        // Retail checkout must be settled now or explicitly converted to customer debt.
        // A crafted request must not be able to leave an untracked partial retail sale.
        if(!in_array($shortfallAction,['complete','debt'],true)) $shortfallAction='complete';
        $dueDate=($_POST['due_date']??'')?:null;
        if($paymentMode==='split'){
            foreach(['cash','momo','orange','card','bank'] as $m){
                $amt=(float)($_POST['split_amount'][$m]??0); if($amt>0) $rows[]=['method'=>$m,'amount'=>$amt,'reference'=>$_POST['split_reference'][$m]??null];
            }
        } else {
            $method=(string)($_POST['method']??'cash');
            if($method==='credit'){
                $dueDate=($_POST['due_date_credit']??'')?:$dueDate;
                if(!feature('debts') || setting('allow_debt','1')!=='1') { flash('error','Pay Later / debt is disabled by the administrator.'); redirect(url('/sell/payment')); }
                if($customerId===$walkInId){ flash('error','Choose a named customer for Pay Later. Walk-in Customer cannot carry debt.'); redirect(url('/sell/payment')); }
                $shortfallAction='debt';
            } else {
                if(!array_key_exists($method,enabled_payment_methods())) $method='cash';
                $amt=$method==='cash'?(float)($_POST['amount_received']??$total):$total;
                if($amt<=0){ flash('error','Enter the amount received.'); redirect(url('/sell/payment')); }
                $rows[]=['method'=>$method,'amount'=>$amt,'reference'=>$_POST['reference']??null];
            }
        }
        if($shortfallAction==='debt' && $customerId===$walkInId){ flash('error','Choose a named customer before registering debt. Walk-in Customer cannot carry debt.'); redirect(url('/sell/payment')); }
        $location=default_stock_location(); $inventory=new InventoryService($this->db);
        $this->db->begin();
        try {
            // Re-check stock inside the checkout transaction so another sale cannot silently drive stock below zero.
            foreach($cart as $r) $inventory->assertConsumable((int)$r['id'],(float)$r['qty'],$location);
            $saleId=$this->db->insert('sales',['sale_code'=>code('SALE'),'customer_id'=>$customerId,'cashier_id'=>Auth::id(),'shift_id'=>$shift['id'] ?? null,'status'=>'paid','subtotal'=>$total,'total'=>$total,'amount_received'=>0,'change_amount'=>0,'paid_at'=>date('Y-m-d H:i:s')]);
            foreach($cart as $r){
                $this->db->insert('sale_items',['sale_id'=>$saleId,'product_id'=>$r['id'],'product_name'=>$r['name'],'qty'=>$r['qty'],'unit_price'=>$r['price'],'cost_price'=>$r['cost'],'line_total'=>$r['qty']*$r['price']]);
                $inventory->consumeProduct((int)$r['id'],(float)$r['qty'],$location,'sale',$saleId);
            }
            if(!$rows && $shortfallAction==='debt'){
                if($customerId===$walkInId) throw new \RuntimeException('Choose a named customer before registering debt.');
                $debtId=$this->db->insert('debts',['debt_code'=>code('DEBT'),'customer_id'=>$customerId,'source_type'=>'sale','source_id'=>$saleId,'original_amount'=>$total,'remaining_amount'=>$total,'due_date'=>$dueDate,'status'=>'unpaid','created_by'=>Auth::id()]);
                $batchId=$this->db->insert('payment_batches',['batch_code'=>code('PAY'),'source_type'=>'sale','source_id'=>$saleId,'shift_id'=>$shift['id']??null,'total_due'=>$total,'tendered_total'=>0,'applied_total'=>$total,'change_amount'=>0,'change_method'=>null,'shortfall_amount'=>$total,'debt_id'=>$debtId,'received_by'=>Auth::id()]);
                $paymentService->addPayment('sale',$saleId,$total,'credit',$shift['id']??null,'Debt '.$debtId,$batchId,$total,0);
                $result=['tendered_total'=>0,'change'=>0,'debt_id'=>$debtId,'shortfall'=>$total];
            } else {
                $debtCustomerId=$customerId===$walkInId?null:$customerId; $result=$paymentService->processBatch('sale',$saleId,$total,$rows,$shift['id']??null,$debtCustomerId,$shortfallAction,$dueDate,$_POST['change_method']??null);
            }
            $this->db->query('UPDATE sales SET amount_received=?,change_amount=? WHERE id=?',[(float)$result['tendered_total'],(float)$result['change'],$saleId]);
            if($customerId===$walkInId) $this->db->query('UPDATE customers SET total_spent=total_spent+?,last_visit_at=NOW() WHERE id=?',[$total,$customerId]); else $this->db->query('UPDATE customers SET total_spent=total_spent+?,last_visit_at=NOW(),loyalty_points=loyalty_points+? WHERE id=?',[$total,(int)floor($total/1000),$customerId]);
            $this->db->commit();
            $this->saveCart([]); $this->resetSelectedCustomer(); audit('complete_sale','sale',$saleId,['payment_mode'=>$paymentMode,'total'=>$total,'change'=>$result['change'],'debt_id'=>$result['debt_id']??null]);
            redirect(url('/receipt/sale/'.$saleId));
        } catch(\Throwable $e){ $this->db->rollback(); flash('error',$e->getMessage()); redirect(url('/sell/payment')); }
    }

    public function receipt(string $id): void
    {
        $this->guard(); $sale=$this->db->row('SELECT s.*,c.name customer_name,u.name cashier_name FROM sales s LEFT JOIN customers c ON c.id=s.customer_id JOIN users u ON u.id=s.cashier_id WHERE s.id=?',[(int)$id]);
        if(!$sale) throw new \RuntimeException('Receipt not found.'); $items=$this->db->rows('SELECT * FROM sale_items WHERE sale_id=?',[(int)$id]); $payments=$this->db->rows("SELECT p.*,pb.batch_code,pb.change_method FROM payments p LEFT JOIN payment_batches pb ON pb.id=p.batch_id WHERE p.source_type='sale' AND p.source_id=? ORDER BY p.id",[(int)$id]);
        $batches=$this->db->rows("SELECT * FROM payment_batches WHERE source_type='sale' AND source_id=? ORDER BY id",[(int)$id]);
        $loyalty=null;
        if(!empty($sale['customer_id'])){
            $svc=new LoyaltyService($this->db);
            $loyalty=[
                'points_balance'=>(int)$svc->pointsBalance((int)$sale['customer_id']),
                'vip_tier'=>(string)$svc->vipTier((int)$sale['customer_id']),
                'points_earned'=>(int)floor((float)$sale['total']/1000),
            ];
        }
        view('retail/receipt',['sale'=>$sale,'items'=>$items,'payments'=>$payments,'batches'=>$batches,'loyalty'=>$loyalty]);
    }

    public function returns(): void
    {
        $this->guard(); $code=trim((string)($_GET['code'] ?? '')); $sale=null; $items=[];
        if($code!==''){ $sale=$this->db->row("SELECT * FROM sales WHERE sale_code=? AND status IN ('paid','partially_refunded')",[$code]); if($sale) $items=$this->db->rows("SELECT si.*,COALESCE((SELECT SUM(sri.qty) FROM sale_return_items sri WHERE sri.sale_item_id=si.id),0) returned_qty,COALESCE((SELECT SUM(rqi.qty) FROM refund_request_items rqi JOIN refund_requests rq ON rq.id=rqi.request_id WHERE rqi.sale_item_id=si.id AND rq.status IN ('pending','approved')),0) requested_qty FROM sale_items si WHERE si.sale_id=?",[$sale['id']]); }
        render('retail/returns',['title'=>'Returns','sale'=>$sale,'items'=>$items,'code'=>$code]);
    }

    public function processReturn(): void
    {
        $this->guard(); $this->csrf();
        $saleId=(int)($_POST['sale_id'] ?? 0); $sale=$this->db->row("SELECT * FROM sales WHERE id=? AND status IN ('paid','partially_refunded')",[$saleId]);
        if(!$sale) throw new \RuntimeException('Paid sale not found.');
        $qtys=$_POST['qty'] ?? []; $rows=[]; $total=0; $restock=isset($_POST['restock']);
        foreach($qtys as $saleItemId=>$qty){
            $qty=(float)$qty; if($qty<=0) continue;
            $si=$this->db->row('SELECT * FROM sale_items WHERE id=? AND sale_id=?',[(int)$saleItemId,$saleId]); if(!$si) continue;
            $already=(float)($this->db->value('SELECT COALESCE(SUM(qty),0) FROM sale_return_items WHERE sale_item_id=?',[(int)$saleItemId]) ?? 0);
            $reserved=(float)($this->db->value("SELECT COALESCE(SUM(rqi.qty),0) FROM refund_request_items rqi JOIN refund_requests rq ON rq.id=rqi.request_id WHERE rqi.sale_item_id=? AND rq.status IN ('pending','approved')",[(int)$saleItemId])??0);
            $max=max(0,(float)$si['qty']-$already-$reserved); $qty=min($qty,$max); if($qty<=0) continue;
            $amount=round($qty*(float)$si['unit_price'],2); $rows[]=[$si,$qty,$amount]; $total+=$amount;
        }
        if(!$rows){ flash('error','Choose at least one item that is still available for return.'); redirect(url('/returns?code='.rawurlencode((string)$sale['sale_code']))); }
        $this->db->begin(); try{
            $requestId=$this->db->insert('refund_requests',['request_code'=>code('RR'),'source_type'=>'sale','sale_id'=>$saleId,'order_id'=>null,'requested_by'=>Auth::id(),'status'=>'pending','total_amount'=>round($total,2),'reason'=>trim((string)($_POST['reason']??''))?:null]);
            foreach($rows as [$si,$qty,$amount]) $this->db->insert('refund_request_items',['request_id'=>$requestId,'order_item_id'=>null,'sale_item_id'=>$si['id'],'product_id'=>$si['product_id'],'qty'=>$qty,'amount'=>$amount,'restock'=>$restock?1:0]);
            $this->db->commit(); audit('retail_return_requested','refund_request',$requestId,['sale_id'=>$saleId,'total'=>$total]);
        } catch(\Throwable $e){$this->db->rollback();throw $e;}
        flash('success','Return / refund request created. An admin, manager or accountant must approve it before money is returned.');
        redirect(url('/refunds'));
    }

}
