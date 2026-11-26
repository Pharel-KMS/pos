<?php
namespace SmartPOS\Controllers;

use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;
use SmartPOS\Services\SuggestionService;
use SmartPOS\Services\PaymentService;
use SmartPOS\Services\StockShiftService;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $this->requireLogin();
        $user=Auth::user(); $role=$user['role']; $mode=business_mode();
        if ($role==='bartender') { redirect(url('/station/bar')); }
        if ($role==='chef') { redirect(url('/station/kitchen')); }
        if ($role==='hookah') { redirect(url('/station/hookah')); }
        if ($role==='storekeeper') {
            if (setting('require_stock_shift','1')==='1' && !(new StockShiftService($this->db))->openForUser((int)Auth::id())) {
                flash('warning','Welcome. Open your stock shift to begin store work.');
                redirect(url('/storekeeper/shift'));
            }
            redirect(url('/storekeeper'));
        }
        if ($role==='customer_care') { redirect(url('/customer-care')); }
        if ($role==='waiter') { redirect(url('/tables')); }
        if ($role==='accountant') { redirect(url('/reports/accounting')); }
        if ($role==='cashier') {
            if (setting('require_shift','1')==='1' && !(new PaymentService($this->db))->openShiftFor((int)Auth::id())) {
                flash('warning','Welcome. Open your shift to begin cashier work.');
                redirect(url('/cashier/shift'));
            }
            if ($mode==='retail') redirect(url('/sell'));
            redirect(url('/cashier'));
        }

        [$from,$to]=today_range();
        $sales=(float)($this->db->value("SELECT COALESCE(SUM(total),0) FROM sales WHERE status IN ('paid','partially_refunded','refunded') AND paid_at BETWEEN ? AND ?",[$from,$to]) ?? 0);
        $orderSales=(float)($this->db->value("SELECT COALESCE(SUM(total),0) FROM orders WHERE status='paid' AND paid_at BETWEEN ? AND ?",[$from,$to]) ?? 0);
        $saleRefunds=(float)($this->db->value('SELECT COALESCE(SUM(total),0) FROM sale_returns WHERE created_at BETWEEN ? AND ?',[$from,$to])??0);
        $orderRefunds=(float)($this->db->value('SELECT COALESCE(SUM(total),0) FROM order_refunds WHERE created_at BETWEEN ? AND ?',[$from,$to])??0);
        $transactions=(int)($this->db->value("SELECT COUNT(*) FROM sales WHERE status IN ('paid','partially_refunded','refunded') AND paid_at BETWEEN ? AND ?",[$from,$to]) ?? 0);
        $orders=(int)($this->db->value("SELECT COUNT(*) FROM orders WHERE status='paid' AND paid_at BETWEEN ? AND ?",[$from,$to]) ?? 0);
        $retailProfit=(float)($this->db->value("SELECT COALESCE(SUM((si.unit_price-si.cost_price)*si.qty),0) FROM sale_items si JOIN sales s ON s.id=si.sale_id WHERE s.status IN ('paid','partially_refunded','refunded') AND s.paid_at BETWEEN ? AND ?",[$from,$to]) ?? 0);
        $barProfit=(float)($this->db->value("SELECT COALESCE(SUM((oi.unit_price-oi.cost_price)*oi.qty),0) FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status='paid' AND o.paid_at BETWEEN ? AND ? AND oi.status!='cancelled'",[$from,$to]) ?? 0);
        $returnedMargin=(float)($this->db->value("SELECT COALESCE(SUM((si.unit_price-si.cost_price)*ri.qty),0) FROM sale_return_items ri JOIN sale_items si ON si.id=ri.sale_item_id JOIN sale_returns r ON r.id=ri.return_id WHERE r.created_at BETWEEN ? AND ?",[$from,$to])??0)
            +(float)($this->db->value("SELECT COALESCE(SUM((oi.unit_price-oi.cost_price)*ri.qty),0) FROM order_refund_items ri JOIN order_items oi ON oi.id=ri.order_item_id JOIN order_refunds r ON r.id=ri.refund_id WHERE r.created_at BETWEEN ? AND ?",[$from,$to])??0);
        $expenses=(float)($this->db->value('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date=CURDATE()')??0);
        $loss=(float)($this->db->value("SELECT COALESCE(SUM(w.qty*p.cost_price),0) FROM wastage w JOIN products p ON p.id=w.product_id WHERE w.created_at BETWEEN ? AND ?",[$from,$to])??0);
        $suggestions=(new SuggestionService($this->db))->forDashboard($mode);
        if(in_array($role,['admin','manager'],true)){
            $channel=$mode==='hospitality'?'hospitality':'retail';
            $webNew=(int)($this->db->value("SELECT COUNT(*) FROM website_orders WHERE channel=? AND status='pending'",[$channel])??0);
            if($webNew>0){
                $isMenu=$channel==='hospitality';
                array_unshift($suggestions,[
                    'tone'=>'blue',
                    'title'=>$webNew.($isMenu?' new online menu order':' new website order').($webNew===1?'':'s'),
                    'text'=>$isMenu?'A waiter needs to review the order and allocate it to a table.':'Website orders are reserving live Smart POS stock and need review.',
                    'url'=>url('/website-orders?status=pending'.($isMenu?'&channel=hospitality':'')),
                    'action'=>'Open'
                ]);
            }
        }
        $birthdayReminders=upcoming_customer_birthdays();
        if($birthdayReminders){
            $todayCount=count(array_filter($birthdayReminders,fn($b)=>(int)$b['days_until']===0));
            $count=count($birthdayReminders);
            $title=$todayCount>0?($todayCount.' customer birthday'.($todayCount===1?' is':'s are').' today'):($count.' customer birthday'.($count===1?' is':'s are').' coming up');
            $first=$birthdayReminders[0];
            $text=$todayCount>0?'Open Customer Care to contact or reward them.':($first['name'].' · '.$first['reminder_label']);
            array_unshift($suggestions,['tone'=>$todayCount>0?'orange':'blue','title'=>$title,'text'=>$text,'url'=>url('/customer-care'),'action'=>'View']);
        }
        $stats=['sales'=>$sales+$orderSales-$saleRefunds-$orderRefunds,'transactions'=>$transactions+$orders,'profit'=>$retailProfit+$barProfit-$returnedMargin-$expenses-$loss];
        if (in_array($mode,['hospitality','hybrid'],true)) {
            $stats['occupied']=(int)($this->db->value("SELECT COUNT(DISTINCT table_id) FROM orders WHERE table_id IS NOT NULL AND status NOT IN ('paid','cancelled')") ?? 0);
            $stats['free']=max(0,(int)($this->db->value("SELECT COUNT(*) FROM pos_tables WHERE is_active=1") ?? 0)-$stats['occupied']);
            $stats['open_bills']=(float)($this->db->value("SELECT COALESCE(SUM(total),0) FROM orders WHERE status NOT IN ('paid','cancelled')") ?? 0);
            $stats['waiting']=(int)($this->db->value("SELECT COUNT(*) FROM order_items WHERE status IN ('pending','preparing')") ?? 0);
        }
        render('dashboard/index',['title'=>'Home','stats'=>$stats,'suggestions'=>$suggestions,'mode'=>$mode]);
    }
}
