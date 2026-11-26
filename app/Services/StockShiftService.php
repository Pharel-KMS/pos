<?php
namespace SmartPOS\Services;

use SmartPOS\Core\Auth;
use SmartPOS\Core\Database;

final class StockShiftService
{
    public function __construct(private ?Database $db = null) { $this->db ??= Database::instance(); }

    public function openForUser(int $userId): ?array
    {
        return $this->db->row("SELECT ss.*,l.name location_name FROM stock_shifts ss JOIN stock_locations l ON l.id=ss.location_id WHERE ss.user_id=? AND ss.status='open' ORDER BY ss.id DESC LIMIT 1",[$userId]);
    }

    public function ensureOpenForCurrentStorekeeper(): ?array
    {
        $u=current_user();
        if(($u['role']??'')!=='storekeeper' || setting('require_stock_shift','1')!=='1') return null;
        $shift=$this->openForUser((int)($u['id']??0));
        if(!$shift) throw new \RuntimeException('Open your stock shift before receiving, moving, counting or adjusting stock.');
        return $shift;
    }

    public function currentLocationForStorekeeper(): ?int
    {
        $u=current_user(); if(($u['role']??'')!=='storekeeper') return null;
        $shift=$this->openForUser((int)($u['id']??0));
        if(!$shift && setting('require_stock_shift','1')==='1') throw new \RuntimeException('Open your stock shift before receiving, moving, counting or adjusting stock.');
        return $shift ? (int)$shift['location_id'] : null;
    }

    public function assertCurrentLocation(int $locationId): void
    {
        $expected=$this->currentLocationForStorekeeper();
        if($expected!==null && $locationId!==$expected) throw new \RuntimeException('This stock shift is assigned to a different stock place. Close it before working in another location.');
    }

    public function start(int $userId,int $locationId,?string $note=null): array
    {
        if($this->openForUser($userId)) throw new \RuntimeException('You already have an open stock shift. Close it before starting another one.');
        $loc=$this->db->row('SELECT * FROM stock_locations WHERE id=? AND is_active=1',[$locationId]);
        if(!$loc) throw new \RuntimeException('Choose an active stock place.');
        $busy=$this->db->row("SELECT ss.stock_shift_code,u.name user_name FROM stock_shifts ss JOIN users u ON u.id=ss.user_id WHERE ss.location_id=? AND ss.status='open' LIMIT 1",[$locationId]);
        if($busy) throw new \RuntimeException($loc['name'].' already has an open stock shift ('.$busy['stock_shift_code'].' · '.$busy['user_name'].'). Close it before opening another one.');
        $openingMovement=(int)($this->db->value('SELECT COALESCE(MAX(id),0) FROM stock_movements WHERE location_id=?',[$locationId])??0);
        $this->db->begin();
        try{
            $id=$this->db->insert('stock_shifts',[
                'stock_shift_code'=>code('STK'), 'user_id'=>$userId,'location_id'=>$locationId,
                'opening_movement_id'=>$openingMovement,'status'=>'open','note'=>$note
            ]);
            $rows=$this->db->rows('SELECT p.id product_id,COALESCE(ps.qty,0) qty FROM products p LEFT JOIN product_stock ps ON ps.product_id=p.id AND ps.location_id=? WHERE p.is_active=1 AND p.track_stock=1 ORDER BY p.id',[$locationId]);
            foreach($rows as $r) $this->db->insert('stock_shift_openings',['stock_shift_id'=>$id,'product_id'=>(int)$r['product_id'],'opening_qty'=>(float)$r['qty']]);
            $this->db->commit();
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
        return $this->db->row("SELECT ss.*,l.name location_name FROM stock_shifts ss JOIN stock_locations l ON l.id=ss.location_id WHERE ss.id=?",[$id])??[];
    }

    public function closeRows(array $shift): array
    {
        return $this->db->rows("SELECT p.id,p.name,p.unit,p.image_path FROM products p LEFT JOIN stock_shift_openings o ON o.product_id=p.id AND o.stock_shift_id=? WHERE p.is_active=1 AND p.track_stock=1 ORDER BY p.name",[(int)$shift['id']]);
    }

    public function close(int $shiftId,int $userId,array $counts,?string $note=null): void
    {
        $shift=$this->db->row("SELECT * FROM stock_shifts WHERE id=? AND user_id=? AND status='open'",[$shiftId,$userId]);
        if(!$shift) throw new \RuntimeException('Open stock shift not found.');
        $products=$this->db->rows('SELECT id,name FROM products WHERE is_active=1 AND track_stock=1 ORDER BY name');
        if($products){
            foreach($products as $p){
                $key=(string)$p['id'];
                if(!array_key_exists($key,$counts) || trim((string)$counts[$key])==='') throw new \RuntimeException('Enter the physical closing count for '.$p['name'].'.');
                if((float)$counts[$key] < 0) throw new \RuntimeException('Physical stock count cannot be negative.');
            }
        }
        $closingMovement=(int)($this->db->value('SELECT COALESCE(MAX(id),0) FROM stock_movements WHERE location_id=?',[(int)$shift['location_id']])??0);
        $this->db->begin();
        try{
            $this->db->query('DELETE FROM stock_shift_counts WHERE stock_shift_id=?',[$shiftId]);
            foreach($products as $p) $this->db->insert('stock_shift_counts',['stock_shift_id'=>$shiftId,'product_id'=>(int)$p['id'],'counted_qty'=>max(0,(float)$counts[(string)$p['id']])]);
            $existing=trim((string)($shift['note']??''));
            $closeNote=trim((string)$note); $combined=trim($existing.($existing!==''&&$closeNote!==''?"\n":'').$closeNote);
            $this->db->update('stock_shifts',['closing_movement_id'=>$closingMovement,'status'=>'closed','note'=>$combined?:null,'closed_at'=>date('Y-m-d H:i:s')],'id=:id',['id'=>$shiftId]);
            $this->db->commit();
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
    }

    public function get(int $id): ?array
    {
        return $this->db->row("SELECT ss.*,u.name user_name,l.name location_name,r.name reconciled_by_name FROM stock_shifts ss JOIN users u ON u.id=ss.user_id JOIN stock_locations l ON l.id=ss.location_id LEFT JOIN users r ON r.id=ss.reconciled_by WHERE ss.id=?",[$id]);
    }

    public function rows(array $shift): array
    {
        $sid=(int)$shift['id']; $loc=(int)$shift['location_id']; $openMovement=(int)($shift['opening_movement_id']??0); $closeMovement=(int)($shift['closing_movement_id']??0);
        if($closeMovement<=0) $closeMovement=(int)($this->db->value('SELECT COALESCE(MAX(id),0) FROM stock_movements WHERE location_id=?',[$loc])??0);
        $open=[]; foreach($this->db->rows('SELECT product_id,opening_qty FROM stock_shift_openings WHERE stock_shift_id=?',[$sid]) as $r)$open[(int)$r['product_id']]=(float)$r['opening_qty'];
        $counts=[]; foreach($this->db->rows('SELECT product_id,counted_qty FROM stock_shift_counts WHERE stock_shift_id=?',[$sid]) as $r)$counts[(int)$r['product_id']]=(float)$r['counted_qty'];
        $moves=[];
        foreach($this->db->rows("SELECT product_id,movement_type,COALESCE(SUM(quantity),0) qty FROM stock_movements WHERE location_id=? AND id>? AND id<=? GROUP BY product_id,movement_type",[$loc,$openMovement,$closeMovement]) as $r){$pid=(int)$r['product_id'];$moves[$pid][(string)$r['movement_type']]=(float)$r['qty'];}
        $ids=array_unique(array_merge(array_keys($open),array_keys($counts),array_keys($moves)));
        if(!$ids) return [];
        $ph=implode(',',array_fill(0,count($ids),'?'));
        $products=[]; foreach($this->db->rows("SELECT id,name,unit,cost_price,image_path FROM products WHERE id IN ({$ph}) ORDER BY name",array_values($ids)) as $p)$products[(int)$p['id']]=$p;
        $out=[];
        foreach($products as $pid=>$p){
            $m=$moves[$pid]??[]; $opening=(float)($open[$pid]??0); $movementTotal=array_sum($m); $expected=$opening+$movementTotal; $counted=array_key_exists($pid,$counts)?$counts[$pid]:null; $difference=$counted===null?null:$counted-$expected; $cost=(float)$p['cost_price'];
            $out[]=[
                'product_id'=>$pid,'product_name'=>$p['name'],'unit'=>$p['unit'],'cost_price'=>$cost,'image_path'=>$p['image_path'],
                'opening'=>$opening,'received'=>(float)($m['purchase']??0),'transfer_in'=>(float)($m['transfer_in']??0),
                'returns'=>(float)($m['return']??0),'sold_used'=>max(0,-(float)($m['sale']??0)),'transfer_out'=>max(0,-(float)($m['transfer_out']??0)),
                'losses'=>max(0,-((float)($m['wastage']??0)+(float)($m['breakage']??0)+(float)($m['complimentary']??0))),
                'adjustments'=>(float)($m['adjustment']??0)+(float)($m['count']??0)+(float)($m['opening']??0),
                'expected'=>$expected,'counted'=>$counted,'difference'=>$difference,'variance_value'=>$difference===null?null:$difference*$cost
            ];
        }
        return $out;
    }

    public function summary(array $rows): array
    {
        $shortageLines=0;$overageLines=0;$balancedLines=0;$shortageValue=0.0;$overageValue=0.0;$netValue=0.0;
        foreach($rows as $r){if($r['difference']===null)continue;$d=(float)$r['difference'];$v=(float)$r['variance_value'];if(abs($d)<.0001)$balancedLines++;elseif($d<0){$shortageLines++;$shortageValue+=abs($v);}else{$overageLines++;$overageValue+=abs($v);} $netValue+=$v;}
        $suggested=($shortageLines===0&&$overageLines===0)?'balanced':($netValue<-.009?'shortage':($netValue>.009?'overage':($shortageLines>=$overageLines?'shortage':'overage')));
        return compact('shortageLines','overageLines','balancedLines','shortageValue','overageValue','netValue','suggested');
    }

    public function reconcile(int $id,string $result,?string $reason,?string $note): array
    {
        $shift=$this->get($id); if(!$shift || $shift['status']!=='closed') throw new \RuntimeException($shift && $shift['status']==='reconciled' ? 'This stock shift has already been reconciled.' : 'Close the stock shift before reconciliation.');
        $rows=$this->rows($shift); $summary=$this->summary($rows); $result=strtolower($result);
        if(!in_array($result,['balanced','shortage','overage'],true))$result=$summary['suggested'];
        $reason=trim((string)$reason); if($result!=='balanced'&&$reason==='') throw new \RuntimeException('Enter the reason or explanation for the '.$result.' before completing stock reconciliation.');
        $this->db->begin();
        try{
            $inv=new InventoryService($this->db);
            foreach($rows as $r){ $diff=$r['difference']; if($diff!==null && abs((float)$diff)>.0001) $inv->change((int)$r['product_id'],(int)$shift['location_id'],(float)$diff,'adjustment','stock_shift',$id,'Approved stock reconciliation adjustment'); }
            $this->db->update('stock_shifts',['status'=>'reconciled','reconciliation_result'=>$result,'variance_reason'=>$reason?:null,'reconciliation_note'=>trim((string)$note)?:null,'reconciled_by'=>Auth::id(),'reconciled_at'=>date('Y-m-d H:i:s')],'id=:id',['id'=>$id]);
            $this->db->commit();
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
        return ['result'=>$result,'summary'=>$summary];
    }
}
