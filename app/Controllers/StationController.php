<?php
namespace SmartPOS\Controllers;

use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;
use SmartPOS\Services\InventoryService;

final class StationController extends Controller
{
    private function guard(string $station): void
    {
        $roles=['admin','manager'];
        $roles[] = $station==='bar' ? 'bartender' : ($station==='kitchen' ? 'chef' : 'hookah');
        $this->requireRole(...$roles);
    }
    private function valid(string $station): string
    {
        if(!in_array($station,['bar','kitchen','hookah'],true)) throw new \RuntimeException('Preparation station not found.');
        return $station;
    }
    public function index(string $station): void
    {
        $station=$this->valid($station); $this->guard($station);
        $status=trim((string)($_GET['status'] ?? 'waiting'));
        $where=$status==='preparing' ? "oi.status='preparing'" : ($status==='ready' ? "oi.status='ready'" : "oi.status='pending'");
        $items=$this->db->rows("SELECT oi.*,o.order_code,o.order_type,o.created_at order_created,t.name table_name,u.name waiter_name,TIMESTAMPDIFF(MINUTE,COALESCE(oi.sent_at,o.created_at),NOW()) wait_min FROM order_items oi JOIN orders o ON o.id=oi.order_id LEFT JOIN pos_tables t ON t.id=o.table_id LEFT JOIN users u ON u.id=o.waiter_id WHERE oi.destination=? AND {$where} AND o.status!='cancelled' ORDER BY COALESCE(oi.sent_at,o.created_at),oi.id",[$station]);
        render('station/index',['title'=>ucfirst($station),'station'=>$station,'items'=>$items,'status'=>$status]);
    }
    public function start(): void
    {
        $this->csrf(); $id=(int)($_POST['item_id'] ?? 0);
        $item=$this->db->row('SELECT * FROM order_items WHERE id=?',[$id]); if(!$item) throw new \RuntimeException('Order item not found.');
        $station=$this->valid($item['destination']); $this->guard($station);
        $this->db->query("UPDATE order_items SET status='preparing',started_at=NOW(),prepared_by=? WHERE id=? AND status='pending'",[Auth::id(),$id]);
        $this->db->query("UPDATE orders SET status='preparing' WHERE id=? AND status IN ('open','sent')",[$item['order_id']]);
        redirect(url('/station/'.$station.'?status=preparing'));
    }
    public function ready(): void
    {
        $this->csrf(); $id=(int)($_POST['item_id'] ?? 0);
        $item=$this->db->row('SELECT * FROM order_items WHERE id=?',[$id]); if(!$item) throw new \RuntimeException('Order item not found.');
        $station=$this->valid($item['destination']); $this->guard($station);
        if(!in_array($item['status'],['pending','preparing'],true)) { redirect(url('/station/'.$station)); }
        $this->db->begin();
        try {
            $this->db->query("UPDATE order_items SET status='ready',ready_at=NOW(),prepared_by=? WHERE id=?",[Auth::id(),$id]);
            $web=$this->db->row("SELECT wo.id website_order_id,woi.id website_item_id,woi.stock_location_id FROM website_orders wo JOIN website_order_items woi ON woi.website_order_id=wo.id WHERE wo.channel='hospitality' AND wo.hospitality_order_id=? AND woi.order_item_id=? LIMIT 1",[(int)$item['order_id'],$id]);
            $loc = (int)($web['stock_location_id'] ?? ($station==='bar' ? location_by_type('bar') : ($station==='kitchen' ? location_by_type('kitchen') : location_by_type('bar'))));
            (new InventoryService($this->db))->consumeProduct((int)$item['product_id'],(float)$item['qty'],$loc,'order',(int)$item['order_id'],null,$web?(int)$web['website_order_id']:null);
            if($web)$this->db->query('UPDATE website_order_items SET reservation_active=0 WHERE id=?',[(int)$web['website_item_id']]);
            $pending=(int)($this->db->value("SELECT COUNT(*) FROM order_items WHERE order_id=? AND status IN ('pending','preparing','draft')",[$item['order_id']]) ?? 0);
            if($pending===0) $this->db->query("UPDATE orders SET status='ready' WHERE id=? AND status NOT IN ('waiting_payment','paid','cancelled')",[$item['order_id']]);
            $this->db->commit(); audit('item_ready','order_item',$id,['station'=>$station]);
        } catch(\Throwable $e){ $this->db->rollback(); throw $e; }
        flash('success','Ready. The waiter can pick it up.'); redirect(url('/station/'.$station));
    }
}
