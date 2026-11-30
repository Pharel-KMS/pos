<?php
namespace SmartPOS\Controllers;

use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;
use SmartPOS\Services\PaymentService;

final class CashierController extends Controller
{
    private function guard(): void { $this->requireRole('admin','manager','cashier'); }

    private function cashierNeedsShift(): bool
    {
        if (!Auth::hasRole('cashier') || setting('require_shift','1')!=='1') return false;
        $shift=(new PaymentService($this->db))->openShiftFor((int)Auth::id());
        if ($shift) return false;
        flash('warning','Start your shift before beginning cashier work.');
        redirect(url('/cashier/shift'));
        return true;
    }

    public function index(): void
    {
        $this->guard(); $this->cashierNeedsShift();
        $orders=$this->db->rows("SELECT o.*,t.name table_name,u.name waiter_name,c.name customer_name,COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.source_type='order' AND p.source_id=o.id),0) paid_amount FROM orders o LEFT JOIN pos_tables t ON t.id=o.table_id LEFT JOIN users u ON u.id=o.waiter_id LEFT JOIN customers c ON c.id=o.customer_id WHERE o.status IN ('wants_bill','waiting_payment') ORDER BY o.updated_at");
        $onlineOrders=$this->db->rows("SELECT wo.id website_order_id,wo.order_code website_order_code,wo.status website_status,wo.updated_at website_updated,o.*,t.name table_name,u.name waiter_name,c.name customer_name,COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.source_type='order' AND p.source_id=o.id),0) paid_amount FROM website_orders wo JOIN orders o ON o.id=wo.hospitality_order_id LEFT JOIN pos_tables t ON t.id=o.table_id LEFT JOIN users u ON u.id=o.waiter_id LEFT JOIN customers c ON c.id=o.customer_id WHERE wo.channel='hospitality' AND wo.status IN ('assigned','awaiting_payment') AND o.status NOT IN ('paid','cancelled') ORDER BY wo.updated_at DESC");
        $shift=(new PaymentService($this->db))->openShiftFor((int)Auth::id());
        render('cashier/index',['title'=>'Payments','orders'=>$orders,'onlineOrders'=>$onlineOrders,'shift'=>$shift]);
    }

    public function payment(string $id): void
    {
        $this->guard(); $this->cashierNeedsShift();
        $order=$this->db->row("SELECT o.*,t.name table_name,c.name customer_name,c.phone customer_phone FROM orders o LEFT JOIN pos_tables t ON t.id=o.table_id LEFT JOIN customers c ON c.id=o.customer_id WHERE o.id=?",[(int)$id]);
        if(!$order) throw new \RuntimeException('Bill not found.');
        if($order['status']==='paid'){ redirect(url('/receipt/order/'.$id)); }
        $online=$this->db->row("SELECT id,status,order_code FROM website_orders WHERE channel='hospitality' AND hospitality_order_id=? AND status NOT IN ('completed','cancelled') ORDER BY id DESC LIMIT 1",[(int)$id]);
        if($online && $online['status']==='assigned'){
            flash('warning','The client may still add items. Wait until the waiter requests payment before taking payment.');
            redirect(url('/cashier'));
        }
        $payments=$this->db->rows("SELECT p.*,u.name received_by_name FROM payments p JOIN users u ON u.id=p.received_by WHERE p.source_type='order' AND p.source_id=? ORDER BY p.id",[(int)$id]);
        $batches=$this->db->rows("SELECT * FROM payment_batches WHERE source_type='order' AND source_id=? ORDER BY id",[(int)$id]);
        $paid=array_sum(array_map(fn($p)=>(float)$p['amount'],$payments));
        $remaining=max(0,(float)$order['total']-$paid);
        $customers=$this->db->rows('SELECT id,name,phone FROM customers WHERE is_active=1 ORDER BY name');
        render('cashier/payment',['title'=>'Take Payment','order'=>$order,'payments'=>$payments,'batches'=>$batches,'paid'=>$paid,'remaining'=>$remaining,'methods'=>enabled_tender_methods(),'customers'=>$customers]);
    }

    public function pay(): void
    {
        $this->guard(); $this->csrf();
        $orderId=(int)($_POST['order_id'] ?? 0);
        $order=$this->db->row("SELECT * FROM orders WHERE id=? AND status NOT IN ('paid','cancelled')",[$orderId]);
        if(!$order) throw new \RuntimeException('Bill is already closed or unavailable.');
        $online=$this->db->row("SELECT id,status FROM website_orders WHERE channel='hospitality' AND hospitality_order_id=? AND status NOT IN ('completed','cancelled') ORDER BY id DESC LIMIT 1",[$orderId]);
        if($online && $online['status']==='assigned') throw new \RuntimeException('The client may still add items. Wait until the waiter requests payment before taking payment.');
        $paid=(float)($this->db->value("SELECT COALESCE(SUM(amount),0) FROM payments WHERE source_type='order' AND source_id=?",[$orderId]) ?? 0);
        $remaining=max(0,(float)$order['total']-$paid);
        if($remaining<=0.001){ $this->finish($orderId,null); redirect(url('/receipt/order/'.$orderId)); }

        $svc=new PaymentService($this->db); $shift=null;
        if(setting('require_shift','1')==='1') $shift=$svc->ensureShift();
        $paymentMode=(string)($_POST['payment_mode'] ?? 'single');
        $customerId=(int)($_POST['customer_id'] ?? $order['customer_id'] ?? 0) ?: null;
        $dueDate=($_POST['due_date'] ?? '') ?: null;
        $result=null; $methodLabel='';

        $this->db->begin();
        try {
            if($paymentMode==='split'){
                $rows=[];
                foreach(['cash','momo','orange','card','bank'] as $m){
                    $amt=max(0,(float)($_POST['split_amount'][$m]??0));
                    if($amt>0) $rows[]=['method'=>$m,'amount'=>$amt,'reference'=>$_POST['split_reference'][$m]??null];
                }
                $shortfall=(string)($_POST['shortfall_action'] ?? 'complete');
                if(!in_array($shortfall,['complete','partial','debt'],true)) $shortfall='complete';
                $result=$svc->processBatch('order',$orderId,$remaining,$rows,$shift['id']??null,$customerId,$shortfall,$dueDate,$_POST['change_method']??null);
                $methodLabel='Split payment';
            } else {
                $method=(string)($_POST['method'] ?? 'cash');
                if($method==='voucher'){
                    $code=trim((string)($_POST['voucher_code'] ?? ''));
                    $voucher=$this->db->row("SELECT * FROM vouchers WHERE voucher_code=? AND status IN ('active','partial') AND (expiry_date IS NULL OR expiry_date>=CURDATE())",[$code]);
                    if(!$voucher) throw new \RuntimeException('Voucher is not valid.');
                    $amount=min($remaining,max(0,(float)($_POST['amount']??$remaining)),(float)$voucher['remaining_value']);
                    if($amount<=0) throw new \RuntimeException('Voucher has no balance.');
                    $svc->addPayment('order',$orderId,$amount,'voucher',$shift['id']??null,$code);
                    $left=(float)$voucher['remaining_value']-$amount;
                    $this->db->query('UPDATE vouchers SET remaining_value=?,status=? WHERE id=?',[$left,$left<=.001?'redeemed':'partial',$voucher['id']]);
                    $result=['applied_total'=>$amount,'tendered_total'=>$amount,'change'=>0,'shortfall'=>max(0,$remaining-$amount),'debt_id'=>null];
                    $methodLabel='Voucher';
                } elseif($method==='credit') {
                    if(!debt_allowed()) throw new \RuntimeException('Pay Later / debt is disabled by the administrator.');
                    if(!$customerId) throw new \RuntimeException('Choose a customer for Pay Later.');
                    $debtId=$this->db->insert('debts',['debt_code'=>code('DEBT'),'customer_id'=>$customerId,'source_type'=>'order','source_id'=>$orderId,'original_amount'=>$remaining,'remaining_amount'=>$remaining,'due_date'=>$dueDate,'status'=>'unpaid','created_by'=>Auth::id()]);
                    $batchId=$this->db->insert('payment_batches',['batch_code'=>code('PAY'),'source_type'=>'order','source_id'=>$orderId,'shift_id'=>$shift['id']??null,'total_due'=>$remaining,'tendered_total'=>0,'applied_total'=>$remaining,'change_amount'=>0,'change_method'=>null,'shortfall_amount'=>$remaining,'debt_id'=>$debtId,'received_by'=>Auth::id()]);
                    $svc->addPayment('order',$orderId,$remaining,'credit',$shift['id']??null,'Debt '.$debtId,$batchId,$remaining,0);
                    $result=['applied_total'=>$remaining,'tendered_total'=>0,'change'=>0,'shortfall'=>$remaining,'debt_id'=>$debtId];
                    $methodLabel='Pay Later';
                } else {
                    if(!array_key_exists($method,enabled_tender_methods())) $method='cash';
                    $amount=max(0,(float)($_POST['amount'] ?? $remaining));
                    if($amount<=0) throw new \RuntimeException('Enter the amount received.');
                    $shortfall=(string)($_POST['single_shortfall_action'] ?? 'partial');
                    if($amount+0.009 >= $remaining) $shortfall='complete';
                    if(!in_array($shortfall,['partial','debt','complete'],true)) $shortfall='partial';
                    $rows=[['method'=>$method,'amount'=>$amount,'reference'=>$_POST['reference']??null]];
                    $result=$svc->processBatch('order',$orderId,$remaining,$rows,$shift['id']??null,$customerId,$shortfall,$dueDate,$_POST['change_method']??null);
                    $methodLabel=payment_label($method);
                }
            }

            $nowPaid=(float)($this->db->value("SELECT COALESCE(SUM(amount),0) FROM payments WHERE source_type='order' AND source_id=?",[$orderId]) ?? 0);
            if($nowPaid+0.001 >= (float)$order['total']) $this->finish($orderId,$shift['id']??null);
            else $this->db->query("UPDATE orders SET status='waiting_payment',cashier_id=?,shift_id=COALESCE(shift_id,?) WHERE id=?",[Auth::id(),$shift['id']??null,$orderId]);
            $this->db->commit();
            audit('order_payment','order',$orderId,['mode'=>$paymentMode,'method'=>$methodLabel,'applied'=>$result['applied_total']??0,'change'=>$result['change']??0,'debt_id'=>$result['debt_id']??null]);
            if($nowPaid+0.001 >= (float)$order['total']) redirect(url('/receipt/order/'.$orderId));
            flash('success',money($result['applied_total']??0).' received. '.money(max(0,(float)$order['total']-$nowPaid)).' remains.');
            redirect(url('/cashier/payment/'.$orderId));
        } catch(\Throwable $e){ $this->db->rollback(); flash('error',$e->getMessage()); redirect(url('/cashier/payment/'.$orderId)); }
    }

    private function finish(int $orderId, ?int $shiftId): void
    {
        $order=$this->db->row('SELECT customer_id,total,status FROM orders WHERE id=?',[$orderId]);
        if(!$order || $order['status']==='paid') return;
        $this->db->query("UPDATE orders SET status='paid',cashier_id=?,shift_id=COALESCE(shift_id,?),paid_at=NOW() WHERE id=?",[Auth::id(),$shiftId,$orderId]);
        if(!empty($order['customer_id'])) $this->db->query('UPDATE customers SET total_spent=total_spent+?,last_visit_at=NOW(),loyalty_points=loyalty_points+? WHERE id=?',[(float)$order['total'],(int)floor((float)$order['total']/1000),$order['customer_id']]);
        $this->db->query("UPDATE website_orders SET status='completed',completed_by=?,completed_at=NOW(),updated_at=NOW() WHERE channel='hospitality' AND hospitality_order_id=? AND status!='cancelled'",[Auth::id(),$orderId]);
        $this->db->query("UPDATE website_order_items woi JOIN website_orders wo ON wo.id=woi.website_order_id SET woi.reservation_active=0 WHERE wo.channel='hospitality' AND wo.hospitality_order_id=?",[$orderId]);
    }

    public function receipt(string $id): void
    {
        $this->guard();
        $order=$this->db->row("SELECT o.*,t.name table_name,c.name customer_name,u.name cashier_name,w.name waiter_name FROM orders o LEFT JOIN pos_tables t ON t.id=o.table_id LEFT JOIN customers c ON c.id=o.customer_id LEFT JOIN users u ON u.id=o.cashier_id LEFT JOIN users w ON w.id=o.waiter_id WHERE o.id=?",[(int)$id]);
        if(!$order) throw new \RuntimeException('Receipt not found.');
        $items=$this->db->rows("SELECT * FROM order_items WHERE order_id=? AND status!='cancelled' ORDER BY id",[(int)$id]);
        $payments=$this->db->rows("SELECT p.*,pb.batch_code,pb.change_method FROM payments p LEFT JOIN payment_batches pb ON pb.id=p.batch_id WHERE p.source_type='order' AND p.source_id=? ORDER BY p.id",[(int)$id]);
        $batches=$this->db->rows("SELECT * FROM payment_batches WHERE source_type='order' AND source_id=? ORDER BY id",[(int)$id]);
        $loyalty=null;
        if(!empty($order['customer_id'])){
            $svc=new \SmartPOS\Services\LoyaltyService($this->db);
            $loyalty=[
                'points_balance'=>(int)$svc->pointsBalance((int)$order['customer_id']),
                'vip_tier'=>(string)$svc->vipTier((int)$order['customer_id']),
                'points_earned'=>(int)floor((float)$order['total']/1000),
            ];
        }
        view('cashier/receipt',['order'=>$order,'items'=>$items,'payments'=>$payments,'batches'=>$batches,'loyalty'=>$loyalty]);
    }

    public function shift(): void
    {
        $this->guard(); $svc=new PaymentService($this->db); $shift=$svc->openShiftFor((int)Auth::id());
        $lastShift=$shift ? null : $this->db->row("SELECT * FROM shifts WHERE user_id=? ORDER BY id DESC LIMIT 1",[(int)Auth::id()]);
        render('cashier/shift',['title'=>'My Shift','shift'=>$shift,'lastShift'=>$lastShift,'methods'=>enabled_tender_methods()]);
    }

    public function startShift(): void
    {
        $this->guard(); $this->csrf(); $svc=new PaymentService($this->db);
        $userId=(int)Auth::id();
        if($userId<=0 || !(int)$this->db->value('SELECT COUNT(*) FROM users WHERE id=? AND is_active=1',[$userId])){
            \SmartPOS\Core\Session::forget('user');
            flash('error','Your sign-in session is no longer valid. Please sign in again.');
            redirect(url('/login'));
        }
        if($svc->openShiftFor($userId)) { flash('error','You already have an open shift.'); redirect(url('/cashier/shift')); }
        $data=['shift_code'=>code('SHIFT'),'user_id'=>$userId,'status'=>'open'];
        foreach(['cash','momo','orange','card','bank'] as $m) $data['opening_'.$m]=max(0,(float)($_POST['opening_'.$m]??0));
        try{
            $id=$this->db->insert('shifts',$data);
        }catch(\PDOException $e){
            if(($e->errorInfo[0]??'')==='23000') throw new \RuntimeException('Your user account could not be linked to this shift. Please sign out, sign in again, and retry.');
            throw $e;
        }
        $this->db->query('INSERT IGNORE INTO shift_stock_openings(shift_id,product_id,location_id,opening_qty) SELECT ?,product_id,location_id,qty FROM product_stock',[$id]); audit('start_shift','shift',$id,$data); flash('success','Shift opened. You can now begin cashier work.');
        $mode=business_mode(); redirect(url($mode==='retail'?'/sell':'/cashier'));
    }

    public function closeShift(): void
    {
        $this->guard(); $this->csrf(); $svc=new PaymentService($this->db); $shift=$svc->openShiftFor((int)Auth::id()); if(!$shift) throw new \RuntimeException('No shift is open.');
        $data=['note'=>trim((string)($_POST['note'] ?? '')) ?: null,'status'=>'closed','closed_at'=>date('Y-m-d H:i:s')];
        foreach(['cash','momo','orange','card','bank'] as $m) $data['counted_'.$m]=max(0,(float)($_POST['counted_'.$m]??0));
        // Intentionally do not calculate or expose system expected values to the cashier.
        $this->db->update('shifts',$data,'id=:id',['id'=>(int)$shift['id']]);
        audit('close_shift','shift',(int)$shift['id'],['cashier_counts'=>array_intersect_key($data,array_flip(['counted_cash','counted_momo','counted_orange','counted_card','counted_bank']))]);
        flash('success','Shift closed. Your counts were submitted for manager/accountant reconciliation.'); redirect(url('/cashier/shift'));
    }
}
