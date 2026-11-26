<?php
namespace SmartPOS\Controllers;

use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;
use SmartPOS\Services\StockShiftService;

final class StorekeeperController extends Controller
{
    private function guard(): void { $this->requireRole('storekeeper'); }
    public function index(): void
    {
        $this->guard(); $svc=new StockShiftService($this->db); $shift=$svc->openForUser((int)Auth::id());
        if(setting('require_stock_shift','1')==='1' && !$shift){ flash('warning','Welcome. Open your stock shift to begin store work.'); redirect(url('/storekeeper/shift')); }
        $loc=(int)($shift['location_id']??0);
        $low=$loc?(int)($this->db->value("SELECT COUNT(*) FROM products p LEFT JOIN product_stock ps ON ps.product_id=p.id AND ps.location_id=? WHERE p.is_active=1 AND p.track_stock=1 AND COALESCE(ps.qty,0)>0 AND COALESCE(ps.qty,0)<=p.low_stock_threshold",[$loc])??0):0;
        $out=$loc?(int)($this->db->value("SELECT COUNT(*) FROM products p LEFT JOIN product_stock ps ON ps.product_id=p.id AND ps.location_id=? WHERE p.is_active=1 AND p.track_stock=1 AND COALESCE(ps.qty,0)<=0",[$loc])??0):0;
        $recent=$loc?$this->db->rows("SELECT sm.*,p.name product_name,p.unit,u.name user_name FROM stock_movements sm JOIN products p ON p.id=sm.product_id LEFT JOIN users u ON u.id=sm.user_id WHERE sm.location_id=? ORDER BY sm.id DESC LIMIT 12",[$loc]):[];
        render('storekeeper/home',['title'=>'Store Work','shift'=>$shift,'low'=>$low,'out'=>$out,'recent'=>$recent]);
    }
    public function shift(): void
    {
        $this->guard(); $svc=new StockShiftService($this->db); $open=$svc->openForUser((int)Auth::id());
        $last=$this->db->row("SELECT ss.*,l.name location_name FROM stock_shifts ss JOIN stock_locations l ON l.id=ss.location_id WHERE ss.user_id=? ORDER BY ss.id DESC LIMIT 1",[Auth::id()]);
        $locations=$this->db->rows('SELECT * FROM stock_locations WHERE is_active=1 ORDER BY is_default DESC,name');
        render('storekeeper/shift',['title'=>'My Stock Shift','shift'=>$open,'lastShift'=>$last,'locations'=>$locations]);
    }
    public function startShift(): void
    {
        $this->guard(); $this->csrf(); $loc=(int)($_POST['location_id']??0); $note=trim((string)($_POST['note']??''))?:null;
        $shift=(new StockShiftService($this->db))->start((int)Auth::id(),$loc,$note); audit('open_stock_shift','stock_shift',(int)$shift['id'],['location_id'=>$loc]); flash('success','Stock shift opened for '.$shift['location_name'].'.'); redirect(url('/storekeeper'));
    }
    public function closeForm(): void
    {
        $this->guard(); $svc=new StockShiftService($this->db); $shift=$svc->openForUser((int)Auth::id()); if(!$shift) throw new \RuntimeException('You do not have an open stock shift.');
        render('storekeeper/close',['title'=>'Close Stock Shift','shift'=>$shift,'items'=>$svc->closeRows($shift)]);
    }
    public function closeShift(): void
    {
        $this->guard(); $this->csrf(); $svc=new StockShiftService($this->db); $shift=$svc->openForUser((int)Auth::id()); if(!$shift) throw new \RuntimeException('You do not have an open stock shift.');
        $svc->close((int)$shift['id'],(int)Auth::id(),is_array($_POST['counted']??null)?$_POST['counted']:[],trim((string)($_POST['note']??''))?:null); audit('close_stock_shift','stock_shift',(int)$shift['id']); flash('success','Physical stock counts submitted. Management can now reconcile the stock shift.'); redirect(url('/storekeeper/history'));
    }
    public function history(): void
    {
        $this->guard(); $rows=$this->db->rows("SELECT ss.*,l.name location_name,r.name reconciled_by_name FROM stock_shifts ss JOIN stock_locations l ON l.id=ss.location_id LEFT JOIN users r ON r.id=ss.reconciled_by WHERE ss.user_id=? ORDER BY ss.id DESC LIMIT 100",[Auth::id()]);
        render('storekeeper/history',['title'=>'My Stock Reconciliations','rows'=>$rows]);
    }
}
