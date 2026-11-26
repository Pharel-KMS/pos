<?php
namespace SmartPOS\Controllers;

use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;
use SmartPOS\Services\InventoryService;
use SmartPOS\Services\PaymentService;

final class WebsiteOrderController extends Controller
{
    private function guard(): void { $this->requireRole('admin','manager','cashier','customer_care','accountant','waiter'); }

    private function order(int $id): array
    {
        $o=$this->db->row("SELECT wo.*,c.name customer_name,c.phone customer_phone,c.email customer_email,c.town customer_town,c.quarter customer_quarter,sl.name stock_location_name,u.name confirmed_by_name,w.name waiter_name,t.name table_name,ho.status hospitality_status FROM website_orders wo JOIN customers c ON c.id=wo.customer_id JOIN stock_locations sl ON sl.id=wo.stock_location_id LEFT JOIN users u ON u.id=wo.confirmed_by LEFT JOIN users w ON w.id=wo.waiter_id LEFT JOIN pos_tables t ON t.id=wo.table_id LEFT JOIN orders ho ON ho.id=wo.hospitality_order_id WHERE wo.id=?",[$id]);
        if(!$o) throw new \RuntimeException('Online order not found.');
        if((Auth::user()['role']??'')==='waiter' && ($o['channel']??'retail')!=='hospitality') throw new \RuntimeException('This order is not available in the waiter workspace.');
        return $o;
    }

    private function hospitalityRecalc(int $orderId): void
    {
        $subtotal=(float)($this->db->value("SELECT COALESCE(SUM(line_total),0) FROM order_items WHERE order_id=? AND status!='cancelled'",[$orderId])??0);
        $order=$this->db->row('SELECT discount,tax FROM orders WHERE id=?',[$orderId])?:['discount'=>0,'tax'=>0];
        $discount=min($subtotal,max(0,(float)$order['discount']));$tax=max(0,(float)$order['tax']);$total=max(0,$subtotal-$discount+$tax);
        $this->db->query('UPDATE orders SET subtotal=?,discount=?,total=?,updated_at=NOW() WHERE id=?',[$subtotal,$discount,$total,$orderId]);
    }

    public function index(): void
    {
        $this->guard();$status=trim((string)($_GET['status']??''));$channel=trim((string)($_GET['channel']??''));$params=[];$where='1=1';$role=(string)(Auth::user()['role']??'');
        if($role==='waiter'){$where.=" AND wo.channel='hospitality'";}
        elseif(in_array($channel,['retail','hospitality'],true)){$where.=' AND wo.channel=?';$params[]=$channel;}
        if(in_array($status,['pending','confirmed','assigned','awaiting_payment','completed','cancelled'],true)){$where.=' AND wo.status=?';$params[]=$status;}
        $orders=$this->db->rows("SELECT wo.*,c.name customer_name,c.phone customer_phone,t.name table_name,u.name waiter_name,ho.status hospitality_status FROM website_orders wo JOIN customers c ON c.id=wo.customer_id LEFT JOIN pos_tables t ON t.id=wo.table_id LEFT JOIN users u ON u.id=wo.waiter_id LEFT JOIN orders ho ON ho.id=wo.hospitality_order_id WHERE {$where} ORDER BY FIELD(wo.status,'pending','confirmed','assigned','awaiting_payment','completed','cancelled'),wo.id DESC LIMIT 300",$params);
        render('website_orders/index',['title'=>business_mode()==='hospitality'?'Online Menu Orders':'Website Orders','orders'=>$orders,'status'=>$status,'channel'=>$channel]);
    }

    public function show(string $id): void
    {
        $this->guard();$order=$this->order((int)$id);$items=$this->db->rows("SELECT woi.*,p.image_path,oi.status preparation_status FROM website_order_items woi JOIN products p ON p.id=woi.product_id LEFT JOIN order_items oi ON oi.id=woi.order_item_id WHERE woi.website_order_id=? ORDER BY woi.id",[(int)$id]);
        $freeTables=[];$waiters=[];
        if(($order['channel']??'retail')==='hospitality' && in_array($order['status'],['pending','confirmed'],true)){
            $freeTables=$this->db->rows("SELECT t.* FROM pos_tables t WHERE t.is_active=1 AND NOT EXISTS(SELECT 1 FROM orders o WHERE o.table_id=t.id AND o.status NOT IN ('paid','cancelled')) ORDER BY t.area,t.name");
            if(in_array(Auth::user()['role']??'',['admin','manager'],true))$waiters=$this->db->rows("SELECT id,name FROM users WHERE role='waiter' AND is_active=1 ORDER BY name");
        }
        render('website_orders/show',['title'=>(($order['channel']??'retail')==='hospitality'?'Online Menu Order ':'Website Order ').$order['order_code'],'order'=>$order,'items'=>$items,'freeTables'=>$freeTables,'waiters'=>$waiters]);
    }

    public function confirm(string $id): void
    {
        $this->requireRole('admin','manager','customer_care');$this->csrf();$order=$this->order((int)$id);if(($order['channel']??'retail')!=='retail')throw new \RuntimeException('Hospitality orders are accepted by allocating them to a table.');if($order['status']!=='pending')throw new \RuntimeException('Only a new website order can be confirmed.');
        $inv=new InventoryService($this->db);foreach($this->db->rows('SELECT product_id,qty,COALESCE(stock_location_id,?) stock_location_id FROM website_order_items WHERE website_order_id=?',[(int)$order['stock_location_id'],(int)$id]) as $item)$inv->assertConsumable((int)$item['product_id'],(float)$item['qty'],(int)$item['stock_location_id'],null,(int)$id);
        $this->db->update('website_orders',['status'=>'confirmed','confirmed_by'=>Auth::id(),'confirmed_at'=>date('Y-m-d H:i:s')],'id=:id',['id'=>(int)$id]);audit('confirm_website_order','website_order',(int)$id);flash('success','Website order confirmed. Stock remains reserved until payment is completed or the order is cancelled.');redirect(url('/website-orders/'.$id));
    }

    public function allocate(string $id): void
    {
        $this->requireRole('admin','manager','waiter');$this->csrf();$order=$this->order((int)$id);if(($order['channel']??'retail')!=='hospitality')throw new \RuntimeException('Only online menu orders can be allocated to a table.');if(!in_array($order['status'],['pending','confirmed'],true))throw new \RuntimeException('This online order has already been allocated or closed.');
        $tableId=(int)($_POST['table_id']??0);$table=$this->db->row('SELECT * FROM pos_tables WHERE id=? AND is_active=1',[$tableId]);if(!$table)throw new \RuntimeException('Choose an active table.');
        $existing=$this->db->row("SELECT id FROM orders WHERE table_id=? AND status NOT IN ('paid','cancelled') LIMIT 1",[$tableId]);if($existing)throw new \RuntimeException('That table already has an open bill. Choose another table.');
        $role=(string)(Auth::user()['role']??'');$waiterId=$role==='waiter'?(int)Auth::id():(int)($_POST['waiter_id']??0);if($waiterId<=0)$waiterId=(int)($this->db->value("SELECT id FROM users WHERE role='waiter' AND is_active=1 ORDER BY id LIMIT 1")??0);if($waiterId<=0)throw new \RuntimeException('Create or choose an active waiter before allocating this order.');
        $waiterExists=(int)($this->db->value("SELECT COUNT(*) FROM users WHERE id=? AND role='waiter' AND is_active=1",[$waiterId])??0)>0;if(!$waiterExists)throw new \RuntimeException('The selected waiter is not active.');
        $items=$this->db->rows('SELECT * FROM website_order_items WHERE website_order_id=? ORDER BY id',[(int)$id]);if(!$items)throw new \RuntimeException('The online order has no items.');$inv=new InventoryService($this->db);
        $this->db->begin();try{
            foreach($items as $item){$loc=(int)($item['stock_location_id']?:$order['stock_location_id']);$this->db->query('SELECT qty FROM product_stock WHERE product_id=? AND location_id=? FOR UPDATE',[(int)$item['product_id'],$loc]);$inv->assertConsumable((int)$item['product_id'],(float)$item['qty'],$loc,null,(int)$id);}
            $hospitalityOrderId=$this->db->insert('orders',['order_code'=>code('ORD'),'order_type'=>'table','table_id'=>$tableId,'customer_id'=>(int)$order['customer_id'],'waiter_id'=>$waiterId,'guests'=>max(1,(int)($order['guest_count']??1)),'status'=>'open','notes'=>trim((string)($order['notes']??''))?:('Online order '.$order['order_code'])]);
            foreach($items as $item){$orderItemId=$this->db->insert('order_items',['order_id'=>$hospitalityOrderId,'product_id'=>$item['product_id'],'product_name'=>$item['product_name'],'qty'=>$item['qty'],'unit_price'=>$item['unit_price'],'cost_price'=>$item['cost_price'],'line_total'=>$item['line_total'],'destination'=>$item['destination']??'none','status'=>'draft','round_no'=>0,'note'=>$item['client_note']??null]);$this->db->query('UPDATE website_order_items SET order_item_id=? WHERE id=?',[$orderItemId,$item['id']]);}
            $this->hospitalityRecalc($hospitalityOrderId);
            $this->db->update('website_orders',['status'=>'assigned','hospitality_order_id'=>$hospitalityOrderId,'table_id'=>$tableId,'waiter_id'=>$waiterId,'allocated_at'=>date('Y-m-d H:i:s')],'id=:id',['id'=>(int)$id]);
            $this->db->commit();audit('allocate_online_menu_order','website_order',(int)$id,['order_id'=>$hospitalityOrderId,'table_id'=>$tableId,'waiter_id'=>$waiterId]);flash('success','Online order allocated to '.$table['name'].'. Review the items, then send them to the bar or kitchen.');redirect(url('/hospitality/order/'.$hospitalityOrderId));
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
    }

    public function cancel(string $id): void
    {
        $this->requireRole('admin','manager','customer_care');$this->csrf();$order=$this->order((int)$id);if(!in_array($order['status'],['pending','confirmed'],true))throw new \RuntimeException('This order can no longer be cancelled here.');$reason=trim((string)($_POST['reason']??''));if($reason==='')throw new \RuntimeException('Enter the cancellation reason.');
        $this->db->begin();try{$this->db->update('website_orders',['status'=>'cancelled','cancelled_by'=>Auth::id(),'cancelled_at'=>date('Y-m-d H:i:s'),'cancellation_reason'=>$reason],'id=:id',['id'=>(int)$id]);$this->db->query('UPDATE website_order_items SET reservation_active=0 WHERE website_order_id=?',[(int)$id]);$this->db->commit();}catch(\Throwable $e){$this->db->rollback();throw $e;}
        audit('cancel_website_order','website_order',(int)$id,['reason'=>$reason]);flash('success','Online order cancelled. Its reserved stock is available again.');redirect(url('/website-orders/'.$id));
    }

    public function payment(string $id): void
    {
        $this->requireRole('admin','manager','cashier','accountant');$order=$this->order((int)$id);if(($order['channel']??'retail')!=='retail'){
            if(!empty($order['hospitality_order_id']))redirect(url('/cashier/payment/'.$order['hospitality_order_id']));
            throw new \RuntimeException('The waiter must allocate this menu order to a table before payment.');
        }
        if(!in_array($order['status'],['pending','confirmed'],true))throw new \RuntimeException('This website order is not awaiting payment.');$items=$this->db->rows('SELECT * FROM website_order_items WHERE website_order_id=? ORDER BY id',[(int)$id]);render('website_orders/payment',['title'=>'Website Order Payment','order'=>$order,'items'=>$items,'methods'=>enabled_tender_methods()]);
    }

    public function complete(string $id): void
    {
        $this->requireRole('admin','manager','cashier','accountant');$this->csrf();$order=$this->order((int)$id);if(($order['channel']??'retail')!=='retail')throw new \RuntimeException('Restaurant/bar website orders are paid through the normal table cashier workflow.');if(!in_array($order['status'],['pending','confirmed'],true))throw new \RuntimeException('This website order has already been completed or cancelled.');
        $paymentMode=(string)($_POST['payment_mode']??'single');$rows=[];if($paymentMode==='split'){foreach(['cash','momo','orange','card','bank'] as $m){$a=(float)($_POST['split_amount'][$m]??0);if($a>0)$rows[]=['method'=>$m,'amount'=>$a,'reference'=>$_POST['split_reference'][$m]??null];}}else{$m=(string)($_POST['method']??'cash');$a=(float)($_POST['amount_received']??$order['total']);if($a>0)$rows[]=['method'=>$m,'amount'=>$a,'reference'=>$_POST['reference']??null];}
        if(!$rows)throw new \RuntimeException('Enter the payment received.');$shortfall=(string)($_POST['shortfall_action']??'complete');if(!in_array($shortfall,['complete','debt'],true))$shortfall='complete';$payment=new PaymentService($this->db);$shift=null;if((Auth::user()['role']??'')==='cashier')$shift=$payment->ensureShift();else$shift=$payment->openShiftFor((int)Auth::id());
        $items=$this->db->rows('SELECT * FROM website_order_items WHERE website_order_id=? ORDER BY id',[(int)$id]);$inv=new InventoryService($this->db);
        $this->db->begin();try{
            foreach($items as $item){$loc=(int)($item['stock_location_id']?:$order['stock_location_id']);$this->db->query('SELECT qty FROM product_stock WHERE product_id=? AND location_id=? FOR UPDATE',[(int)$item['product_id'],$loc]);$inv->assertConsumable((int)$item['product_id'],(float)$item['qty'],$loc,null,(int)$id);}
            $saleId=$this->db->insert('sales',['sale_code'=>code('WEBSALE'),'customer_id'=>$order['customer_id'],'cashier_id'=>Auth::id(),'shift_id'=>$shift['id']??null,'stock_location_id'=>(int)$order['stock_location_id'],'status'=>'paid','subtotal'=>$order['subtotal'],'total'=>$order['total'],'amount_received'=>0,'change_amount'=>0,'paid_at'=>date('Y-m-d H:i:s')]);
            foreach($items as $item){$loc=(int)($item['stock_location_id']?:$order['stock_location_id']);$this->db->insert('sale_items',['sale_id'=>$saleId,'product_id'=>$item['product_id'],'product_name'=>$item['product_name'],'qty'=>$item['qty'],'unit_price'=>$item['unit_price'],'cost_price'=>$item['cost_price'],'line_total'=>$item['line_total']]);$inv->consumeProduct((int)$item['product_id'],(float)$item['qty'],$loc,'sale',$saleId,null,(int)$id);}
            $result=$payment->processBatch('sale',$saleId,(float)$order['total'],$rows,$shift['id']??null,(int)$order['customer_id'],$shortfall,($_POST['due_date']??'')?:null,$_POST['change_method']??null);
            $this->db->query('UPDATE sales SET amount_received=?,change_amount=? WHERE id=?',[(float)$result['tendered_total'],(float)$result['change'],$saleId]);$this->db->query('UPDATE customers SET total_spent=total_spent+?,last_visit_at=NOW(),loyalty_points=loyalty_points+? WHERE id=?',[(float)$order['total'],(int)floor((float)$order['total']/1000),(int)$order['customer_id']]);
            $this->db->update('website_orders',['status'=>'completed','sale_id'=>$saleId,'completed_by'=>Auth::id(),'completed_at'=>date('Y-m-d H:i:s')],'id=:id',['id'=>(int)$id]);$this->db->query('UPDATE website_order_items SET reservation_active=0 WHERE website_order_id=?',[(int)$id]);
            $this->db->commit();audit('complete_website_order','website_order',(int)$id,['sale_id'=>$saleId]);flash('success','Website order paid and converted to a Smart POS sale. Stock was deducted once.');redirect(url('/receipt/sale/'.$saleId));
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
    }
}
