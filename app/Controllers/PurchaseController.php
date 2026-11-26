<?php
namespace SmartPOS\Controllers;
use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;
use SmartPOS\Services\InventoryService;
use SmartPOS\Services\StockShiftService;
use SmartPOS\Services\AccountService;

final class PurchaseController extends Controller
{
    private function guard(): void { $this->requireRole('admin','manager','storekeeper'); if((current_user()['role']??'')==='storekeeper') (new StockShiftService($this->db))->ensureOpenForCurrentStorekeeper(); }
    public function index(): void { $this->guard(); $purchases=$this->db->rows('SELECT p.*,s.name supplier_name,l.name location_name,u.name user_name FROM purchases p LEFT JOIN suppliers s ON s.id=p.supplier_id JOIN stock_locations l ON l.id=p.location_id JOIN users u ON u.id=p.created_by ORDER BY p.purchase_date DESC,p.id DESC LIMIT 200'); render('purchases/index',['title'=>'Purchases','purchases'=>$purchases]); }
    public function create(): void { $this->guard(); $locSql='SELECT id,name FROM stock_locations WHERE is_active=1'; $locParams=[]; if((current_user()['role']??'')==='storekeeper'){ $sid=(new StockShiftService($this->db))->currentLocationForStorekeeper(); if($sid!==null){$locSql.=' AND id=?'; $locParams[]=$sid;} } $locSql.=' ORDER BY name'; render('purchases/create',['title'=>'Receive Stock','suppliers'=>$this->db->rows('SELECT id,name FROM suppliers WHERE is_active=1 ORDER BY name'),'locations'=>$this->db->rows($locSql,$locParams),'products'=>$this->db->rows('SELECT id,name,unit,cost_price,expiry_tracking FROM products WHERE is_active=1 AND track_stock=1 ORDER BY name')]); }
    public function store(): void
    {
        $this->guard(); $this->csrf(); $pid=(int)($_POST['product_id'] ?? 0); $qty=max(.001,(float)($_POST['qty'] ?? 0)); $cost=max(0,(float)($_POST['unit_cost'] ?? 0)); $loc=(int)($_POST['location_id'] ?? 0); if(!$pid||!$loc) throw new \RuntimeException('Choose a product and stock place.'); (new StockShiftService($this->db))->assertCurrentLocation($loc); $total=$qty*$cost;
        $method=in_array($_POST['payment_method'] ?? '',['cash','momo','orange','card','bank','credit'],true)?$_POST['payment_method']:'cash'; $rawPaid=trim((string)($_POST['paid_amount'] ?? '')); $paid=$rawPaid==='' ? ($method==='credit'?0:$total) : min($total,max(0,(float)$rawPaid)); $expiry=($_POST['expiry_date'] ?? '') ?: null;
        $this->db->begin(); try{
            $id=$this->db->insert('purchases',['purchase_code'=>code('PUR'),'supplier_id'=>(int)($_POST['supplier_id'] ?? 0) ?: null,'location_id'=>$loc,'status'=>'received','subtotal'=>$total,'total'=>$total,'paid_amount'=>$paid,'payment_method'=>$method,'notes'=>trim((string)($_POST['notes'] ?? '')) ?: null,'purchase_date'=>($_POST['purchase_date'] ?? '') ?: date('Y-m-d'),'created_by'=>Auth::id()]);
            $this->db->insert('purchase_items',['purchase_id'=>$id,'product_id'=>$pid,'qty'=>$qty,'unit_cost'=>$cost,'line_total'=>$total,'expiry_date'=>$expiry]);
            (new InventoryService($this->db))->change($pid,$loc,$qty,'purchase','purchase',$id,'Stock received');
            if($expiry) $this->db->query('UPDATE product_stock SET expiry_date=CASE WHEN expiry_date IS NULL OR expiry_date>? THEN ? ELSE expiry_date END WHERE product_id=? AND location_id=?',[$expiry,$expiry,$pid,$loc]);
            $this->db->query('UPDATE products SET cost_price=? WHERE id=?',[$cost,$pid]);
            if($paid>0 && $method!=='credit') (new AccountService($this->db))->recordForMethod($method,'out',$paid,'purchase',$id,'Purchase payment');
            $this->db->commit(); audit('receive_stock','purchase',$id);
        }catch(\Throwable $e){$this->db->rollback();throw $e;} flash('success','Stock received.'); redirect(url('/purchases'));
    }
}
