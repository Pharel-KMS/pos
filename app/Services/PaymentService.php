<?php
namespace SmartPOS\Services;

use SmartPOS\Core\Database;
use SmartPOS\Core\Auth;

final class PaymentService
{
    private const METHODS=['cash','momo','orange','card','bank'];
    public function __construct(private ?Database $db = null) { $this->db ??= Database::instance(); }

    public function openShiftFor(int $userId): ?array
    {
        return $this->db->row("SELECT * FROM shifts WHERE user_id=? AND status='open' ORDER BY id DESC LIMIT 1", [$userId]);
    }

    public function ensureShift(): array
    {
        $shift = $this->openShiftFor((int)Auth::id());
        if (!$shift) throw new \RuntimeException('Start your shift before taking payments.');
        return $shift;
    }

    public function addPayment(string $sourceType,int $sourceId,float $appliedAmount,string $method,?int $shiftId=null,?string $reference=null,?int $batchId=null,?float $tenderedAmount=null,float $changeAmount=0.0): int
    {
        if ($appliedAmount < 0) throw new \RuntimeException('Payment amount cannot be negative.');
        $tenderedAmount ??= $appliedAmount;
        if ($tenderedAmount <= 0 && $appliedAmount <= 0) throw new \RuntimeException('Enter a payment amount.');
        $id = $this->db->insert('payments', [
            'batch_id'=>$batchId,'source_type'=>$sourceType,'source_id'=>$sourceId,'amount'=>$appliedAmount,
            'tendered_amount'=>$tenderedAmount,'change_amount'=>max(0,$changeAmount),'method'=>$method,'reference'=>$reference,
            'shift_id'=>$shiftId,'received_by'=>Auth::id()
        ]);
        if (in_array($method,self::METHODS,true)) {
            (new AccountService($this->db))->recordForMethod($method,'in',$tenderedAmount,$sourceType,$sourceId,'Payment tender received');
        }
        return $id;
    }

    /** Multiple payment methods in one customer payment action. */
    public function processBatch(string $sourceType,int $sourceId,float $due,array $rows,?int $shiftId,?int $customerId=null,string $shortfallAction='complete',?string $dueDate=null,?string $preferredChangeMethod=null): array
    {
        if ($due <= 0) throw new \RuntimeException('There is nothing left to pay.');
        $clean=[];
        foreach($rows as $row){
            $method=(string)($row['method']??''); $amount=round(max(0,(float)($row['amount']??0)),2);
            if($amount<=0 || !in_array($method,self::METHODS,true)) continue;
            if(setting('payment_'.$method,$method==='cash'?'1':'0')!=='1') throw new \RuntimeException(payment_label($method).' is disabled.');
            $clean[]=['method'=>$method,'amount'=>$amount,'reference'=>trim((string)($row['reference']??'')) ?: null];
        }
        if(!$clean) throw new \RuntimeException('Enter at least one payment amount.');
        $tendered=round(array_sum(array_column($clean,'amount')),2); $shortfall=max(0,round($due-$tendered,2)); $debtId=null;
        if($shortfall>0.009){
            $debtAllowed=feature('debts') && setting('allow_debt','1')==='1';
            if($shortfallAction==='debt'){
                if(!$debtAllowed) throw new \RuntimeException('Pay Later / debt is disabled by the administrator.');
                if(!$customerId) throw new \RuntimeException('Choose a customer before registering the remaining amount as debt.');
                $debtId=$this->db->insert('debts',['debt_code'=>code('DEBT'),'customer_id'=>$customerId,'source_type'=>$sourceType,'source_id'=>$sourceId,'original_amount'=>$shortfall,'remaining_amount'=>$shortfall,'due_date'=>$dueDate ?: null,'status'=>'unpaid','created_by'=>Auth::id()]);
            } elseif($shortfallAction!=='partial') {
                throw new \RuntimeException('Payment is short by '.money($shortfall).'. Add another payment method or register the remainder as debt if allowed.');
            }
        }
        $change=max(0,round($tendered-$due,2)); $changeMethod=$preferredChangeMethod;
        if($change>0){
            if(!in_array($changeMethod,self::METHODS,true) || setting('payment_'.$changeMethod,'0')!=='1'){
                $changeMethod=null; foreach($clean as $r){if($r['method']==='cash'){$changeMethod='cash';break;}} $changeMethod ??= $clean[count($clean)-1]['method'];
            }
        } else $changeMethod=null;
        $batchId=$this->db->insert('payment_batches',['batch_code'=>code('PAY'),'source_type'=>$sourceType,'source_id'=>$sourceId,'shift_id'=>$shiftId,'total_due'=>$due,'tendered_total'=>$tendered,'applied_total'=>($shortfallAction==='partial'?min($due,$tendered):$due),'change_amount'=>$change,'change_method'=>$changeMethod,'shortfall_amount'=>$shortfall,'debt_id'=>$debtId,'received_by'=>Auth::id()]);
        $remainingToApply=max(0,$due-$shortfall);
        foreach($clean as $row){$applied=min($row['amount'],$remainingToApply);$remainingToApply=max(0,$remainingToApply-$applied);$this->addPayment($sourceType,$sourceId,$applied,$row['method'],$shiftId,$row['reference'],$batchId,$row['amount'],0);}
        if($shortfall>0 && $shortfallAction==='debt') $this->addPayment($sourceType,$sourceId,$shortfall,'credit',$shiftId,'Debt '.$debtId,$batchId,$shortfall,0);
        if($change>0 && $changeMethod) (new AccountService($this->db))->recordForMethod($changeMethod,'out',$change,'payment_change',$batchId,'Change returned to customer');
        return ['batch_id'=>$batchId,'tendered_total'=>$tendered,'applied_total'=>($shortfallAction==='partial'?min($due,$tendered):$due),'shortfall'=>$shortfall,'debt_id'=>$debtId,'change'=>$change,'change_method'=>$changeMethod];
    }

    /**
     * Exact management-only shift reconciliation breakdown.
     * Expected = opening + payment tenders - change - approved/executed refunds - expenses.
     * Refunds are charged back to the exact payment method used to return the money.
     */
    public function breakdownByMethod(array $shift): array
    {
        $sid=(int)$shift['id']; $rows=[];
        foreach(self::METHODS as $m) $rows[$m]=['opening'=>(float)($shift['opening_'.$m]??0),'collections'=>0.0,'change'=>0.0,'refunds'=>0.0,'expenses'=>0.0,'expected'=>0.0,'counted'=>(float)($shift['counted_'.$m]??0),'difference'=>0.0,'status'=>'balanced'];

        foreach($this->db->rows("SELECT method,COALESCE(SUM(tendered_amount),0) total FROM payments WHERE shift_id=? AND method IN ('cash','momo','orange','card','bank') GROUP BY method",[$sid]) as $r) $rows[$r['method']]['collections']=(float)$r['total'];
        foreach($this->db->rows("SELECT change_method method,COALESCE(SUM(change_amount),0) total FROM payment_batches WHERE shift_id=? AND change_amount>0 AND change_method IS NOT NULL GROUP BY change_method",[$sid]) as $r) if(isset($rows[$r['method']])) $rows[$r['method']]['change']=(float)$r['total'];

        foreach($this->db->rows("SELECT srp.method,COALESCE(SUM(srp.amount),0) total FROM sale_return_payments srp JOIN sale_returns sr ON sr.id=srp.return_id WHERE sr.shift_id=? GROUP BY srp.method",[$sid]) as $r) $rows[$r['method']]['refunds']+=(float)$r['total'];
        foreach($this->db->rows("SELECT orp.method,COALESCE(SUM(orp.amount),0) total FROM order_refund_payments orp JOIN order_refunds r ON r.id=orp.refund_id WHERE r.shift_id=? GROUP BY orp.method",[$sid]) as $r) $rows[$r['method']]['refunds']+=(float)$r['total'];
        // Compatibility for older one-method refunds that predate payment-breakdown tables.
        foreach($this->db->rows("SELECT sr.method,COALESCE(SUM(sr.total),0) total FROM sale_returns sr WHERE sr.shift_id=? AND sr.method<>'other' AND NOT EXISTS(SELECT 1 FROM sale_return_payments p WHERE p.return_id=sr.id) GROUP BY sr.method",[$sid]) as $r) if(isset($rows[$r['method']]))$rows[$r['method']]['refunds']+=(float)$r['total'];
        foreach($this->db->rows("SELECT r.method,COALESCE(SUM(r.total),0) total FROM order_refunds r WHERE r.shift_id=? AND r.method<>'other' AND NOT EXISTS(SELECT 1 FROM order_refund_payments p WHERE p.refund_id=r.id) GROUP BY r.method",[$sid]) as $r) if(isset($rows[$r['method']]))$rows[$r['method']]['refunds']+=(float)$r['total'];

        foreach($this->db->rows("SELECT payment_method method,COALESCE(SUM(amount),0) total FROM expenses WHERE shift_id=? GROUP BY payment_method",[$sid]) as $r) if(isset($rows[$r['method']]))$rows[$r['method']]['expenses']=(float)$r['total'];

        foreach(self::METHODS as $m){
            $r=&$rows[$m]; $r['expected']=round($r['opening']+$r['collections']-$r['change']-$r['refunds']-$r['expenses'],2); $r['difference']=round($r['counted']-$r['expected'],2);
            $r['status']=variance_label($r['difference']); unset($r);
        }
        return $rows;
    }

    public function expectedByMethod(array $shift): array { $b=$this->breakdownByMethod($shift); $out=[]; foreach($b as $m=>$r)$out[$m]=$r['expected']; return $out; }
    public function countedByMethod(array $shift): array { $out=[]; foreach(self::METHODS as $m)$out[$m]=(float)($shift['counted_'.$m]??0); return $out; }

    public function reconcile(int $shiftId,?string $note=null,?string $result=null,?string $reason=null): array
    {
        $shift=$this->db->row('SELECT * FROM shifts WHERE id=?',[$shiftId]);
        if(!$shift || $shift['status']==='open') throw new \RuntimeException('Close the shift before reconciliation.');
        $breakdown=$this->breakdownByMethod($shift); $data=[]; $totalDifference=0.0;
        foreach(self::METHODS as $m){$data['expected_'.$m]=$breakdown[$m]['expected'];$data['difference_'.$m]=$breakdown[$m]['difference'];$totalDifference+=$breakdown[$m]['difference'];}
        $suggested=variance_class($totalDifference);
        $result=strtolower((string)$result); if(!in_array($result,['balanced','shortage','overage'],true)) $result=$suggested;
        $reason=trim((string)$reason); if($result!=='balanced' && $reason==='') throw new \RuntimeException('Enter the reason or explanation for the '.$result.' before completing reconciliation.');
        $data += ['status'=>'reconciled','reconciliation_result'=>$result,'variance_reason'=>$reason?:null,'reconciliation_note'=>$note?:null,'reconciled_by'=>Auth::id(),'reconciled_at'=>date('Y-m-d H:i:s')];
        $this->db->update('shifts',$data,'id=:id',['id'=>$shiftId]);
        return ['breakdown'=>$breakdown,'result'=>$result,'total_difference'=>round($totalDifference,2),'reason'=>$reason,'note'=>$note];
    }
}
