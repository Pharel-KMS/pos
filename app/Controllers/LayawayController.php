<?php
namespace SmartPOS\Controllers;

use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;
use SmartPOS\Services\LayawayService;
use SmartPOS\Services\PaymentService;

final class LayawayController extends Controller
{
    private function viewGuard(): void { $this->requireRole('admin','manager','accountant','cashier','customer_care'); }
    private function workGuard(): void { $this->requireRole('admin','manager','cashier'); }
    private function service(): LayawayService { return new LayawayService($this->db); }

    public function index(): void
    {
        $this->viewGuard();
        $status=(string)($_GET['status']??'open');
        $where=$status==='all'?'1=1':($status==='open'?"lp.status IN ('active','ready')":'lp.status=?');
        $params=$status==='all'||$status==='open'?[]:[$status];
        $plans=$this->db->rows("SELECT lp.*,s.sale_code,c.name customer_name,c.phone customer_phone,l.name stock_location_name,u.name created_by_name
            FROM layaway_plans lp JOIN sales s ON s.id=lp.sale_id JOIN customers c ON c.id=lp.customer_id
            JOIN stock_locations l ON l.id=lp.stock_location_id JOIN users u ON u.id=lp.created_by
            WHERE {$where} ORDER BY CASE lp.status WHEN 'ready' THEN 0 WHEN 'active' THEN 1 ELSE 2 END,COALESCE(lp.next_due_date,'9999-12-31'),lp.id DESC",$params);
        $summary=[
            'active'=>(int)($this->db->value("SELECT COUNT(*) FROM layaway_plans WHERE status='active'")??0),
            'ready'=>(int)($this->db->value("SELECT COUNT(*) FROM layaway_plans WHERE status='ready'")??0),
            'outstanding'=>(float)($this->db->value("SELECT COALESCE(SUM(balance_amount),0) FROM layaway_plans WHERE status='active'")??0),
            'reserved_value'=>(float)($this->db->value("SELECT COALESCE(SUM(total_amount),0) FROM layaway_plans WHERE status IN ('active','ready')")??0),
        ];
        render('layaway/index',['title'=>'Layaway Payments','plans'=>$plans,'status'=>$status,'summary'=>$summary]);
    }

    public function show(string $id): void
    {
        $this->viewGuard(); $plan=$this->service()->find((int)$id);
        if(!$plan) throw new \RuntimeException('Layaway plan not found.');
        $items=$this->service()->items((int)$plan['sale_id']);
        $payments=$this->service()->payments((int)$plan['sale_id']);
        $batches=$this->service()->paymentBatches((int)$plan['sale_id']);
        $methods=enabled_payment_methods(); unset($methods['credit'],$methods['voucher']);
        render('layaway/show',['title'=>'Layaway '.$plan['plan_code'],'plan'=>$plan,'items'=>$items,'payments'=>$payments,'batches'=>$batches,'methods'=>$methods]);
    }

    public function pay(string $id): void
    {
        $this->workGuard(); $this->csrf();
        $plan=$this->service()->find((int)$id); if(!$plan) throw new \RuntimeException('Layaway plan not found.');
        $shift=null; if(setting('require_shift','1')==='1') $shift=(new PaymentService($this->db))->ensureShift();
        $rows=[];
        foreach(['cash','momo','orange','card','bank'] as $m){
            $amt=round(max(0,(float)($_POST['amount'][$m]??0)),2);
            if($amt>0)$rows[]=['method'=>$m,'amount'=>$amt,'reference'=>trim((string)($_POST['reference'][$m]??''))?:null];
        }
        try{
            $result=$this->service()->addInstallment((int)$id,$rows,$shift['id']??null,($_POST['next_due_date']??'')?:null,$_POST['change_method']??null);
            audit('layaway_installment','layaway',(int)$id,['amount'=>round(array_sum(array_column($rows,'amount')),2),'balance'=>$result['balance'],'ready'=>$result['ready']]);
            flash('success',$result['ready']?'Layaway fully paid. The products are now ready for collection.':'Installment received. Remaining balance: '.money($result['balance']).'.');
        }catch(\Throwable $e){flash('error',$e->getMessage());}
        redirect(url('/layaways/'.(int)$id));
    }

    public function collect(string $id): void
    {
        $this->workGuard(); $this->csrf();
        try{
            $saleId=$this->service()->collect((int)$id);
            audit('layaway_collected','layaway',(int)$id,['sale_id'=>$saleId]);
            flash('success','Layaway collected. The reserved products have been released to the customer and deducted from stock.');
            redirect(url('/receipt/sale/'.$saleId));
        }catch(\Throwable $e){flash('error',$e->getMessage());redirect(url('/layaways/'.(int)$id));}
    }

    public function paymentReceipt(string $id,string $batchId): void
    {
        $this->viewGuard(); $plan=$this->service()->find((int)$id); if(!$plan) throw new \RuntimeException('Layaway plan not found.');
        $batch=$this->db->row("SELECT pb.*,u.name received_by_name FROM payment_batches pb JOIN users u ON u.id=pb.received_by WHERE pb.id=? AND pb.source_type='sale' AND pb.source_id=?",[(int)$batchId,(int)$plan['sale_id']]);
        if(!$batch) throw new \RuntimeException('Layaway payment receipt not found.');
        $payments=$this->db->rows("SELECT * FROM payments WHERE batch_id=? AND source_type='sale' AND source_id=? ORDER BY id",[(int)$batchId,(int)$plan['sale_id']]);
        $paidThrough=(float)($this->db->value("SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN payment_batches pb ON pb.id=p.batch_id WHERE p.source_type='sale' AND p.source_id=? AND pb.id<=? AND p.method IN ('cash','momo','orange','card','bank')",[(int)$plan['sale_id'],(int)$batchId])??0);
        $balanceAfter=max(0,round((float)$plan['total_amount']-$paidThrough,2));
        view('layaway/payment_receipt',['plan'=>$plan,'batch'=>$batch,'payments'=>$payments,'paidThrough'=>$paidThrough,'balanceAfter'=>$balanceAfter]);
    }

    public function print(string $id): void
    {
        $this->viewGuard(); $plan=$this->service()->find((int)$id); if(!$plan) throw new \RuntimeException('Layaway plan not found.');
        $items=$this->service()->items((int)$plan['sale_id']); $payments=$this->service()->payments((int)$plan['sale_id']); $batches=$this->service()->paymentBatches((int)$plan['sale_id']);
        view('layaway/print',['plan'=>$plan,'items'=>$items,'payments'=>$payments,'batches'=>$batches]);
    }
}
