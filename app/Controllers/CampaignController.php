<?php
namespace SmartPOS\Controllers;

use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;

final class CampaignController extends Controller
{
    private function guard(): void { $this->requireRole('admin','manager','customer_care'); }
    public function index(): void { $this->guard(); render('campaigns/index',['title'=>'Campaigns','campaigns'=>$this->db->rows('SELECT c.*,u.name user_name FROM campaigns c JOIN users u ON u.id=c.created_by ORDER BY c.id DESC')]); }
    public function save(): void
    {
        $this->guard(); $this->csrf(); $name=trim((string)($_POST['name']??'')); $message=trim((string)($_POST['message']??'')); if($name===''||$message==='') throw new \RuntimeException('Campaign name and message are required.');
        $aud=in_array($_POST['audience']??'', ['all','inactive','loyal','birthday'],true)?$_POST['audience']:'all';
        $id=$this->db->insert('campaigns',['name'=>$name,'audience'=>$aud,'message'=>$message,'start_date'=>($_POST['start_date']??'')?:date('Y-m-d'),'end_date'=>($_POST['end_date']??'')?:null,'status'=>'draft','created_by'=>Auth::id()]);
        audit('create_campaign','campaign',$id); flash('success','Campaign saved as draft.'); redirect(url('/campaigns'));
    }
    public function launch(): void
    {
        $this->guard(); $this->csrf(); $id=(int)($_POST['id']??0); $campaign=$this->db->row("SELECT * FROM campaigns WHERE id=? AND status IN ('draft','active')",[$id]); if(!$campaign) throw new \RuntimeException('Campaign is not available.');
        $where='is_active=1';
        if($campaign['audience']==='inactive') $where.=" AND last_visit_at IS NOT NULL AND last_visit_at<DATE_SUB(NOW(),INTERVAL 30 DAY)";
        elseif($campaign['audience']==='loyal') $where.=' AND loyalty_points>=10';
        elseif($campaign['audience']==='birthday') $where.=" AND birthday IS NOT NULL AND DATE_FORMAT(birthday,'%m-%d')=DATE_FORMAT(CURDATE(),'%m-%d')";
        $customers=$this->db->rows("SELECT id FROM customers WHERE {$where} ORDER BY id LIMIT 1000");
        $this->db->begin(); try {
            $this->db->query("UPDATE campaigns SET status='active' WHERE id=?",[$id]);
            foreach($customers as $c){
                $exists=$this->db->value("SELECT id FROM customer_care_tasks WHERE customer_id=? AND task_type='campaign' AND title=? AND status='open' LIMIT 1",[(int)$c['id'],$campaign['name']]);
                if(!$exists) $this->db->insert('customer_care_tasks',['customer_id'=>(int)$c['id'],'task_type'=>'campaign','title'=>$campaign['name'],'details'=>$campaign['message'],'due_date'=>date('Y-m-d'),'status'=>'open','created_by'=>Auth::id()]);
            }
            $this->db->commit();
        } catch(\Throwable $e){$this->db->rollback();throw $e;}
        audit('launch_campaign','campaign',$id,['customers'=>count($customers)]); flash('success','Campaign created '.count($customers).' customer-care action(s).'); redirect(url('/campaigns'));
    }
    public function complete(): void { $this->guard(); $this->csrf(); $id=(int)($_POST['id']??0); $this->db->query("UPDATE campaigns SET status='completed' WHERE id=?",[$id]); audit('complete_campaign','campaign',$id); redirect(url('/campaigns')); }
}
