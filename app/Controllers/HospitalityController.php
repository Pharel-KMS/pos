<?php
namespace SmartPOS\Controllers;

use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;

final class HospitalityController extends Controller
{
    private function guard(): void { $this->requireRole('admin','manager','waiter','cashier'); }
    private function recalc(int $orderId): void
    {
        $subtotal=(float)($this->db->value("SELECT COALESCE(SUM(line_total),0) FROM order_items WHERE order_id=? AND status!='cancelled'",[$orderId]) ?? 0);
        $order=$this->db->row('SELECT discount,tax FROM orders WHERE id=?',[$orderId]) ?: ['discount'=>0,'tax'=>0];
        $discount=min($subtotal,max(0,(float)$order['discount'])); $tax=max(0,(float)$order['tax']);
        $total=max(0,$subtotal-$discount+$tax);
        $this->db->query('UPDATE orders SET subtotal=?,discount=?,total=? WHERE id=?',[$subtotal,$discount,$total,$orderId]);
    }

    public function tables(): void
    {
        $this->guard();
        $area=trim((string)($_GET['area'] ?? ''));
        $areas=$this->db->rows('SELECT DISTINCT area FROM pos_tables WHERE is_active=1 ORDER BY area');
        $params=[]; $filter=''; if($area!==''){ $filter=' AND t.area=?'; $params[]=$area; }
        $tables=$this->db->rows("SELECT t.*,o.id order_id,o.order_code,o.status order_status,o.total,o.waiter_id,u.name waiter_name,o.updated_at FROM pos_tables t LEFT JOIN orders o ON o.id=(SELECT o2.id FROM orders o2 WHERE o2.table_id=t.id AND o2.status NOT IN ('paid','cancelled') ORDER BY o2.id DESC LIMIT 1) LEFT JOIN users u ON u.id=o.waiter_id WHERE t.is_active=1 {$filter} ORDER BY t.area,t.name",$params);
        $onlinePending=(int)($this->db->value("SELECT COUNT(*) FROM website_orders WHERE channel='hospitality' AND status IN ('pending','confirmed')")??0);
        render('hospitality/tables',['title'=>'Tables','tables'=>$tables,'areas'=>$areas,'area'=>$area,'onlinePending'=>$onlinePending]);
    }

    public function manageTables(): void
    {
        $this->requireRole('admin','manager'); $tables=$this->db->rows('SELECT * FROM pos_tables ORDER BY area,name'); render('hospitality/manage_tables',['title'=>'Manage Tables','tables'=>$tables]);
    }
    public function saveTable(): void
    {
        $this->requireRole('admin','manager'); $this->csrf(); $id=(int)($_POST['id'] ?? 0); $data=['name'=>trim((string)($_POST['name'] ?? '')),'area'=>trim((string)($_POST['area'] ?? 'Main Bar')) ?: 'Main Bar','seats'=>max(1,(int)($_POST['seats'] ?? 4)),'is_active'=>isset($_POST['is_active'])?1:0]; if($data['name']==='') throw new \RuntimeException('Table name is required.'); if($id)$this->db->update('pos_tables',$data,'id=:id',['id'=>$id]); else $id=$this->db->insert('pos_tables',$data); flash('success','Table saved.'); redirect(url('/tables/manage'));
    }

    public function openTableForm(string $id): void
    {
        $this->guard(); $table=$this->db->row('SELECT * FROM pos_tables WHERE id=? AND is_active=1',[(int)$id]); if(!$table) throw new \RuntimeException('Table not found.');
        $existing=$this->db->row("SELECT id FROM orders WHERE table_id=? AND status NOT IN ('paid','cancelled') ORDER BY id DESC LIMIT 1",[(int)$id]); if($existing) redirect(url('/hospitality/order/'.$existing['id']));
        $customers=$this->db->rows('SELECT id,name,phone FROM customers WHERE is_active=1 ORDER BY name LIMIT 200'); $waiters=$this->db->rows("SELECT id,name FROM users WHERE role='waiter' AND is_active=1 ORDER BY name");
        render('hospitality/open_table',['title'=>'Open '.$table['name'],'table'=>$table,'customers'=>$customers,'waiters'=>$waiters]);
    }

    public function openTable(): void
    {
        $this->guard(); $this->csrf(); $tableId=(int)($_POST['table_id'] ?? 0);
        $table=$this->db->row('SELECT * FROM pos_tables WHERE id=? AND is_active=1',[$tableId]); if(!$table) throw new \RuntimeException('Table not found.');
        $existing=$this->db->row("SELECT id FROM orders WHERE table_id=? AND status NOT IN ('paid','cancelled') ORDER BY id DESC LIMIT 1",[$tableId]);
        if($existing) redirect(url('/hospitality/order/'.$existing['id']));
        $orderId=$this->db->insert('orders',['order_code'=>code('ORD'),'order_type'=>'table','table_id'=>$tableId,'customer_id'=>(int)($_POST['customer_id'] ?? 0) ?: null,'waiter_id'=>(in_array(Auth::user()['role'] ?? '',['admin','manager'],true) && (int)($_POST['waiter_id'] ?? 0) ? (int)$_POST['waiter_id'] : Auth::id()),'guests'=>max(1,(int)($_POST['guests'] ?? $table['seats'])),'status'=>'open']);
        audit('open_table','order',$orderId,['table'=>$table['name']]); redirect(url('/hospitality/order/'.$orderId));
    }

    public function counter(): void
    {
        $this->guard(); $this->csrf();
        $type=$_POST['order_type'] ?? 'counter'; if(!in_array($type,['counter','takeaway','delivery'],true)) $type='counter';
        if($type==='takeaway' && !feature('takeaway')) throw new \RuntimeException('Takeaway is not enabled.');
        if($type==='delivery' && !feature('delivery')) throw new \RuntimeException('Delivery is not enabled.');
        if($type==='counter' && !feature('bar',true)) throw new \RuntimeException('Bar Counter is not enabled.');
        $orderId=$this->db->insert('orders',['order_code'=>code('ORD'),'order_type'=>$type,'table_id'=>null,'customer_id'=>(int)($_POST['customer_id'] ?? 0) ?: null,'waiter_id'=>Auth::id(),'guests'=>1,'status'=>'open']);
        redirect(url('/hospitality/order/'.$orderId));
    }

    public function orders(): void
    {
        $this->guard(); $status=trim((string)($_GET['status'] ?? ''));
        $params=[]; $where="o.status NOT IN ('paid','cancelled')"; if($status!==''){ $where='o.status=?'; $params[]=$status; }
        $orders=$this->db->rows("SELECT o.*,t.name table_name,u.name waiter_name,c.name customer_name FROM orders o LEFT JOIN pos_tables t ON t.id=o.table_id LEFT JOIN users u ON u.id=o.waiter_id LEFT JOIN customers c ON c.id=o.customer_id WHERE {$where} ORDER BY o.updated_at DESC",$params);
        render('hospitality/orders',['title'=>'Orders','orders'=>$orders,'status'=>$status]);
    }

    public function order(string $id): void
    {
        $this->guard(); $orderId=(int)$id;
        $order=$this->db->row('SELECT o.*,t.name table_name,t.area,t.seats,u.name waiter_name,c.name customer_name FROM orders o LEFT JOIN pos_tables t ON t.id=o.table_id LEFT JOIN users u ON u.id=o.waiter_id LEFT JOIN customers c ON c.id=o.customer_id WHERE o.id=?',[$orderId]);
        if(!$order) throw new \RuntimeException('Order not found.');
        $items=$this->db->rows('SELECT * FROM order_items WHERE order_id=? ORDER BY CASE WHEN status="draft" THEN 0 ELSE 1 END,round_no,id',[$orderId]);
        $categories=$this->db->rows("SELECT * FROM categories WHERE is_active=1 AND business_scope IN ('hospitality','both') ORDER BY sort_order,name");
        $cat=(int)($_GET['category'] ?? 0); $q=trim((string)($_GET['q'] ?? '')); $where="p.is_active=1 AND p.item_type IN ('menu','retail','service')"; $params=[];
        if($cat){$where.=' AND p.category_id=?';$params[]=$cat;} if($q!==''){ $where.=' AND (p.name LIKE ? OR p.name_fr LIKE ? OR p.barcode LIKE ?)';$like='%'.$q.'%';array_push($params,$like,$like,$like);}
        $products=$this->db->rows("SELECT p.*,c.destination,c.name category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE {$where} ORDER BY c.sort_order,p.name LIMIT 120",$params);
        $websiteOrder=$this->db->row("SELECT * FROM website_orders WHERE channel='hospitality' AND hospitality_order_id=? LIMIT 1",[$orderId]);
        render('hospitality/order',['title'=>($order['table_name'] ?: ucfirst($order['order_type'])),'order'=>$order,'items'=>$items,'products'=>$products,'categories'=>$categories,'category'=>$cat,'q'=>$q,'websiteOrder'=>$websiteOrder]);
    }

    public function addItem(): void
    {
        $this->guard(); $this->csrf(); $orderId=(int)($_POST['order_id'] ?? 0); $productId=(int)($_POST['product_id'] ?? 0); $barcode=trim((string)($_POST['barcode'] ?? $_POST['scan_code'] ?? ''));
        $order=$this->db->row("SELECT * FROM orders WHERE id=? AND status NOT IN ('paid','cancelled','waiting_payment')",[$orderId]); if(!$order) throw new \RuntimeException('This order cannot be changed.');
        if(!$productId && $barcode!==''){
            $productId=(int)($this->db->value('SELECT id FROM products WHERE is_active=1 AND not_for_sale=0 AND (barcode=? OR sku=?) LIMIT 1',[$barcode,$barcode]) ?: 0);
            if(!$productId) $productId=(int)($this->db->value('SELECT product_id FROM product_variants WHERE is_active=1 AND (barcode=? OR sku=?) LIMIT 1',[$barcode,$barcode]) ?: 0);
        }
        $p=$this->db->row('SELECT p.*,COALESCE(c.destination,"none") destination FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.id=? AND p.is_active=1 AND p.not_for_sale=0',[$productId]); if(!$p){ if(is_ajax()) json_response(['ok'=>false,'message'=>'Menu item not found.'],404); throw new \RuntimeException('Item not found.'); }
        $existing=$this->db->row("SELECT * FROM order_items WHERE order_id=? AND product_id=? AND status='draft' AND COALESCE(note,'')='' LIMIT 1",[$orderId,$productId]);
        if($existing){ $qty=(float)$existing['qty']+1; $this->db->query('UPDATE order_items SET qty=?,line_total=? WHERE id=?',[$qty,$qty*(float)$p['sale_price'],$existing['id']]); }
        else $this->db->insert('order_items',['order_id'=>$orderId,'product_id'=>$productId,'product_name'=>$p['name'],'qty'=>1,'unit_price'=>$p['sale_price'],'cost_price'=>$p['cost_price'],'line_total'=>$p['sale_price'],'destination'=>$p['destination'] ?? 'none','status'=>'draft','round_no'=>0]);
        $this->recalc($orderId); audit('add_order_item','order',$orderId,['product_id'=>$productId]);
        if(is_ajax()) json_response(['ok'=>true,'message'=>$p['name'].' added']); redirect(url('/hospitality/order/'.$orderId));
    }

    public function updateItem(): void
    {
        $this->guard(); $this->csrf(); $itemId=(int)($_POST['item_id'] ?? 0); $qty=max(.001,(float)($_POST['qty'] ?? 1));
        $item=$this->db->row('SELECT * FROM order_items WHERE id=?',[$itemId]); if(!$item || $item['status']!=='draft') throw new \RuntimeException('Only unsent items can be changed.');
        $note=trim((string)($_POST['note'] ?? $item['note'] ?? '')) ?: null; $this->db->query('UPDATE order_items SET qty=?,line_total=?,note=? WHERE id=?',[$qty,$qty*(float)$item['unit_price'],$note,$itemId]); $this->recalc((int)$item['order_id']);
        redirect(url('/hospitality/order/'.$item['order_id']));
    }

    public function removeItem(): void
    {
        $this->guard(); $this->csrf(); $itemId=(int)($_POST['item_id'] ?? 0); $item=$this->db->row('SELECT * FROM order_items WHERE id=?',[$itemId]);
        if(!$item || $item['status']!=='draft') throw new \RuntimeException('Sent items cannot be removed here.');
        $this->db->query('DELETE FROM order_items WHERE id=?',[$itemId]); $this->recalc((int)$item['order_id']); redirect(url('/hospitality/order/'.$item['order_id']));
    }

    public function send(): void
    {
        $this->guard(); $this->csrf(); $orderId=(int)($_POST['order_id'] ?? 0); $order=$this->db->row("SELECT * FROM orders WHERE id=? AND status NOT IN ('paid','cancelled','waiting_payment')",[$orderId]); if(!$order) throw new \RuntimeException('Order cannot be sent.');
        $drafts=(int)($this->db->value("SELECT COUNT(*) FROM order_items WHERE order_id=? AND status='draft'",[$orderId]) ?? 0); if(!$drafts){ flash('error','Add an item before sending.'); redirect(url('/hospitality/order/'.$orderId)); }
        $round=(int)($this->db->value('SELECT COALESCE(MAX(round_no),0)+1 FROM order_items WHERE order_id=?',[$orderId]) ?? 1);
        $noneItems=$this->db->rows("SELECT * FROM order_items WHERE order_id=? AND status='draft' AND destination='none'",[$orderId]);
        $this->db->query("UPDATE order_items SET status=CASE WHEN destination='none' THEN 'ready' ELSE 'pending' END,round_no=?,sent_at=NOW(),ready_at=CASE WHEN destination='none' THEN NOW() ELSE ready_at END WHERE order_id=? AND status='draft'",[$round,$orderId]);
        if($noneItems){
            $inv=new \SmartPOS\Services\InventoryService($this->db);
            foreach($noneItems as $ni){
                $web=$this->db->row("SELECT wo.id website_order_id,woi.id website_item_id,woi.stock_location_id FROM website_orders wo JOIN website_order_items woi ON woi.website_order_id=wo.id WHERE wo.channel='hospitality' AND wo.hospitality_order_id=? AND woi.order_item_id=? LIMIT 1",[$orderId,$ni['id']]);
                $loc=(int)($web['stock_location_id']??default_stock_location());
                $inv->consumeProduct((int)$ni['product_id'],(float)$ni['qty'],$loc,'order',$orderId,null,$web?(int)$web['website_order_id']:null);
                if($web)$this->db->query('UPDATE website_order_items SET reservation_active=0 WHERE id=?',[(int)$web['website_item_id']]);
            }
        }
        $this->db->query("UPDATE orders SET status='sent',updated_at=NOW() WHERE id=?",[$orderId]); audit('send_order','order',$orderId,['round'=>$round]);
        flash('success','Order sent. Bar and kitchen received their items.'); redirect(url('/hospitality/order/'.$orderId));
    }

    public function markServed(): void
    {
        $this->guard(); $this->csrf(); $itemId=(int)($_POST['item_id'] ?? 0); $item=$this->db->row('SELECT * FROM order_items WHERE id=?',[$itemId]); if(!$item) throw new \RuntimeException('Item not found.');
        $this->db->query("UPDATE order_items SET status='served',served_at=NOW() WHERE id=? AND status='ready'",[$itemId]);
        $remaining=(int)($this->db->value("SELECT COUNT(*) FROM order_items WHERE order_id=? AND status NOT IN ('served','cancelled')",[$item['order_id']]) ?? 0); if($remaining===0) $this->db->query("UPDATE orders SET status='served' WHERE id=?",[$item['order_id']]);
        redirect(url('/hospitality/order/'.$item['order_id']));
    }

    public function requestPayment(): void
    {
        $this->guard(); $this->csrf(); $orderId=(int)($_POST['order_id'] ?? 0); $order=$this->db->row("SELECT * FROM orders WHERE id=? AND status NOT IN ('paid','cancelled')",[$orderId]); if(!$order) throw new \RuntimeException('Order not found.');
        $draft=(int)($this->db->value("SELECT COUNT(*) FROM order_items WHERE order_id=? AND status='draft'",[$orderId]) ?? 0); if($draft){ flash('error','Send the unsent items first.'); redirect(url('/hospitality/order/'.$orderId)); }
        $this->db->query("UPDATE orders SET status='waiting_payment',updated_at=NOW() WHERE id=?",[$orderId]);
        $this->db->query("UPDATE website_orders SET status='awaiting_payment',payment_requested_at=NOW(),updated_at=NOW() WHERE channel='hospitality' AND hospitality_order_id=? AND status IN ('assigned','confirmed','pending')",[$orderId]);
        audit('request_payment','order',$orderId); flash('success','Bill sent to cashier. The online customer can no longer add items to this order.'); redirect(url('/hospitality/order/'.$orderId));
    }


    public function applyDiscount(): void
    {
        $this->requireRole('admin','manager','cashier','waiter'); $this->csrf(); $orderId=(int)($_POST['order_id']??0);
        $order=$this->db->row("SELECT id,subtotal,status FROM orders WHERE id=? AND status NOT IN ('paid','cancelled')",[$orderId]); if(!$order) throw new \RuntimeException('Order not found.');
        $discount=max(0,(float)($_POST['discount']??0)); $discount=min($discount,(float)$order['subtotal']);
        $this->db->query('UPDATE orders SET discount=? WHERE id=?',[$discount,$orderId]); $this->recalc($orderId); audit('order_discount','order',$orderId,['discount'=>$discount]); redirect(url('/hospitality/order/'.$orderId));
    }
    public function updateNote(): void
    {
        $this->guard(); $this->csrf(); $orderId=(int)($_POST['order_id']??0); $note=trim((string)($_POST['notes']??''))?:null;
        $this->db->query("UPDATE orders SET notes=? WHERE id=? AND status NOT IN ('paid','cancelled')",[$note,$orderId]); audit('order_note','order',$orderId); redirect(url('/hospitality/order/'.$orderId));
    }
    public function cancel(): void
    {
        $this->requireRole('admin','manager'); $this->csrf(); $orderId=(int)($_POST['order_id'] ?? 0); $this->db->query("UPDATE orders SET status='cancelled' WHERE id=? AND status!='paid'",[$orderId]); $this->db->query("UPDATE order_items SET status='cancelled' WHERE order_id=? AND status!='served'",[$orderId]);
        $this->db->query("UPDATE website_orders SET status='cancelled',cancelled_by=?,cancelled_at=NOW(),cancellation_reason=COALESCE(cancellation_reason,'Cancelled by manager from table order') WHERE channel='hospitality' AND hospitality_order_id=? AND status!='completed'",[Auth::id(),$orderId]);
        $this->db->query("UPDATE website_order_items woi JOIN website_orders wo ON wo.id=woi.website_order_id SET woi.reservation_active=0 WHERE wo.channel='hospitality' AND wo.hospitality_order_id=?",[$orderId]);
        audit('cancel_order','order',$orderId); redirect(url('/tables'));
    }
}
