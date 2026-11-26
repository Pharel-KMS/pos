<?php
namespace SmartPOS\Controllers;

use SmartPOS\Core\Controller;
use SmartPOS\Services\PaymentService;

final class ShiftController extends Controller
{
    private function guard(): void { $this->requireRole('admin','manager','accountant'); }
    public function index(): void
    {
        $this->guard(); $status=(string)($_GET['status']??''); $params=[]; $where='1=1';
        if(in_array($status,['open','closed','reconciled'],true)){ $where='s.status=?'; $params[]=$status; }
        $shifts=$this->db->rows("SELECT s.*,u.name user_name,r.name reconciled_by_name FROM shifts s JOIN users u ON u.id=s.user_id LEFT JOIN users r ON r.id=s.reconciled_by WHERE {$where} ORDER BY s.id DESC LIMIT 300",$params);
        render('shifts/index',['title'=>'Shift Management','shifts'=>$shifts,'status'=>$status]);
    }
    public function show(string $id): void
    {
        $this->guard(); $shift=$this->shift((int)$id); $svc=new PaymentService($this->db); $breakdown=$svc->breakdownByMethod($shift);
        $totalDifference=round(array_sum(array_column($breakdown,'difference')),2); $suggested=variance_class($totalDifference);
        $stock=$this->shiftStockRows($shift);
        render('shifts/show',['title'=>'Shift Reconciliation','shift'=>$shift,'breakdown'=>$breakdown,'totalDifference'=>$totalDifference,'suggested'=>$suggested,'stock'=>$stock]);
    }
    private function shift(int $id): array
    {
        $shift=$this->db->row("SELECT s.*,u.name user_name,r.name reconciled_by_name FROM shifts s JOIN users u ON u.id=s.user_id LEFT JOIN users r ON r.id=s.reconciled_by WHERE s.id=?",[$id]);
        if(!$shift) throw new \RuntimeException('Shift not found.'); return $shift;
    }
    private function shiftStockRows(array $shift): array
    {
        $from=(string)$shift['opened_at']; $to=(string)($shift['closed_at']??date('Y-m-d H:i:s')); $sid=(int)$shift['id'];
        return $this->db->rows("SELECT p.name product_name,p.unit,l.name location_name,x.product_id,x.location_id,COALESCE(o.opening_qty,0) opening_qty,COALESCE(SUM(CASE WHEN sm.movement_type='purchase' THEN sm.quantity ELSE 0 END),0) purchases,COALESCE(SUM(CASE WHEN sm.movement_type='sale' THEN -sm.quantity ELSE 0 END),0) sold,COALESCE(SUM(CASE WHEN sm.movement_type='return' THEN sm.quantity ELSE 0 END),0) returned,COALESCE(SUM(CASE WHEN sm.movement_type IN ('wastage','breakage','complimentary') THEN -sm.quantity ELSE 0 END),0) losses,COALESCE(SUM(CASE WHEN sm.movement_type IN ('transfer_in','transfer_out','adjustment','count','opening') THEN sm.quantity ELSE 0 END),0) other_movement,COALESCE(o.opening_qty,0)+COALESCE(SUM(sm.quantity),0) expected_closing,(SELECT sc.counted_qty FROM stock_counts sc WHERE sc.product_id=x.product_id AND sc.location_id=x.location_id AND sc.created_at BETWEEN ? AND ? ORDER BY sc.id DESC LIMIT 1) counted_closing FROM (SELECT product_id,location_id FROM shift_stock_openings WHERE shift_id=? UNION SELECT product_id,location_id FROM stock_movements WHERE created_at BETWEEN ? AND ?) x JOIN products p ON p.id=x.product_id JOIN stock_locations l ON l.id=x.location_id LEFT JOIN shift_stock_openings o ON o.shift_id=? AND o.product_id=x.product_id AND o.location_id=x.location_id LEFT JOIN stock_movements sm ON sm.product_id=x.product_id AND sm.location_id=x.location_id AND sm.created_at BETWEEN ? AND ? GROUP BY x.product_id,x.location_id,p.name,p.unit,l.name,o.opening_qty HAVING ABS(opening_qty)>0.0001 OR ABS(COALESCE(SUM(sm.quantity),0))>0.0001 OR counted_closing IS NOT NULL ORDER BY l.name,p.name",[$from,$to,$sid,$from,$to,$sid,$from,$to]);
    }
    public function stockPrint(string $id): void { $this->guard(); $shift=$this->shift((int)$id); view('shifts/stock_print',['shift'=>$shift,'stock'=>$this->shiftStockRows($shift)]); }
    public function printReconciliation(string $id): void
    {
        $this->guard(); $shift=$this->shift((int)$id); if($shift['status']!=='reconciled') throw new \RuntimeException('Reconcile the shift before printing the final reconciliation.');
        $breakdown=(new PaymentService($this->db))->breakdownByMethod($shift); $totalDifference=round(array_sum(array_column($breakdown,'difference')),2);
        view('shifts/reconciliation_print',['shift'=>$shift,'breakdown'=>$breakdown,'totalDifference'=>$totalDifference,'stock'=>$this->shiftStockRows($shift)]);
    }
    public function reconcile(string $id): void
    {
        $this->guard(); $this->csrf();
        $result=(new PaymentService($this->db))->reconcile((int)$id,trim((string)($_POST['note']??''))?:null,(string)($_POST['reconciliation_result']??''),trim((string)($_POST['variance_reason']??''))?:null);
        audit('reconcile_shift','shift',(int)$id,$result); flash('success','Shift reconciliation completed as '.strtoupper($result['result']).'.'); redirect(url('/shifts/'.$id));
    }
}
