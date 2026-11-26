<?php
namespace SmartPOS\Controllers;

use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;
use SmartPOS\Services\AccountService;
use SmartPOS\Services\InventoryService;
use SmartPOS\Services\PaymentService;

final class RefundController extends Controller
{
    private function guard(): void { $this->requireRole('admin','manager','accountant','cashier'); }
    private function management(): void { $this->requireRole('admin','manager','accountant'); }

    public function index(): void
    {
        $this->guard();
        $code=trim((string)($_GET['code']??'')); $order=null; $items=[];
        if($code!==''){
            $order=$this->db->row("SELECT o.*,t.name table_name,c.name customer_name FROM orders o LEFT JOIN pos_tables t ON t.id=o.table_id LEFT JOIN customers c ON c.id=o.customer_id WHERE o.order_code=? AND o.status='paid'",[$code]);
            if($order){
                $items=$this->db->rows("SELECT oi.*,COALESCE((SELECT SUM(ri.qty) FROM order_refund_items ri WHERE ri.order_item_id=oi.id),0) refunded_qty,COALESCE((SELECT SUM(rqi.qty) FROM refund_request_items rqi JOIN refund_requests rq ON rq.id=rqi.request_id WHERE rqi.order_item_id=oi.id AND rq.status IN ('pending','approved')),0) requested_qty FROM order_items oi WHERE oi.order_id=? AND oi.status!='cancelled' ORDER BY oi.id",[$order['id']]);
            }
        }
        $where=Auth::hasRole('cashier')?'WHERE rq.requested_by=?':''; $params=Auth::hasRole('cashier')?[Auth::id()]:[];
        $requests=$this->db->rows("SELECT rq.*,COALESCE(o.order_code,s.sale_code) source_code,t.name table_name,ru.name requested_name,au.name approved_name,COALESCE(o.customer_id,s.customer_id) customer_id,(SELECT COUNT(*) FROM refund_request_items rqi WHERE rqi.request_id=rq.id) item_count FROM refund_requests rq LEFT JOIN orders o ON o.id=rq.order_id LEFT JOIN sales s ON s.id=rq.sale_id LEFT JOIN pos_tables t ON t.id=o.table_id JOIN users ru ON ru.id=rq.requested_by LEFT JOIN users au ON au.id=rq.approved_by {$where} ORDER BY FIELD(rq.status,'pending','approved','processed','rejected'),rq.id DESC LIMIT 150",$params);
        foreach($requests as &$rq){
            $rq['payments']=$this->db->rows('SELECT * FROM refund_request_payments WHERE request_id=? ORDER BY id',[$rq['id']]);
            $rq['request_items']=$this->db->rows("SELECT rqi.*,COALESCE(oi.product_name,si.product_name) product_name FROM refund_request_items rqi LEFT JOIN order_items oi ON oi.id=rqi.order_item_id LEFT JOIN sale_items si ON si.id=rqi.sale_item_id WHERE rqi.request_id=? ORDER BY rqi.id",[$rq['id']]);
        } unset($rq);
        $recent=$this->db->rows("SELECT * FROM (SELECT r.id,r.refund_code code,'BAR / RESTAURANT' source_type,o.order_code source_code,t.name extra,r.total,u.name user_name,r.created_at,(SELECT GROUP_CONCAT(CONCAT(rp.method,':',FORMAT(rp.amount,2)) SEPARATOR ' | ') FROM order_refund_payments rp WHERE rp.refund_id=r.id) payment_breakdown,r.method FROM order_refunds r JOIN orders o ON o.id=r.order_id LEFT JOIN pos_tables t ON t.id=o.table_id JOIN users u ON u.id=r.user_id UNION ALL SELECT r.id,r.return_code code,'SHOP / SUPERMARKET' source_type,s.sale_code source_code,NULL extra,r.total,u.name user_name,r.created_at,(SELECT GROUP_CONCAT(CONCAT(rp.method,':',FORMAT(rp.amount,2)) SEPARATOR ' | ') FROM sale_return_payments rp WHERE rp.return_id=r.id) payment_breakdown,r.method FROM sale_returns r JOIN sales s ON s.id=r.sale_id JOIN users u ON u.id=r.user_id) x ORDER BY created_at DESC LIMIT 80");
        render('refunds/index',['title'=>'Returns & Refunds','order'=>$order,'items'=>$items,'code'=>$code,'recent'=>$recent,'requests'=>$requests]);
    }

    /** Hospitality refund request. Retail returns use RetailController and arrive in the same approval queue. */
    public function request(): void
    {
        $this->guard(); $this->csrf();
        $orderId=(int)($_POST['order_id']??0); $order=$this->db->row("SELECT * FROM orders WHERE id=? AND status='paid'",[$orderId]);
        if(!$order) throw new \RuntimeException('Paid order not found.');
        $qtys=$_POST['qty']??[]; $rows=[]; $total=0; $restock=isset($_POST['restock']);
        foreach($qtys as $itemId=>$q){
            $q=(float)$q; if($q<=0)continue;
            $item=$this->db->row("SELECT * FROM order_items WHERE id=? AND order_id=? AND status!='cancelled'",[(int)$itemId,$orderId]); if(!$item)continue;
            $already=(float)($this->db->value('SELECT COALESCE(SUM(qty),0) FROM order_refund_items WHERE order_item_id=?',[(int)$itemId])??0);
            $reserved=(float)($this->db->value("SELECT COALESCE(SUM(rqi.qty),0) FROM refund_request_items rqi JOIN refund_requests rq ON rq.id=rqi.request_id WHERE rqi.order_item_id=? AND rq.status IN ('pending','approved')",[(int)$itemId])??0);
            $max=max(0,(float)$item['qty']-$already-$reserved); $q=min($q,$max); if($q<=0)continue;
            $amount=round($q*(float)$item['unit_price'],2); $rows[]=[$item,$q,$amount]; $total+=$amount;
        }
        if(!$rows){flash('error','Choose at least one refundable item.');redirect(url('/refunds?code='.rawurlencode((string)$order['order_code'])));}
        $this->db->begin(); try{
            $requestId=$this->db->insert('refund_requests',['request_code'=>code('RR'),'source_type'=>'order','sale_id'=>null,'order_id'=>$orderId,'requested_by'=>Auth::id(),'status'=>'pending','total_amount'=>round($total,2),'reason'=>trim((string)($_POST['reason']??''))?:null]);
            foreach($rows as [$item,$q,$amount])$this->db->insert('refund_request_items',['request_id'=>$requestId,'sale_item_id'=>null,'order_item_id'=>$item['id'],'product_id'=>$item['product_id'],'qty'=>$q,'amount'=>$amount,'restock'=>$restock?1:0]);
            $this->db->commit(); audit('refund_requested','refund_request',$requestId,['source_type'=>'order','order_id'=>$orderId,'total'=>$total]);
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
        flash('success','Refund request sent for approval. No money has been returned yet.'); redirect(url('/refunds'));
    }

    public function review(string $id): void
    {
        $this->management(); $this->csrf(); $requestId=(int)$id; $status=(string)($_POST['status']??'');
        if(!in_array($status,['approved','rejected'],true)) throw new \RuntimeException('Choose approve or reject.');
        $request=$this->db->row("SELECT * FROM refund_requests WHERE id=? AND status='pending'",[$requestId]); if(!$request) throw new \RuntimeException('Pending refund request not found.');
        $this->db->update('refund_requests',['status'=>$status,'approved_by'=>Auth::id(),'reviewed_at'=>date('Y-m-d H:i:s')],'id=:id',['id'=>$requestId]);
        audit('refund_'.$status,'refund_request',$requestId,['source_type'=>$request['source_type'],'total'=>$request['total_amount']]); flash('success','Refund request '.($status==='approved'?'approved. The cashier may now return the money.':'rejected. No money was returned.')); redirect(url('/refunds'));
    }

    /** Execute an approved request. Exact refund methods feed shift reconciliation. */
    public function execute(string $id): void
    {
        $this->guard(); $this->csrf(); $requestId=(int)$id;
        $request=$this->db->row("SELECT rq.*,COALESCE(o.customer_id,s.customer_id) customer_id,COALESCE(o.order_code,s.sale_code) source_code FROM refund_requests rq LEFT JOIN orders o ON o.id=rq.order_id LEFT JOIN sales s ON s.id=rq.sale_id WHERE rq.id=? AND rq.status='approved'",[$requestId]);
        if(!$request) throw new \RuntimeException('Approved refund request not found.');
        $rows=[]; $sum=0;
        foreach(['cash','momo','orange','card','bank'] as $m){$amount=round(max(0,(float)($_POST['amount_'.$m]??0)),2);if($amount<=0)continue;if(setting('payment_'.$m,$m==='cash'?'1':'0')!=='1')throw new \RuntimeException(payment_label($m).' is disabled.');$rows[]=['method'=>$m,'amount'=>$amount,'reference'=>trim((string)($_POST['reference_'.$m]??''))?:null];$sum+=$amount;}
        $total=round((float)$request['total_amount'],2); $sum=round($sum,2);
        if(!$rows) throw new \RuntimeException('Enter at least one refund payment method.');
        if(abs($sum-$total)>0.009) throw new \RuntimeException('Refund methods must add up exactly to '.money($total).'. Current total: '.money($sum).'.');
        $shift=setting('require_shift','1')==='1'?(new PaymentService($this->db))->ensureShift():null;
        $items=$this->db->rows("SELECT rqi.*,oi.destination,COALESCE(oi.product_name,si.product_name) product_name FROM refund_request_items rqi LEFT JOIN order_items oi ON oi.id=rqi.order_item_id LEFT JOIN sale_items si ON si.id=rqi.sale_item_id WHERE rqi.request_id=?",[$requestId]);
        $method=count($rows)===1?$rows[0]['method']:'other'; $inv=new InventoryService($this->db);
        $this->db->begin(); try{
            if($request['source_type']==='sale'){
                $rid=$this->db->insert('sale_returns',['return_code'=>code('RET'),'sale_id'=>$request['sale_id'],'user_id'=>Auth::id(),'shift_id'=>$shift['id']??null,'total'=>$total,'method'=>$method,'reason'=>$request['reason']]);
                foreach($items as $item){
                    if(!$item['sale_item_id']) continue;
                    $this->db->insert('sale_return_items',['return_id'=>$rid,'sale_item_id'=>$item['sale_item_id'],'product_id'=>$item['product_id'],'qty'=>$item['qty'],'amount'=>$item['amount']]);
                    if((int)$item['restock']===1) $inv->restoreProduct((int)$item['product_id'],(float)$item['qty'],default_stock_location(),'sale_return',$rid);
                }
                foreach($rows as $row){$this->db->insert('sale_return_payments',['return_id'=>$rid,'method'=>$row['method'],'amount'=>$row['amount'],'reference'=>$row['reference']]);$this->db->insert('refund_request_payments',['request_id'=>$requestId,'method'=>$row['method'],'amount'=>$row['amount'],'reference'=>$row['reference']]);(new AccountService($this->db))->recordForMethod($row['method'],'out',$row['amount'],'sale_return',$rid,'Approved retail refund');}
                $sold=(float)($this->db->value('SELECT total FROM sales WHERE id=?',[$request['sale_id']])??0); $returned=(float)($this->db->value('SELECT COALESCE(SUM(total),0) FROM sale_returns WHERE sale_id=?',[$request['sale_id']])??0); $this->db->query("UPDATE sales SET status=? WHERE id=?",[$returned+0.01>=$sold?'refunded':'partially_refunded',$request['sale_id']]);
                $entity='sale_return';
            } else {
                $rid=$this->db->insert('order_refunds',['refund_code'=>code('REF'),'order_id'=>$request['order_id'],'user_id'=>Auth::id(),'shift_id'=>$shift['id']??null,'total'=>$total,'method'=>$method,'reason'=>$request['reason']]);
                foreach($items as $item){
                    if(!$item['order_item_id']) continue; $didRestock=0;
                    if((int)$item['restock']===1){$hasRecipe=(int)($this->db->value('SELECT COUNT(*) FROM recipe_items WHERE menu_product_id=?',[(int)$item['product_id']])??0)>0;$track=(int)($this->db->value('SELECT track_stock FROM products WHERE id=?',[(int)$item['product_id']])??0)===1;if($track&&!$hasRecipe){$type=$item['destination']==='bar'?'bar':($item['destination']==='kitchen'?'kitchen':'store');$loc=location_by_type($type,default_stock_location());$inv->change((int)$item['product_id'],$loc,(float)$item['qty'],'return','order_refund',$rid,'Approved hospitality refund restock');$didRestock=1;}}
                    $this->db->insert('order_refund_items',['refund_id'=>$rid,'order_item_id'=>$item['order_item_id'],'product_id'=>$item['product_id'],'qty'=>$item['qty'],'amount'=>$item['amount'],'restocked'=>$didRestock]);
                }
                foreach($rows as $row){$this->db->insert('order_refund_payments',['refund_id'=>$rid,'method'=>$row['method'],'amount'=>$row['amount'],'reference'=>$row['reference']]);$this->db->insert('refund_request_payments',['request_id'=>$requestId,'method'=>$row['method'],'amount'=>$row['amount'],'reference'=>$row['reference']]);(new AccountService($this->db))->recordForMethod($row['method'],'out',$row['amount'],'order_refund',$rid,'Approved hospitality refund');}
                $entity='order_refund';
            }
            if(!empty($request['customer_id']))$this->db->query('UPDATE customers SET total_spent=GREATEST(0,total_spent-?) WHERE id=?',[$total,$request['customer_id']]);
            $this->db->update('refund_requests',['status'=>'processed','processed_at'=>date('Y-m-d H:i:s')],'id=:id',['id'=>$requestId]);
            $this->db->commit(); audit('refund_executed',$entity,$rid,['request_id'=>$requestId,'source_type'=>$request['source_type'],'shift_id'=>$shift['id']??null,'total'=>$total,'methods'=>$rows]);
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
        flash('success','Approved refund completed: '.money($total).'. It will be deducted from the selected payment method(s) during shift reconciliation.'); redirect(url('/refunds'));
    }

    public function process(): void { $this->management(); throw new \RuntimeException('Direct refunds are disabled. Create a refund request, approve it, then process the approved refund.'); }
}
