<?php
namespace SmartPOS\Controllers;

use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;
use SmartPOS\Services\StockShiftService;

final class StockReconciliationController extends Controller
{
    private function managementGuard(): void { $this->requireRole('admin','manager','accountant'); }
    public function index(): void
    {
        $this->managementGuard(); $status=(string)($_GET['status']??''); $where='1=1';$params=[];if(in_array($status,['open','closed','reconciled'],true)){$where='ss.status=?';$params[]=$status;}
        $rows=$this->db->rows("SELECT ss.*,u.name user_name,l.name location_name,r.name reconciled_by_name FROM stock_shifts ss JOIN users u ON u.id=ss.user_id JOIN stock_locations l ON l.id=ss.location_id LEFT JOIN users r ON r.id=ss.reconciled_by WHERE {$where} ORDER BY ss.id DESC LIMIT 300",$params);
        render('stock_reconciliations/index',['title'=>'Storekeeper Reconciliation','rows'=>$rows,'status'=>$status]);
    }
    private function shiftForView(int $id): array
    {
        $svc=new StockShiftService($this->db); $shift=$svc->get($id); if(!$shift) throw new \RuntimeException('Stock shift not found.');
        $role=(string)(current_user()['role']??'');
        if($role==='storekeeper'){
            if((int)$shift['user_id']!==(int)Auth::id()) throw new \RuntimeException('You can only view your own stock reconciliation.');
            if($shift['status']!=='reconciled') throw new \RuntimeException('Management has not completed this stock reconciliation yet.');
        } elseif(!in_array($role,['admin','manager','accountant'],true)) throw new \RuntimeException('Access denied.');
        return $shift;
    }
    public function show(string $id): void
    {
        $this->requireLogin(); $svc=new StockShiftService($this->db); $shift=$this->shiftForView((int)$id); $rows=$svc->rows($shift); $summary=$svc->summary($rows);
        render('stock_reconciliations/show',['title'=>'Storekeeper Reconciliation','shift'=>$shift,'rows'=>$rows,'summary'=>$summary,'canReconcile'=>in_array((string)(current_user()['role']??''),['admin','manager','accountant'],true)]);
    }
    public function reconcile(string $id): void
    {
        $this->managementGuard(); $this->csrf(); $result=(new StockShiftService($this->db))->reconcile((int)$id,(string)($_POST['reconciliation_result']??''),trim((string)($_POST['variance_reason']??''))?:null,trim((string)($_POST['note']??''))?:null);
        audit('reconcile_stock_shift','stock_shift',(int)$id,$result); flash('success','Storekeeper reconciliation completed as '.strtoupper($result['result']).'.'); redirect(url('/stock-reconciliations/'.$id));
    }
    public function print(string $id): void
    {
        $this->requireLogin(); $svc=new StockShiftService($this->db); $shift=$this->shiftForView((int)$id); if($shift['status']!=='reconciled') throw new \RuntimeException('Complete reconciliation before printing.');
        $rows=$svc->rows($shift); view('stock_reconciliations/print',['shift'=>$shift,'rows'=>$rows,'summary'=>$svc->summary($rows)]);
    }
}
