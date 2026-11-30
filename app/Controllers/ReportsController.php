<?php
namespace SmartPOS\Controllers;

use SmartPOS\Core\Controller;
use SmartPOS\Services\ReportExportService;

final class ReportsController extends Controller
{
    private function guard(): void { $this->requireRole('admin','manager','accountant'); }
    private function stockGuard(): void { $this->requireRole('admin','manager','accountant','storekeeper'); }
    private function range(): array
    {
        $start=(string)($_GET['start']??date('Y-m-01')); $end=(string)($_GET['end']??date('Y-m-d'));
        if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$start))$start=date('Y-m-01'); if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$end))$end=date('Y-m-d');
        if($start>$end)[$start,$end]=[$end,$start]; return [$start,$end,$start.' 00:00:00',$end.' 23:59:59'];
    }
    public function index(): void { $this->guard(); render('reports/index',['title'=>'Reports','mode'=>business_mode()]); }

    public function daily(): void
    {
        $this->guard(); $date=($_GET['date'] ?? '') ?: date('Y-m-d'); $from=$date.' 00:00:00'; $to=$date.' 23:59:59';
        $retail=(float)($this->db->value("SELECT COALESCE(SUM(total),0) FROM sales WHERE status IN ('paid','partially_refunded','refunded') AND paid_at BETWEEN ? AND ?",[$from,$to])??0);
        $bar=(float)($this->db->value("SELECT COALESCE(SUM(total),0) FROM orders WHERE status='paid' AND paid_at BETWEEN ? AND ?",[$from,$to])??0);
        $retailRefund=(float)($this->db->value('SELECT COALESCE(SUM(total),0) FROM sale_returns WHERE created_at BETWEEN ? AND ?',[$from,$to])??0); $barRefund=(float)($this->db->value('SELECT COALESCE(SUM(total),0) FROM order_refunds WHERE created_at BETWEEN ? AND ?',[$from,$to])??0); $expense=(float)($this->db->value('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date=?',[$date])??0);
        $retailProfit=(float)($this->db->value("SELECT COALESCE(SUM((si.unit_price-si.cost_price)*si.qty),0) FROM sale_items si JOIN sales s ON s.id=si.sale_id WHERE s.status IN ('paid','partially_refunded','refunded') AND s.paid_at BETWEEN ? AND ?",[$from,$to])??0); $barProfit=(float)($this->db->value("SELECT COALESCE(SUM((oi.unit_price-oi.cost_price)*oi.qty),0) FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status='paid' AND o.paid_at BETWEEN ? AND ? AND oi.status!='cancelled'",[$from,$to])??0);
        $refundedMargin=(float)($this->db->value("SELECT COALESCE(SUM((oi.unit_price-oi.cost_price)*ri.qty),0) FROM order_refund_items ri JOIN order_items oi ON oi.id=ri.order_item_id JOIN order_refunds r ON r.id=ri.refund_id WHERE r.created_at BETWEEN ? AND ?",[$from,$to])??0); $retailRefundMargin=(float)($this->db->value("SELECT COALESCE(SUM((si.unit_price-si.cost_price)*ri.qty),0) FROM sale_return_items ri JOIN sale_items si ON si.id=ri.sale_item_id JOIN sale_returns r ON r.id=ri.return_id WHERE r.created_at BETWEEN ? AND ?",[$from,$to])??0);
        $methods=$this->db->rows('SELECT method,SUM(amount) total FROM payments WHERE created_at BETWEEN ? AND ? GROUP BY method ORDER BY total DESC',[$from,$to]);
        render('reports/daily',['title'=>'How Did We Do?','date'=>$date,'sales'=>$retail+$bar-$retailRefund-$barRefund,'gross_profit'=>$retailProfit+$barProfit-$refundedMargin-$retailRefundMargin,'expenses'=>$expense,'estimated_profit'=>$retailProfit+$barProfit-$refundedMargin-$retailRefundMargin-$expense,'methods'=>$methods,'refunds'=>$retailRefund+$barRefund]);
    }

    public function accounting(): void
    {
        $this->guard(); [$start,$end,$from,$to]=$this->range(); $data=$this->accountingData($from,$to);
        render('reports/accounting',['title'=>'Accounting Reports','start'=>$start,'end'=>$end]+$data);
    }

    private function accountingData(string $from,string $to): array
    {
        $retailSales=(float)($this->db->value("SELECT COALESCE(SUM(total),0) FROM sales WHERE status IN ('paid','partially_refunded','refunded') AND paid_at BETWEEN ? AND ?",[$from,$to])??0);
        $barSales=(float)($this->db->value("SELECT COALESCE(SUM(total),0) FROM orders WHERE status='paid' AND paid_at BETWEEN ? AND ?",[$from,$to])??0);
        $saleRefund=(float)($this->db->value('SELECT COALESCE(SUM(total),0) FROM sale_returns WHERE created_at BETWEEN ? AND ?',[$from,$to])??0); $orderRefund=(float)($this->db->value('SELECT COALESCE(SUM(total),0) FROM order_refunds WHERE created_at BETWEEN ? AND ?',[$from,$to])??0);
        $retailCost=(float)($this->db->value("SELECT COALESCE(SUM(si.cost_price*si.qty),0) FROM sale_items si JOIN sales s ON s.id=si.sale_id WHERE s.status IN ('paid','partially_refunded','refunded') AND s.paid_at BETWEEN ? AND ?",[$from,$to])??0); $orderCost=(float)($this->db->value("SELECT COALESCE(SUM(oi.cost_price*oi.qty),0) FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status='paid' AND o.paid_at BETWEEN ? AND ? AND oi.status!='cancelled'",[$from,$to])??0);
        $refundCost=(float)($this->db->value("SELECT COALESCE(SUM(si.cost_price*ri.qty),0) FROM sale_return_items ri JOIN sale_items si ON si.id=ri.sale_item_id JOIN sale_returns r ON r.id=ri.return_id WHERE r.created_at BETWEEN ? AND ?",[$from,$to])??0)+(float)($this->db->value("SELECT COALESCE(SUM(oi.cost_price*ri.qty),0) FROM order_refund_items ri JOIN order_items oi ON oi.id=ri.order_item_id JOIN order_refunds r ON r.id=ri.refund_id WHERE r.created_at BETWEEN ? AND ?",[$from,$to])??0);
        $expenses=(float)($this->db->value('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date BETWEEN DATE(?) AND DATE(?)',[$from,$to])??0);
        $tax=(float)($this->db->value("SELECT COALESCE(SUM(tax),0) FROM sales WHERE status IN ('paid','partially_refunded','refunded') AND paid_at BETWEEN ? AND ?",[$from,$to])??0)+(float)($this->db->value("SELECT COALESCE(SUM(tax),0) FROM orders WHERE status='paid' AND paid_at BETWEEN ? AND ?",[$from,$to])??0);
        $netSales=$retailSales+$barSales-$saleRefund-$orderRefund; $netCost=$retailCost+$orderCost-$refundCost; $grossProfit=$netSales-$netCost; $netProfit=$grossProfit-$expenses;
        $pl=[['line'=>'Retail sales','amount'=>$retailSales],['line'=>'Bar / restaurant sales','amount'=>$barSales],['line'=>'Less: retail refunds','amount'=>-$saleRefund],['line'=>'Less: hospitality refunds','amount'=>-$orderRefund],['line'=>'NET SALES','amount'=>$netSales],['line'=>'Cost of goods sold','amount'=>-$netCost],['line'=>'GROSS PROFIT','amount'=>$grossProfit],['line'=>'Operating expenses','amount'=>-$expenses],['line'=>'NET OPERATING PROFIT','amount'=>$netProfit],['line'=>'Recorded sales tax','amount'=>$tax]];
        $paymentRows=[]; foreach(['cash','momo','orange','card','bank'] as $m){
            $tender=(float)($this->db->value('SELECT COALESCE(SUM(tendered_amount),0) FROM payments WHERE method=? AND created_at BETWEEN ? AND ?',[$m,$from,$to])??0); $change=(float)($this->db->value('SELECT COALESCE(SUM(change_amount),0) FROM payment_batches WHERE change_method=? AND created_at BETWEEN ? AND ?',[$m,$from,$to])??0);
            $refund=(float)($this->db->value('SELECT COALESCE(SUM(srp.amount),0) FROM sale_return_payments srp JOIN sale_returns r ON r.id=srp.return_id WHERE srp.method=? AND r.created_at BETWEEN ? AND ?',[$m,$from,$to])??0)+(float)($this->db->value('SELECT COALESCE(SUM(orp.amount),0) FROM order_refund_payments orp JOIN order_refunds r ON r.id=orp.refund_id WHERE orp.method=? AND r.created_at BETWEEN ? AND ?',[$m,$from,$to])??0);
            $expense=(float)($this->db->value('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE payment_method=? AND expense_date BETWEEN DATE(?) AND DATE(?)',[$m,$from,$to])??0); $paymentRows[]=['method'=>payment_label($m),'tendered'=>$tender,'change'=>$change,'refunds'=>$refund,'expenses'=>$expense,'net_cash_flow'=>round($tender-$change-$refund-$expense,2)];
        }
        $expenseRows=$this->db->rows('SELECT category,COUNT(*) entries,SUM(amount) total FROM expenses WHERE expense_date BETWEEN DATE(?) AND DATE(?) GROUP BY category ORDER BY total DESC',[$from,$to]);
        $receivables=$this->db->rows("SELECT d.debt_code,c.name customer,d.original_amount,d.remaining_amount,d.due_date,d.status,d.created_at FROM debts d JOIN customers c ON c.id=d.customer_id WHERE d.status!='paid' ORDER BY d.due_date,d.id");
        $payables=$this->db->rows("SELECT p.purchase_code,COALESCE(s.name,'Unknown supplier') supplier,p.total,p.paid_amount,(p.total-p.paid_amount) balance,p.purchase_date FROM purchases p LEFT JOIN suppliers s ON s.id=p.supplier_id WHERE p.status='received' AND p.total>p.paid_amount ORDER BY p.purchase_date,p.id");
        $accounts=$this->db->rows("SELECT a.name,a.payment_method,a.opening_balance,COALESCE(SUM(CASE WHEN t.direction='in' THEN t.amount ELSE -t.amount END),0) movement,a.opening_balance+COALESCE(SUM(CASE WHEN t.direction='in' THEN t.amount ELSE -t.amount END),0) current_balance FROM accounts a LEFT JOIN account_transactions t ON t.account_id=a.id WHERE a.is_active=1 GROUP BY a.id ORDER BY a.name");
        $ledger=$this->db->rows("SELECT t.created_at,a.name account,a.payment_method,t.direction,t.amount,t.reference_type,t.reference_id,t.note,u.name entered_by FROM account_transactions t JOIN accounts a ON a.id=t.account_id LEFT JOIN users u ON u.id=t.user_id WHERE t.created_at BETWEEN ? AND ? ORDER BY t.id",[$from,$to]);
        $layawayHeld=(float)($this->db->value("SELECT COALESCE(SUM(paid_amount),0) FROM layaway_plans WHERE status IN ('active','ready')")??0);
        $layawayOutstanding=(float)($this->db->value("SELECT COALESCE(SUM(balance_amount),0) FROM layaway_plans WHERE status='active'")??0);
        $layawayRows=$this->db->rows("SELECT lp.plan_code,c.name customer,lp.total_amount,lp.paid_amount,lp.balance_amount,lp.next_due_date,lp.status,lp.created_at FROM layaway_plans lp JOIN customers c ON c.id=lp.customer_id WHERE lp.status IN ('active','ready') ORDER BY COALESCE(lp.next_due_date,'9999-12-31'),lp.id");
        return compact('pl','paymentRows','expenseRows','receivables','payables','accounts','ledger','layawayHeld','layawayOutstanding','layawayRows','netSales','netCost','grossProfit','expenses','netProfit','tax');
    }

    public function stock(): void
    {
        $this->stockGuard(); [$start,$end,$from,$to]=$this->range();
        $qId=(int)($_GET['quality_id'] ?? 0) ?: null;
        $lId=(int)($_GET['length_id'] ?? 0) ?: null;
        $ltId=(int)($_GET['lace_type_id'] ?? 0) ?: null;
        $cId=(int)($_GET['color_id'] ?? 0) ?: null;
        $status=($_GET['status'] ?? '');
        $qualities=$this->db->rows('SELECT * FROM qualities WHERE is_active=1 ORDER BY name');
        $lengths=$this->db->rows('SELECT * FROM lengths WHERE is_active=1 ORDER BY name');
        $laceTypes=$this->db->rows('SELECT * FROM lace_types WHERE is_active=1 ORDER BY name');
        $colors=$this->db->rows('SELECT * FROM colors WHERE is_active=1 ORDER BY name_pos');
        $attrWhere='';
        $attrParams=[];
        if($qId){$attrWhere.=' AND p.quality_id=?'; $attrParams[]=$qId;}
        if($lId){$attrWhere.=' AND p.length_id=?'; $attrParams[]=$lId;}
        if($ltId){$attrWhere.=' AND p.lace_type_id=?'; $attrParams[]=$ltId;}
        if($cId){$attrWhere.=' AND p.color_id=?'; $attrParams[]=$cId;}
        $statusWhere='';
        if($status==='out'){$statusWhere=' AND COALESCE(ps.qty,0)<=0';}
        elseif($status==='low'){$statusWhere=' AND COALESCE(ps.qty,0)>0 AND COALESCE(ps.qty,0)<=p.low_stock_threshold';}
        elseif($status==='ok'){$statusWhere=' AND COALESCE(ps.qty,0)>p.low_stock_threshold';}
        $allParams=array_merge($attrParams,[$from,$to]);
        $onHand=$this->db->rows("SELECT l.name location,p.name product,p.sku,p.barcode,p.unit,ps.qty,p.cost_price,p.sale_price,(ps.qty*p.cost_price) cost_value,(ps.qty*p.sale_price) retail_value,ps.expiry_date,q.name quality,lgt.name length,lt.name lace_type,c.name_pos color FROM product_stock ps JOIN products p ON p.id=ps.product_id JOIN stock_locations l ON l.id=ps.location_id LEFT JOIN qualities q ON q.id=p.quality_id LEFT JOIN lengths lgt ON lgt.id=p.length_id LEFT JOIN lace_types lt ON lt.id=p.lace_type_id LEFT JOIN colors c ON c.id=p.color_id WHERE p.track_stock=1{$attrWhere}{$statusWhere} ORDER BY l.name,p.name");
        $valuation=['qty'=>array_sum(array_map(fn($r)=>(float)$r['qty'],$onHand)),'cost'=>array_sum(array_map(fn($r)=>(float)$r['cost_value'],$onHand)),'retail'=>array_sum(array_map(fn($r)=>(float)$r['retail_value'],$onHand))];
        $low=$this->db->rows("SELECT p.name,p.unit,p.low_stock_threshold,l.name location,COALESCE(ps.qty,0) qty FROM products p JOIN stock_locations l ON l.is_active=1 LEFT JOIN product_stock ps ON ps.product_id=p.id AND ps.location_id=l.id WHERE p.is_active=1 AND p.track_stock=1 AND COALESCE(ps.qty,0)<=p.low_stock_threshold AND COALESCE(ps.qty,0)>0 ORDER BY qty LIMIT 200");
        $out=$this->db->rows("SELECT p.name,p.sku,p.barcode,p.unit,l.name location,COALESCE(ps.qty,0) qty FROM products p JOIN stock_locations l ON l.is_active=1 LEFT JOIN product_stock ps ON ps.product_id=p.id AND ps.location_id=l.id WHERE p.is_active=1 AND p.track_stock=1 AND COALESCE(ps.qty,0)<=0 ORDER BY p.name,l.name LIMIT 300");
        $expiry=$this->db->rows("SELECT p.name,p.unit,l.name location,ps.qty,ps.expiry_date,DATEDIFF(ps.expiry_date,CURDATE()) days_left,(ps.qty*p.cost_price) cost_value FROM product_stock ps JOIN products p ON p.id=ps.product_id JOIN stock_locations l ON l.id=ps.location_id WHERE p.expiry_tracking=1 AND ps.expiry_date IS NOT NULL AND ps.qty>0 AND ps.expiry_date<=DATE_ADD(CURDATE(),INTERVAL 60 DAY) ORDER BY ps.expiry_date LIMIT 200");
        $moves=$this->db->rows('SELECT sm.created_at,p.name product_name,l.name location_name,sm.movement_type,sm.quantity,sm.reference_type,sm.reference_id,sm.note,u.name user_name FROM stock_movements sm JOIN products p ON p.id=sm.product_id JOIN stock_locations l ON l.id=sm.location_id LEFT JOIN users u ON u.id=sm.user_id WHERE sm.created_at BETWEEN ? AND ? ORDER BY sm.id DESC LIMIT 500',[$from,$to]);
        $counts=$this->db->rows('SELECT sc.created_at,p.name product_name,l.name location_name,sc.expected_qty,sc.counted_qty,sc.difference_qty,(sc.difference_qty*p.cost_price) value_difference,sc.note,u.name counted_by_name FROM stock_counts sc JOIN products p ON p.id=sc.product_id JOIN stock_locations l ON l.id=sc.location_id JOIN users u ON u.id=sc.counted_by WHERE sc.created_at BETWEEN ? AND ? ORDER BY sc.id DESC LIMIT 300',[$from,$to]);
        $productSales=$this->db->rows("SELECT x.product_id,x.product,SUM(x.qty) qty,SUM(x.sales) sales,SUM(x.cost) cost FROM (SELECT si.product_id,si.product_name product,si.qty,si.line_total sales,si.cost_price*si.qty cost FROM sale_items si JOIN sales s ON s.id=si.sale_id WHERE s.status IN ('paid','partially_refunded','refunded') AND s.paid_at BETWEEN ? AND ? UNION ALL SELECT oi.product_id,oi.product_name product,oi.qty,oi.line_total sales,oi.cost_price*oi.qty cost FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status='paid' AND oi.status!='cancelled' AND o.paid_at BETWEEN ? AND ?) x GROUP BY x.product_id,x.product ORDER BY qty DESC",[$from,$to,$from,$to]);
        $purchases=$this->db->rows("SELECT p.name product,SUM(pi.qty) qty,SUM(pi.line_total) purchase_value FROM purchase_items pi JOIN purchases pu ON pu.id=pi.purchase_id JOIN products p ON p.id=pi.product_id WHERE pu.status='received' AND pu.purchase_date BETWEEN DATE(?) AND DATE(?) GROUP BY pi.product_id,p.name ORDER BY purchase_value DESC",[$from,$to]);
        $losses=$this->db->rows("SELECT w.created_at,p.name product,l.name location,w.loss_type,w.qty,p.cost_price,(w.qty*p.cost_price) value,w.reason FROM wastage w JOIN products p ON p.id=w.product_id JOIN stock_locations l ON l.id=w.location_id WHERE w.created_at BETWEEN ? AND ? ORDER BY w.id DESC",[$from,$to]);
        $reserved=$this->db->rows("SELECT p.name product,p.sku,p.barcode,p.unit,l.name location,SUM(si.qty) reserved_qty,SUM(si.cost_price*si.qty) cost_value,SUM(si.line_total) retail_value,COUNT(DISTINCT lp.id) plans FROM layaway_plans lp JOIN sale_items si ON si.sale_id=lp.sale_id JOIN products p ON p.id=si.product_id JOIN stock_locations l ON l.id=lp.stock_location_id WHERE lp.status IN ('active','ready') GROUP BY si.product_id,p.name,p.sku,p.barcode,p.unit,l.id,l.name ORDER BY l.name,p.name");
        $websiteReserved=$this->db->rows("SELECT p.name product,p.sku,p.barcode,p.unit,l.name location,SUM(woi.qty) reserved_qty,SUM(woi.cost_price*woi.qty) cost_value,SUM(woi.line_total) retail_value,COUNT(DISTINCT wo.id) orders FROM website_orders wo JOIN website_order_items woi ON woi.website_order_id=wo.id JOIN products p ON p.id=woi.product_id JOIN stock_locations l ON l.id=COALESCE(woi.stock_location_id,wo.stock_location_id) WHERE wo.status IN ('pending','confirmed','assigned','awaiting_payment') AND COALESCE(woi.reservation_active,1)=1 GROUP BY woi.product_id,p.name,p.sku,p.barcode,p.unit,l.id,l.name ORDER BY l.name,p.name");
        render('reports/stock',['title'=>'Stock Reports','start'=>$start,'end'=>$end,'onHand'=>$onHand,'valuation'=>$valuation,'low'=>$low,'out'=>$out,'expiry'=>$expiry,'moves'=>$moves,'counts'=>$counts,'productSales'=>$productSales,'purchases'=>$purchases,'losses'=>$losses,'reserved'=>$reserved,'websiteReserved'=>$websiteReserved,'qualities'=>$qualities,'lengths'=>$lengths,'laceTypes'=>$laceTypes,'colors'=>$colors,'qId'=>$qId,'lId'=>$lId,'ltId'=>$ltId,'cId'=>$cId,'status'=>$status]);
    }

    public function hospitality(): void
    {
        $this->guard(); $from=date('Y-m-d 00:00:00'); $to=date('Y-m-d 23:59:59');
        $top=$this->db->rows("SELECT oi.product_name,SUM(oi.qty) qty,SUM(oi.line_total) sales FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status='paid' AND o.paid_at BETWEEN ? AND ? AND oi.status!='cancelled' GROUP BY oi.product_name ORDER BY sales DESC LIMIT 20",[$from,$to]); $tables=$this->db->rows("SELECT COALESCE(t.name,'Counter') table_name,COUNT(*) orders,SUM(o.total) sales FROM orders o LEFT JOIN pos_tables t ON t.id=o.table_id WHERE o.status='paid' AND o.paid_at BETWEEN ? AND ? GROUP BY COALESCE(t.name,'Counter') ORDER BY sales DESC LIMIT 20",[$from,$to]); $losses=$this->db->rows("SELECT w.loss_type,SUM(w.qty*p.cost_price) cost,SUM(w.qty) qty FROM wastage w JOIN products p ON p.id=w.product_id WHERE w.created_at BETWEEN ? AND ? GROUP BY w.loss_type",[$from,$to]); $lossTotal=array_sum(array_map(fn($r)=>(float)$r['cost'],$losses));
        $service=$this->db->rows("SELECT destination,COUNT(*) items,ROUND(AVG(TIMESTAMPDIFF(SECOND,sent_at,ready_at))) avg_seconds,SUM(CASE WHEN (destination='bar' AND TIMESTAMPDIFF(SECOND,sent_at,ready_at)>300) OR (destination='kitchen' AND TIMESTAMPDIFF(SECOND,sent_at,ready_at)>1200) OR (destination='hookah' AND TIMESTAMPDIFF(SECOND,sent_at,ready_at)>900) THEN 1 ELSE 0 END) over_target,MAX(TIMESTAMPDIFF(SECOND,sent_at,ready_at)) longest_seconds FROM order_items WHERE sent_at BETWEEN ? AND ? AND ready_at IS NOT NULL AND destination!='none' GROUP BY destination ORDER BY destination",[$from,$to]);
        $waiters=$this->db->rows("SELECT u.name,COUNT(DISTINCT CASE WHEN o.status='paid' AND o.paid_at BETWEEN ? AND ? THEN o.id END) orders,COUNT(DISTINCT CASE WHEN o.status='paid' AND o.paid_at BETWEEN ? AND ? THEN o.table_id END) tables_served,COALESCE(SUM(CASE WHEN o.status='paid' AND o.paid_at BETWEEN ? AND ? THEN o.total ELSE 0 END),0) sales,ROUND(AVG(CASE WHEN o.status='paid' AND o.paid_at BETWEEN ? AND ? THEN TIMESTAMPDIFF(MINUTE,o.created_at,o.paid_at) END)) avg_service_min,SUM(CASE WHEN o.status NOT IN ('paid','cancelled') THEN 1 ELSE 0 END) open_tables FROM users u LEFT JOIN orders o ON o.waiter_id=u.id WHERE u.role IN ('waiter','manager','admin') AND u.is_active=1 GROUP BY u.id,u.name HAVING orders>0 OR open_tables>0 ORDER BY u.name",[$from,$to,$from,$to,$from,$to,$from,$to]);
        $hourly=$this->db->rows("SELECT HOUR(paid_at) hour_of_day,COUNT(*) orders,SUM(total) sales FROM orders WHERE status='paid' AND paid_at BETWEEN ? AND ? GROUP BY HOUR(paid_at) ORDER BY hour_of_day",[$from,$to]); $stationSales=$this->db->rows("SELECT oi.destination,SUM(oi.line_total) sales,SUM((oi.unit_price-oi.cost_price)*oi.qty) margin FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status='paid' AND o.paid_at BETWEEN ? AND ? AND oi.status!='cancelled' GROUP BY oi.destination ORDER BY sales DESC",[$from,$to]); $variance=(float)($this->db->value("SELECT COALESCE(SUM(ABS(sc.difference_qty)*p.cost_price),0) FROM stock_counts sc JOIN products p ON p.id=sc.product_id WHERE sc.created_at BETWEEN ? AND ?",[$from,$to])??0); $refunds=(float)($this->db->value('SELECT COALESCE(SUM(total),0) FROM order_refunds WHERE created_at BETWEEN ? AND ?',[$from,$to])??0);
        render('reports/hospitality',['title'=>'Bar / Restaurant Performance','top'=>$top,'tables'=>$tables,'loss'=>$lossTotal,'losses'=>$losses,'service'=>$service,'waiters'=>$waiters,'hourly'=>$hourly,'stationSales'=>$stationSales,'variance'=>$variance,'refunds'=>$refunds]);
    }
    public function customers(): void { $this->guard(); $top=$this->db->rows('SELECT name,phone,total_spent,loyalty_points,last_visit_at FROM customers WHERE is_active=1 ORDER BY total_spent DESC LIMIT 50'); $debt=(float)($this->db->value("SELECT COALESCE(SUM(remaining_amount),0) FROM debts WHERE status!='paid'")??0); render('reports/customers',['title'=>'How Are Customers?','top'=>$top,'debt'=>$debt]); }
    public function cash(): void { $this->guard(); $shifts=$this->db->rows('SELECT s.*,u.name user_name FROM shifts s JOIN users u ON u.id=s.user_id ORDER BY s.id DESC LIMIT 100'); $accounts=$this->db->rows("SELECT a.name,a.payment_method,a.opening_balance+COALESCE(SUM(CASE WHEN t.direction='in' THEN t.amount ELSE -t.amount END),0) balance FROM accounts a LEFT JOIN account_transactions t ON t.account_id=a.id WHERE a.is_active=1 GROUP BY a.id ORDER BY a.name"); render('reports/cash',['title'=>'Does Cash Balance?','shifts'=>$shifts,'accounts'=>$accounts]); }
    public function audit(): void { $this->requireRole('admin'); $logs=$this->db->rows('SELECT a.*,u.name user_name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 300'); render('reports/audit',['title'=>'Audit','logs'=>$logs]); }

    private function reportDataset(string $type,string $from,string $to): array
    {
        $a=null; if(in_array($type,['profit_loss','payment_settlement','expense_summary','receivables','payables','account_balances','general_ledger','layaway_deposits'],true))$a=$this->accountingData($from,$to);
        return match($type){
            'profit_loss'=>array_map(fn($r)=>['Line'=>$r['line'],'Amount'=>$r['amount']],$a['pl']),
            'payment_settlement'=>array_map(fn($r)=>['Payment Method'=>$r['method'],'Tendered'=>$r['tendered'],'Change'=>$r['change'],'Refunds'=>$r['refunds'],'Expenses'=>$r['expenses'],'Net Cash Flow'=>$r['net_cash_flow']],$a['paymentRows']),
            'expense_summary'=>$a['expenseRows'],'receivables'=>$a['receivables'],'payables'=>$a['payables'],'account_balances'=>$a['accounts'],'general_ledger'=>$a['ledger'],'layaway_deposits'=>$a['layawayRows'],
            'stock_on_hand'=>$this->db->rows("SELECT l.name location,p.name product,p.sku,p.barcode,p.unit,ps.qty,p.cost_price,p.sale_price,(ps.qty*p.cost_price) cost_value,(ps.qty*p.sale_price) retail_value,ps.expiry_date FROM product_stock ps JOIN products p ON p.id=ps.product_id JOIN stock_locations l ON l.id=ps.location_id WHERE p.track_stock=1 ORDER BY l.name,p.name"),
            'layaway_reserved_stock'=>$this->db->rows("SELECT p.name product,p.sku,p.barcode,p.unit,l.name location,SUM(si.qty) reserved_qty,SUM(si.cost_price*si.qty) cost_value,SUM(si.line_total) retail_value,COUNT(DISTINCT lp.id) plans FROM layaway_plans lp JOIN sale_items si ON si.sale_id=lp.sale_id JOIN products p ON p.id=si.product_id JOIN stock_locations l ON l.id=lp.stock_location_id WHERE lp.status IN ('active','ready') GROUP BY si.product_id,p.name,p.sku,p.barcode,p.unit,l.id,l.name ORDER BY l.name,p.name"),
            'website_reserved_stock'=>$this->db->rows("SELECT p.name product,p.sku,p.barcode,p.unit,l.name location,SUM(woi.qty) reserved_qty,SUM(woi.cost_price*woi.qty) cost_value,SUM(woi.line_total) retail_value,COUNT(DISTINCT wo.id) orders FROM website_orders wo JOIN website_order_items woi ON woi.website_order_id=wo.id JOIN products p ON p.id=woi.product_id JOIN stock_locations l ON l.id=COALESCE(woi.stock_location_id,wo.stock_location_id) WHERE wo.status IN ('pending','confirmed','assigned','awaiting_payment') AND COALESCE(woi.reservation_active,1)=1 GROUP BY woi.product_id,p.name,p.sku,p.barcode,p.unit,l.id,l.name ORDER BY l.name,p.name"),
            'low_stock'=>$this->db->rows("SELECT p.name product,l.name location,ps.qty,p.unit,p.low_stock_threshold FROM product_stock ps JOIN products p ON p.id=ps.product_id JOIN stock_locations l ON l.id=ps.location_id WHERE p.track_stock=1 AND ps.qty>0 AND ps.qty<=p.low_stock_threshold ORDER BY ps.qty"),
            'out_of_stock'=>$this->db->rows("SELECT p.name product,l.name location,COALESCE(ps.qty,0) qty,p.unit FROM products p JOIN stock_locations l ON l.is_active=1 LEFT JOIN product_stock ps ON ps.product_id=p.id AND ps.location_id=l.id WHERE p.track_stock=1 AND p.is_active=1 AND COALESCE(ps.qty,0)<=0 ORDER BY p.name,l.name"),
            'expiry_stock'=>$this->db->rows("SELECT p.name product,l.name location,ps.qty,p.unit,ps.expiry_date,DATEDIFF(ps.expiry_date,CURDATE()) days_left,ps.qty*p.cost_price cost_value FROM product_stock ps JOIN products p ON p.id=ps.product_id JOIN stock_locations l ON l.id=ps.location_id WHERE p.expiry_tracking=1 AND ps.expiry_date IS NOT NULL AND ps.qty>0 ORDER BY ps.expiry_date"),
            'stock_movements'=>$this->db->rows("SELECT sm.created_at,p.name product,l.name location,sm.movement_type,sm.quantity,sm.reference_type,sm.reference_id,sm.note FROM stock_movements sm JOIN products p ON p.id=sm.product_id JOIN stock_locations l ON l.id=sm.location_id WHERE sm.created_at BETWEEN ? AND ? ORDER BY sm.id DESC",[$from,$to]),
            'stock_variance'=>$this->db->rows("SELECT sc.created_at,p.name product,l.name location,sc.expected_qty,sc.counted_qty,sc.difference_qty,sc.difference_qty*p.cost_price value_difference,sc.note FROM stock_counts sc JOIN products p ON p.id=sc.product_id JOIN stock_locations l ON l.id=sc.location_id WHERE sc.created_at BETWEEN ? AND ? ORDER BY sc.id DESC",[$from,$to]),
            'stock_losses'=>$this->db->rows("SELECT w.created_at,p.name product,l.name location,w.loss_type,w.qty,p.cost_price,w.qty*p.cost_price value,w.reason FROM wastage w JOIN products p ON p.id=w.product_id JOIN stock_locations l ON l.id=w.location_id WHERE w.created_at BETWEEN ? AND ? ORDER BY w.id DESC",[$from,$to]),
            'product_sales'=>$this->db->rows("SELECT x.product,SUM(x.qty) qty,SUM(x.sales) sales,SUM(x.cost) cost,SUM(x.sales-x.cost) margin FROM (SELECT si.product_name product,si.qty,si.line_total sales,si.cost_price*si.qty cost FROM sale_items si JOIN sales s ON s.id=si.sale_id WHERE s.status IN ('paid','partially_refunded','refunded') AND s.paid_at BETWEEN ? AND ? UNION ALL SELECT oi.product_name product,oi.qty,oi.line_total sales,oi.cost_price*oi.qty cost FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status='paid' AND oi.status!='cancelled' AND o.paid_at BETWEEN ? AND ?) x GROUP BY x.product ORDER BY qty DESC",[$from,$to,$from,$to]),
            'product_purchases'=>$this->db->rows("SELECT p.name product,SUM(pi.qty) qty,SUM(pi.line_total) purchase_value FROM purchase_items pi JOIN purchases pu ON pu.id=pi.purchase_id JOIN products p ON p.id=pi.product_id WHERE pu.status='received' AND pu.purchase_date BETWEEN DATE(?) AND DATE(?) GROUP BY pi.product_id,p.name ORDER BY purchase_value DESC",[$from,$to]),
            'sales'=>$this->db->rows("SELECT s.sale_code reference,s.status,c.name customer,u.name cashier,s.subtotal,s.discount,s.tax,s.shipping_fee,s.total,s.paid_at FROM sales s LEFT JOIN customers c ON c.id=s.customer_id JOIN users u ON u.id=s.cashier_id WHERE s.created_at BETWEEN ? AND ? ORDER BY s.id DESC",[$from,$to]),
            'orders'=>$this->db->rows("SELECT o.order_code reference,o.order_type,o.status,t.name table_name,c.name customer,u.name waiter,o.subtotal,o.discount,o.tax,o.total,o.paid_at FROM orders o LEFT JOIN pos_tables t ON t.id=o.table_id LEFT JOIN customers c ON c.id=o.customer_id JOIN users u ON u.id=o.waiter_id WHERE o.created_at BETWEEN ? AND ? ORDER BY o.id DESC",[$from,$to]),
            default=>throw new \RuntimeException('Unknown export report.')
        };
    }

    /** Rapport 1 : État Actuel du Stock (Stock Valué & Disponible) */
    public function stock_state(): void
    {
        $this->stockGuard();
        $loc = (int)($_GET['location'] ?? 0);
        $locations = $this->db->rows('SELECT * FROM stock_locations WHERE is_active=1 ORDER BY name');
        $q = trim((string)($_GET['q'] ?? ''));
        $params = [$loc];
        $where = 'p.is_active=1 AND p.track_stock=1';
        if ($loc > 0) { $where .= ' AND ps.location_id=?'; }
        if ($q !== '') { $where .= ' AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)'; $like='%'.$q.'%'; array_push($params, $like, $like, $like); }
        $onHand = $this->db->rows("SELECT l.name location, p.name product, p.sku, p.barcode, p.unit,
            ps.qty, p.cost_price, p.sale_price, (ps.qty * p.cost_price) cost_value, (ps.qty * p.sale_price) retail_value,
            q.name quality, lgt.name length, lt.name lace_type, c.name_pos color, c.hex_code
            FROM product_stock ps
            JOIN products p ON p.id = ps.product_id
            JOIN stock_locations l ON l.id = ps.location_id
            LEFT JOIN qualities q ON q.id = p.quality_id
            LEFT JOIN lengths lgt ON lgt.id = p.length_id
            LEFT JOIN lace_types lt ON lt.id = p.lace_type_id
            LEFT JOIN colors c ON c.id = p.color_id
            WHERE p.is_active=1 AND p.track_stock=1 ORDER BY l.name, p.name");
        $valuation = [
            'qty' => array_sum(array_map(fn($r)=>(float)$r['qty'], $onHand)),
            'cost' => array_sum(array_map(fn($r)=>(float)$r['cost_value'], $onHand)),
            'retail' => array_sum(array_map(fn($r)=>(float)$r['retail_value'], $onHand)),
        ];
        render('reports/stock_state', [
            'title'=>'État Actuel du Stock',
            'locations'=>$locations,
            'location'=>$loc,
            'q'=>$q,
            'onHand'=>$onHand,
            'valuation'=>$valuation,
        ]);
    }

    /** Rapport 2 : Rotation des Stocks (Best-Sellers) */
    public function stock_rotation(): void
    {
        $this->stockGuard();
        [$start,$end,$from,$to] = $this->range();
        $rotation = $this->db->rows("SELECT x.product_id, x.product, x.sku, x.barcode, x.unit,
            SUM(x.qty) qty, SUM(x.sales) sales, SUM(x.cost) cost,
            SUM(x.sales - x.cost) margin
            FROM (
                SELECT si.product_id, si.product_name product, p.sku, p.barcode, p.unit, si.qty,
                       si.line_total sales, si.cost_price * si.qty cost
                FROM sale_items si JOIN sales s ON s.id = si.sale_id
                WHERE s.status IN ('paid','partially_refunded','refunded') AND s.paid_at BETWEEN ? AND ?
                UNION ALL
                SELECT oi.product_id, oi.product_name product, p.sku, p.barcode, p.unit, oi.qty,
                       oi.line_total sales, oi.cost_price * oi.qty cost
                FROM order_items oi JOIN orders o ON o.id = oi.order_id
                WHERE o.status='paid' AND oi.status!='cancelled' AND o.paid_at BETWEEN ? AND ?
            ) x GROUP BY x.product_id, x.product ORDER BY qty DESC LIMIT 200", [$from,$to,$from,$to]);
        render('reports/stock_rotation', [
            'title'=>'Rotation des Stocks — Best-Sellers',
            'start'=>$start, 'end'=>$end, 'rotation'=>$rotation,
        ]);
    }

    /** Rapport 3 : Stocks Dormants (Dead Stock) */
    public function stock_dormant(): void
    {
        $this->stockGuard();
        $days = (int)($_GET['days'] ?? 60);
        $dormant = $this->db->rows("SELECT p.id, p.name, p.sku, p.barcode, p.unit, p.quality_id, p.length_id, p.lace_type_id, p.color_id,
            COALESCE(ps.qty, 0) qty, p.cost_price, p.sale_price,
            (COALESCE(ps.qty,0) * p.cost_price) cost_value,
            DATEDIFF(CURDATE(), COALESCE((SELECT MAX(s.paid_at) FROM sales s JOIN sale_items si ON si.sale_id=s.id WHERE si.product_id=p.id AND s.status='paid'), '2000-01-01')) days_no_sale
            FROM products p
            LEFT JOIN product_stock ps ON ps.product_id = p.id
            WHERE p.is_active=1 AND p.track_stock=1
            HAVING days_no_sale >= ? AND qty > 0
            ORDER BY days_no_sale DESC, cost_value DESC", [$days]);
        render('reports/stock_dormant', [
            'title'=>'Stocks Dormants',
            'days'=>$days, 'dormant'=>$dormant,
        ]);
    }

    /** Rapport 4 : Ruptures et Alertes de Réapprovisionnement */
    public function stock_alerts(): void
    {
        $this->stockGuard();
        $threshold = (float)($_GET['threshold'] ?? 2);
        $alerts = $this->db->rows("SELECT p.id, p.name, p.sku, p.barcode, p.unit, p.low_stock_threshold,
            l.name location, COALESCE(ps.qty, 0) qty, p.cost_price,
            q.name quality, lgt.name length, lt.name lace_type, c.name_pos color, c.hex_code
            FROM products p
            JOIN stock_locations l ON l.is_active=1
            LEFT JOIN product_stock ps ON ps.product_id = p.id AND ps.location_id = l.id
            LEFT JOIN qualities q ON q.id = p.quality_id
            LEFT JOIN lengths lgt ON lgt.id = p.length_id
            LEFT JOIN lace_types lt ON lt.id = p.lace_type_id
            LEFT JOIN colors c ON c.id = p.color_id
            WHERE p.is_active=1 AND p.track_stock=1 AND COALESCE(ps.qty, 0) <= ?
            ORDER BY qty ASC, p.name", [$threshold]);
        render('reports/stock_alerts', [
            'title'=>'Ruptures et Alertes de Réapprovisionnement',
            'threshold'=>$threshold, 'alerts'=>$alerts,
        ]);
    }

    /** Rapport 5 : Inventaire et Écarts (Théorique vs Physique) */
    public function stock_inventory(): void
    {
        $this->stockGuard();
        [$start,$end,$from,$to] = $this->range();
        $counts = $this->db->rows("SELECT sc.id, sc.created_at, p.name product, p.sku, p.barcode,
            l.name location, sc.expected_qty, sc.counted_qty, sc.difference_qty,
            (sc.difference_qty * p.cost_price) value_difference, sc.note, u.name counted_by
            FROM stock_counts sc
            JOIN products p ON p.id = sc.product_id
            JOIN stock_locations l ON l.id = sc.location_id
            JOIN users u ON u.id = sc.counted_by
            WHERE sc.created_at BETWEEN ? AND ?
            ORDER BY sc.id DESC LIMIT 500", [$from, $to]);
        $totalDiff = array_sum(array_map(fn($r)=>(float)$r['value_difference'], $counts));
        render('reports/stock_inventory', [
            'title'=>'Inventaire et Écarts',
            'start'=>$start, 'end'=>$end, 'counts'=>$counts, 'totalDiff'=>$totalDiff,
        ]);
    }

    public function export(): void
    {
        $type=(string)($_GET['type']??'sales');
        if(in_array($type,['stock_on_hand','layaway_reserved_stock','website_reserved_stock','low_stock','out_of_stock','expiry_stock','stock_movements','stock_variance','stock_losses','product_sales','product_purchases'],true)) $this->stockGuard(); else $this->guard();
        [$start,$end,$from,$to]=$this->range(); $format=strtolower((string)($_GET['format']??'excel')); $rows=$this->reportDataset($type,$from,$to); $title=ucwords(str_replace('_',' ',$type)); $meta=['Period'=>$start.' to '.$end,'Generated'=>date('Y-m-d H:i:s')];
        if($format==='print'){ view('reports/print',['title'=>$title,'rows'=>$rows,'start'=>$start,'end'=>$end]); return; }
        $svc=new ReportExportService(); if($format==='pdf')$svc->pdf($title,$rows,$meta); if($format==='csv')$svc->csv($title,$rows); $svc->excel($title,$rows,$meta);
    }
}
