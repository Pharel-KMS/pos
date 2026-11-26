<?php
namespace SmartPOS\Services;

use SmartPOS\Core\Auth;
use SmartPOS\Core\Database;

/**
 * Layaway / "Pay Small Small & Collect Later".
 * Money is received now, but stock remains physically in the shop and is
 * reserved from normal availability until the balance is fully paid and the
 * customer collects the goods.
 */
final class LayawayService
{
    public function __construct(private ?Database $db = null) { $this->db ??= Database::instance(); }

    public function enabled(): bool
    {
        return feature('layaway') && setting('allow_layaway','1') === '1' && in_array(business_mode(),['retail','hybrid'],true);
    }

    public function find(int $id): ?array
    {
        return $this->db->row("SELECT lp.*,s.sale_code,s.cashier_id,s.created_at sale_created_at,c.name customer_name,c.phone customer_phone,c.email customer_email,l.name stock_location_name,u.name created_by_name,cu.name collected_by_name
            FROM layaway_plans lp
            JOIN sales s ON s.id=lp.sale_id
            JOIN customers c ON c.id=lp.customer_id
            JOIN stock_locations l ON l.id=lp.stock_location_id
            JOIN users u ON u.id=lp.created_by
            LEFT JOIN users cu ON cu.id=lp.collected_by
            WHERE lp.id=?",[$id]);
    }

    public function items(int $saleId): array
    {
        return $this->db->rows("SELECT si.*,p.unit,p.sku,p.barcode,p.image_path FROM sale_items si JOIN products p ON p.id=si.product_id WHERE si.sale_id=? ORDER BY si.id",[$saleId]);
    }

    public function payments(int $saleId): array
    {
        return $this->db->rows("SELECT p.*,u.name received_by_name,pb.batch_code,pb.change_amount,pb.change_method FROM payments p JOIN users u ON u.id=p.received_by LEFT JOIN payment_batches pb ON pb.id=p.batch_id WHERE p.source_type='sale' AND p.source_id=? AND p.method IN ('cash','momo','orange','card','bank') ORDER BY p.id",[$saleId]);
    }

    public function paidAmount(int $saleId): float
    {
        return round((float)($this->db->value("SELECT COALESCE(SUM(amount),0) FROM payments WHERE source_type='sale' AND source_id=? AND method IN ('cash','momo','orange','card','bank')",[$saleId]) ?? 0),2);
    }

    public function paymentBatches(int $saleId): array
    {
        return $this->db->rows("SELECT pb.*,u.name received_by_name FROM payment_batches pb JOIN users u ON u.id=pb.received_by WHERE pb.source_type='sale' AND pb.source_id=? ORDER BY pb.id",[$saleId]);
    }

    private function nextDate(string $frequency, ?string $base = null): string
    {
        $baseDate = $base && preg_match('/^\d{4}-\d{2}-\d{2}$/',$base) ? new \DateTimeImmutable($base) : new \DateTimeImmutable('today');
        $today = new \DateTimeImmutable('today');
        if ($baseDate < $today) $baseDate=$today;
        return match($frequency){
            'weekly'=>$baseDate->modify('+7 days')->format('Y-m-d'),
            'biweekly'=>$baseDate->modify('+14 days')->format('Y-m-d'),
            'monthly'=>$baseDate->modify('+1 month')->format('Y-m-d'),
            default=>$baseDate->modify('+1 month')->format('Y-m-d'),
        };
    }

    /** Layaway is intentionally limited to physical retail stock. */
    private function assertEligibleCart(array $cart, int $locationId): void
    {
        if (!$cart) throw new \RuntimeException('Add products before starting a layaway plan.');
        $inventory=new InventoryService($this->db);
        foreach($cart as $r){
            $product=$this->db->row('SELECT id,name,track_stock,item_type FROM products WHERE id=? AND is_active=1 AND not_for_sale=0',[(int)$r['id']]);
            if(!$product) throw new \RuntimeException('A product in this basket is no longer available.');
            if((int)$product['track_stock']!==1 || ($product['item_type']??'')!=='retail') throw new \RuntimeException($product['name'].' cannot be placed on layaway. Layaway is for physical retail stock that can be reserved for collection.');
            if((int)($this->db->value('SELECT COUNT(*) FROM combo_items WHERE combo_product_id=?',[(int)$r['id']])??0)>0) throw new \RuntimeException($product['name'].' is a combo product. Layaway currently requires a normal physical stock item.');
            if((int)($this->db->value('SELECT COUNT(*) FROM recipe_items WHERE menu_product_id=?',[(int)$r['id']])??0)>0) throw new \RuntimeException($product['name'].' is recipe-controlled and cannot be reserved as a layaway item.');
            $inventory->assertConsumable((int)$r['id'],(float)$r['qty'],$locationId);
        }
    }

    /**
     * @param array<int,array{id:int,name:string,price:float,cost:float,qty:float}> $cart
     * @param array<int,array{method:string,amount:float,reference:?string}> $paymentRows
     */
    public function create(array $cart,int $customerId,int $locationId,array $paymentRows,?int $shiftId,float $plannedInstallment,string $frequency,?string $nextDueDate,?string $targetDate,?string $note=null,?string $preferredChangeMethod=null): int
    {
        if(!$this->enabled()) throw new \RuntimeException('Layaway Payment is disabled by the administrator.');
        if($customerId<=0 || $customerId===walk_in_customer_id()) throw new \RuntimeException('Register and select the customer before starting Pay Small Small & Collect Later. Walk-in Customer cannot use layaway.');
        $customer=$this->db->row('SELECT id,name FROM customers WHERE id=? AND is_active=1',[$customerId]);
        if(!$customer) throw new \RuntimeException('Choose an active registered customer for layaway.');
        $frequency=in_array($frequency,['weekly','biweekly','monthly','custom'],true)?$frequency:'monthly';
        $plannedInstallment=round(max(0,$plannedInstallment),2);
        $total=0.0; foreach($cart as $r)$total+=(float)$r['price']*(float)$r['qty']; $total=round($total,2);
        if($total<=0) throw new \RuntimeException('Layaway total must be greater than zero.');
        $this->assertEligibleCart($cart,$locationId);
        $tendered=round(array_sum(array_map(fn($r)=>max(0,(float)($r['amount']??0)),$paymentRows)),2);
        if($tendered<=0) throw new \RuntimeException('Enter the deposit the customer is paying now.');
        if($plannedInstallment<=0) $plannedInstallment=min($total,$tendered);
        if(!$nextDueDate && $total>$tendered) $nextDueDate=$this->nextDate($frequency);
        if($nextDueDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/',$nextDueDate)) $nextDueDate=null;
        if($targetDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/',$targetDate)) $targetDate=null;

        $paymentService=new PaymentService($this->db);
        $this->db->begin();
        try{
            // Recheck inside the transaction; active layaways are already excluded by InventoryService.
            $this->assertEligibleCart($cart,$locationId);
            $saleId=$this->db->insert('sales',[
                'sale_code'=>code('LAY'),'customer_id'=>$customerId,'cashier_id'=>Auth::id(),'shift_id'=>$shiftId,'stock_location_id'=>$locationId,
                'status'=>'layaway','subtotal'=>$total,'total'=>$total,'amount_received'=>0,'change_amount'=>0,'notes'=>$note?:null,'paid_at'=>null
            ]);
            foreach($cart as $r) $this->db->insert('sale_items',[
                'sale_id'=>$saleId,'product_id'=>$r['id'],'product_name'=>$r['name'],'qty'=>$r['qty'],'unit_price'=>$r['price'],'cost_price'=>$r['cost'],'line_total'=>$r['qty']*$r['price']
            ]);
            $planId=$this->db->insert('layaway_plans',[
                'plan_code'=>code('LAY'),'sale_id'=>$saleId,'customer_id'=>$customerId,'stock_location_id'=>$locationId,'status'=>'active',
                'total_amount'=>$total,'deposit_amount'=>0,'paid_amount'=>0,'balance_amount'=>$total,'planned_installment_amount'=>$plannedInstallment,
                'frequency'=>$frequency,'next_due_date'=>$nextDueDate,'target_date'=>$targetDate,'note'=>$note?:null,'created_by'=>Auth::id()
            ]);
            $result=$paymentService->processBatch('sale',$saleId,$total,$paymentRows,$shiftId,null,'partial',null,$preferredChangeMethod);
            $paid=round((float)$result['applied_total'],2); $balance=max(0,round($total-$paid,2)); $ready=$balance<0.01;
            $this->db->update('layaway_plans',[
                'deposit_amount'=>$paid,'paid_amount'=>$paid,'balance_amount'=>$balance,'status'=>$ready?'ready':'active',
                'next_due_date'=>$ready?null:$nextDueDate,'fully_paid_at'=>$ready?date('Y-m-d H:i:s'):null
            ],'id=:id',['id'=>$planId]);
            $this->db->update('sales',['status'=>$ready?'layaway_ready':'layaway','amount_received'=>$paid,'change_amount'=>(float)$result['change']],'id=:id',['id'=>$saleId]);
            $this->db->commit();
            return $planId;
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
    }

    /** Add one installment, which may itself use several payment methods. */
    public function addInstallment(int $planId,array $paymentRows,?int $shiftId,?string $nextDueDate=null,?string $preferredChangeMethod=null): array
    {
        $paymentService=new PaymentService($this->db);
        $this->db->begin();
        try{
            $plan=$this->db->row('SELECT * FROM layaway_plans WHERE id=? FOR UPDATE',[$planId]);
            if(!$plan) throw new \RuntimeException('Layaway plan not found.');
            if(!in_array($plan['status'],['active'],true)) throw new \RuntimeException($plan['status']==='ready'?'This layaway is fully paid and ready for collection.':'This layaway plan is not open for payments.');
            $balance=round((float)$plan['balance_amount'],2);
            if($balance<=0) throw new \RuntimeException('This layaway has no remaining balance.');
            $tendered=round(array_sum(array_map(fn($r)=>max(0,(float)($r['amount']??0)),$paymentRows)),2);
            if($tendered<=0) throw new \RuntimeException('Enter the installment received from the customer.');
            $result=$paymentService->processBatch('sale',(int)$plan['sale_id'],$balance,$paymentRows,$shiftId,null,'partial',null,$preferredChangeMethod);
            $paid=$this->paidAmount((int)$plan['sale_id']);
            $newBalance=max(0,round((float)$plan['total_amount']-$paid,2)); $ready=$newBalance<0.01;
            $due=$nextDueDate;
            if(!$ready){
                if(!$due || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$due)) $due=$this->nextDate((string)$plan['frequency'],$plan['next_due_date']?:null);
            } else $due=null;
            $this->db->update('layaway_plans',[
                'paid_amount'=>$paid,'balance_amount'=>$newBalance,'status'=>$ready?'ready':'active','next_due_date'=>$due,
                'fully_paid_at'=>$ready?date('Y-m-d H:i:s'):null
            ],'id=:id',['id'=>$planId]);
            $this->db->update('sales',['status'=>$ready?'layaway_ready':'layaway','amount_received'=>$paid,'change_amount'=>(float)$result['change']],'id=:id',['id'=>(int)$plan['sale_id']]);
            $this->db->commit();
            return ['paid'=>$paid,'balance'=>$newBalance,'ready'=>$ready,'change'=>(float)$result['change'],'batch_id'=>$result['batch_id']];
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
    }

    /** Release the fully-paid reserved goods and convert the layaway into a completed retail sale. */
    public function collect(int $planId): int
    {
        $inventory=new InventoryService($this->db);
        $this->db->begin();
        try{
            $plan=$this->db->row('SELECT * FROM layaway_plans WHERE id=? FOR UPDATE',[$planId]);
            if(!$plan) throw new \RuntimeException('Layaway plan not found.');
            if($plan['status']!=='ready') throw new \RuntimeException('The customer can collect these products only after the full layaway balance is paid.');
            if((float)$plan['balance_amount']>0.009) throw new \RuntimeException('The layaway balance is not yet fully paid.');
            $sale=$this->db->row('SELECT * FROM sales WHERE id=? FOR UPDATE',[(int)$plan['sale_id']]);
            if(!$sale || $sale['status']!=='layaway_ready') throw new \RuntimeException('Layaway sale is not ready for collection.');
            $items=$this->items((int)$sale['id']);
            foreach($items as $r) $inventory->assertConsumable((int)$r['product_id'],(float)$r['qty'],(int)$plan['stock_location_id'],(int)$sale['id']);
            foreach($items as $r) $inventory->consumeProduct((int)$r['product_id'],(float)$r['qty'],(int)$plan['stock_location_id'],'sale',(int)$sale['id'],(int)$sale['id']);
            $now=date('Y-m-d H:i:s');
            $this->db->update('sales',['status'=>'paid','paid_at'=>$now,'amount_received'=>(float)$plan['total_amount']],'id=:id',['id'=>(int)$sale['id']]);
            $this->db->update('layaway_plans',['status'=>'collected','balance_amount'=>0,'collected_by'=>Auth::id(),'collected_at'=>$now],'id=:id',['id'=>$planId]);
            $points=(int)floor((float)$plan['total_amount']/1000);
            $this->db->query('UPDATE customers SET total_spent=total_spent+?,last_visit_at=NOW(),loyalty_points=loyalty_points+? WHERE id=?',[(float)$plan['total_amount'],$points,(int)$plan['customer_id']]);
            $this->db->commit();
            return (int)$sale['id'];
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
    }
}
