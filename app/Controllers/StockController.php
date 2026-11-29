<?php
namespace SmartPOS\Controllers;
use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;
use SmartPOS\Services\InventoryService;
use SmartPOS\Services\StockShiftService;

final class StockController extends Controller
{
    private function guard(): void { $this->requireRole('admin','manager','storekeeper'); if((current_user()['role']??'')==='storekeeper') (new StockShiftService($this->db))->ensureOpenForCurrentStorekeeper(); }
    public function index(): void
    {
        $this->guard();
        $view = $_GET['view'] ?? 'table';
        $loc = (int)($_GET['location'] ?? 0);
        $locations = $this->db->rows('SELECT * FROM stock_locations WHERE is_active=1 ORDER BY is_default DESC,name');
        if ((current_user()['role'] ?? '') === 'storekeeper') {
            $forced = (new StockShiftService($this->db))->currentLocationForStorekeeper();
            if ($forced !== null) {
                $loc = (int)$forced;
                $locations = array_values(array_filter($locations, fn($x) => (int)$x['id'] === $loc));
            } elseif (!$loc && $locations) $loc = (int)$locations[0]['id'];
        } elseif (!$loc && $locations) $loc = (int)$locations[0]['id'];

        $q = trim((string)($_GET['q'] ?? ''));
        $params = [$loc];
        $where = 'p.is_active=1 AND p.track_stock=1';
        if ($q !== '') {
            $where .= ' AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }

        $stock = $this->db->rows("SELECT p.id,p.name,p.image_path,p.sku,p.barcode,p.unit,p.quality_id,p.length_id,p.lace_type_id,p.color_id,p.low_stock_threshold,p.cost_price,p.sale_price,COALESCE(ps.qty,0) qty,ps.expiry_date FROM products p LEFT JOIN product_stock ps ON ps.product_id=p.id AND ps.location_id=? WHERE {$where} ORDER BY (COALESCE(ps.qty,0)<=0) DESC,(COALESCE(ps.qty,0)<=p.low_stock_threshold) DESC,p.name", $params);

        // Récupérer les attributs pour l'affichage
        $hair = new \SmartPOS\Services\HairReferenceService();
        $qualities = $hair->qualities();
        $lengths = $hair->lengths();
        $laceTypes = $hair->laceTypes();
        $colors = $hair->colors();

        render('stock/index', [
            'title' => 'Stock',
            'view' => $view,
            'locations' => $locations,
            'location' => $loc,
            'stock' => $stock,
            'q' => $q,
            'qualities' => $qualities,
            'lengths' => $lengths,
            'laceTypes' => $laceTypes,
            'colors' => $colors,
        ]);
    }

    public function transferForm(): void { $this->guard(); $from=(int)($_GET['from']??0); $lockedFrom=false; if((current_user()['role']??'')==='storekeeper'){ $forced=(new StockShiftService($this->db))->currentLocationForStorekeeper(); if($forced!==null){$from=(int)$forced;$lockedFrom=true;} } render('stock/transfer',['title'=>'Move Stock','locations'=>$this->db->rows('SELECT * FROM stock_locations WHERE is_active=1 ORDER BY name'),'products'=>$this->db->rows('SELECT id,name,unit FROM products WHERE is_active=1 AND track_stock=1 ORDER BY name'),'selectedProduct'=>(int)($_GET['product']??0),'selectedFrom'=>$from,'selectedTo'=>(int)($_GET['to']??0),'suggestedQty'=>(float)($_GET['qty']??0),'lockedFrom'=>$lockedFrom]); }
    public function transfer(): void { $this->guard(); $this->csrf(); $from=(int)$_POST['from_location_id']; (new StockShiftService($this->db))->assertCurrentLocation($from); (new InventoryService($this->db))->transfer((int)$_POST['product_id'],$from,(int)$_POST['to_location_id'],(float)$_POST['qty'],trim((string)($_POST['note'] ?? '')) ?: null); flash('success','Stock moved.'); redirect(url('/stock')); }
    public function adjust(): void { $this->guard(); $this->csrf(); $product=(int)$_POST['product_id']; $loc=(int)$_POST['location_id']; (new StockShiftService($this->db))->assertCurrentLocation($loc); $delta=(float)$_POST['qty_delta']; if(abs($delta)<.001) throw new \RuntimeException('Enter a stock change.'); (new InventoryService($this->db))->change($product,$loc,$delta,'adjustment','manual',null,trim((string)($_POST['note'] ?? '')) ?: 'Fix Stock'); audit('fix_stock','product',$product,['delta'=>$delta,'location'=>$loc]); flash('success','Stock updated.'); redirect(url('/stock?location='.$loc)); }
    public function countForm(): void { $this->guard(); $locations=$this->db->rows('SELECT * FROM stock_locations WHERE is_active=1 ORDER BY name'); $loc=(int)($_GET['location'] ?? ($locations[0]['id'] ?? 0)); if((current_user()['role']??'')==='storekeeper'){ $forced=(new StockShiftService($this->db))->currentLocationForStorekeeper(); if($forced!==null){$loc=(int)$forced; $locations=array_values(array_filter($locations,fn($x)=>(int)$x['id']===$loc));} } $pid=(int)($_GET['product']??0); $params=[$loc]; $filter=''; if($pid>0){$filter=' AND p.id=?';$params[]=$pid;} $items=$this->db->rows('SELECT p.id,p.name,p.unit,COALESCE(ps.qty,0) expected FROM products p LEFT JOIN product_stock ps ON ps.product_id=p.id AND ps.location_id=? WHERE p.is_active=1 AND p.track_stock=1'.$filter.' ORDER BY p.name',$params); render('stock/count',['title'=>'Count Stock','locations'=>$locations,'location'=>$loc,'items'=>$items,'selectedProduct'=>$pid]); }
    public function count(): void { $this->guard(); $this->csrf(); $loc=(int)$_POST['location_id']; (new StockShiftService($this->db))->assertCurrentLocation($loc); $counts=$_POST['counted'] ?? []; $inv=new InventoryService($this->db); $this->db->begin(); try{ foreach($counts as $pid=>$val){ if($val==='') continue; $pid=(int)$pid; $expected=$inv->stock($pid,$loc); $counted=max(0,(float)$val); $diff=$counted-$expected; $cid=$this->db->insert('stock_counts',['location_id'=>$loc,'product_id'=>$pid,'expected_qty'=>$expected,'counted_qty'=>$counted,'difference_qty'=>$diff,'note'=>trim((string)($_POST['note'] ?? '')) ?: null,'counted_by'=>Auth::id()]); if(abs($diff)>.0001) $inv->change($pid,$loc,$diff,'count','stock_count',$cid,'Physical count'); } $this->db->commit(); } catch(\Throwable $e){$this->db->rollback();throw $e;} flash('success','Stock count completed.'); redirect(url('/stock?location='.$loc)); }
    public function lossForm(): void { $this->guard(); $locSql='SELECT * FROM stock_locations WHERE is_active=1';$params=[];if((current_user()['role']??'')==='storekeeper'){ $forced=(new StockShiftService($this->db))->currentLocationForStorekeeper(); if($forced!==null){$locSql.=' AND id=?';$params[]=$forced;} }$locSql.=' ORDER BY name'; render('stock/loss',['title'=>'Wastage / Breakage','locations'=>$this->db->rows($locSql,$params),'products'=>$this->db->rows('SELECT id,name,unit FROM products WHERE is_active=1 AND track_stock=1 ORDER BY name'),'losses'=>$this->db->rows('SELECT w.*,p.name product_name,l.name location_name,u.name user_name FROM wastage w JOIN products p ON p.id=w.product_id JOIN stock_locations l ON l.id=w.location_id JOIN users u ON u.id=w.created_by ORDER BY w.id DESC LIMIT 30')]); }
    public function loss(): void { $this->guard(); $this->csrf(); $type=in_array($_POST['loss_type'] ?? '',['wastage','breakage','complimentary'],true)?$_POST['loss_type']:'wastage'; $pid=(int)$_POST['product_id']; $loc=(int)$_POST['location_id']; (new StockShiftService($this->db))->assertCurrentLocation($loc); $qty=max(.001,(float)($_POST['qty'] ?? 0)); $id=$this->db->insert('wastage',['product_id'=>$pid,'location_id'=>$loc,'qty'=>$qty,'loss_type'=>$type,'reason'=>trim((string)($_POST['reason'] ?? '')) ?: null,'created_by'=>Auth::id()]); (new InventoryService($this->db))->change($pid,$loc,-$qty,$type,'wastage',$id,trim((string)($_POST['reason'] ?? '')) ?: null); audit('record_'.$type,'wastage',$id); flash('success',ucfirst($type).' recorded.'); redirect(url('/stock/loss')); }

    public function locations(): void
    {
        $this->guard(); render('stock/locations',['title'=>'Stock Places','locations'=>$this->db->rows('SELECT * FROM stock_locations ORDER BY is_default DESC,is_active DESC,name')]);
    }
    public function saveLocation(): void
    {
        $this->requireRole('admin','manager','storekeeper'); $this->csrf(); $name=trim((string)($_POST['name']??'')); if($name==='') throw new \RuntimeException('Stock place name is required.');
        $type=in_array($_POST['location_type']??'', ['warehouse','store','bar','kitchen','shop'],true)?$_POST['location_type']:'store'; $default=isset($_POST['is_default'])?1:0; if($default)$this->db->query('UPDATE stock_locations SET is_default=0');
        $id=$this->db->insert('stock_locations',['name'=>$name,'location_type'=>$type,'is_default'=>$default,'is_active'=>1]); audit('add_stock_location','stock_location',$id); flash('success','Stock place added.'); redirect(url('/stock/locations'));
    }
}
