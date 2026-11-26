<?php
namespace SmartPOS\Controllers;

use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;

final class WhatsAppBroadcastController extends Controller
{
    private function guard(): void { $this->requireRole('admin','manager','customer_care'); }

    public function index(): void
    {
        $this->guard();
        $broadcasts=$this->db->rows("SELECT wb.*,u.name created_by_name,
            (SELECT COUNT(*) FROM whatsapp_broadcast_recipients r WHERE r.broadcast_id=wb.id) recipient_count,
            (SELECT COUNT(*) FROM whatsapp_broadcast_recipients r WHERE r.broadcast_id=wb.id AND r.status='sent') sent_count
            FROM whatsapp_broadcasts wb JOIN users u ON u.id=wb.created_by ORDER BY wb.id DESC LIMIT 100");
        $customers=$this->db->rows("SELECT id,name,phone,town,quarter FROM customers WHERE is_active=1 AND phone IS NOT NULL AND phone<>'' ORDER BY name LIMIT 500");
        $towns=$this->db->rows("SELECT DISTINCT town FROM customers WHERE is_active=1 AND town IS NOT NULL AND town<>'' ORDER BY town");
        $quarters=$this->db->rows("SELECT DISTINCT quarter FROM customers WHERE is_active=1 AND quarter IS NOT NULL AND quarter<>'' ORDER BY quarter");
        render('whatsapp/index',['title'=>'WhatsApp Broadcast','broadcasts'=>$broadcasts,'customers'=>$customers,'towns'=>$towns,'quarters'=>$quarters]);
    }

    public function create(): void
    {
        $this->guard(); $this->csrf();
        $name=trim((string)($_POST['name']??'')); $message=trim((string)($_POST['message']??''));
        if($name===''||$message==='') throw new \RuntimeException('Broadcast name and message are required.');
        $audience=in_array($_POST['audience']??'', ['all','town','quarter','selected'],true)?(string)$_POST['audience']:'all';
        $town=trim((string)($_POST['town']??'')); $quarter=trim((string)($_POST['quarter']??''));
        $selected=array_values(array_unique(array_filter(array_map('intval',$_POST['customer_ids']??[]),fn($x)=>$x>0)));
        if($audience==='town' && $town==='') throw new \RuntimeException('Choose or enter a town.');
        if($audience==='quarter' && $quarter==='') throw new \RuntimeException('Choose or enter a quarter.');
        if($audience==='selected' && !$selected) throw new \RuntimeException('Select at least one customer.');

        $where="c.is_active=1 AND c.phone IS NOT NULL AND c.phone<>''"; $params=[];
        if($audience==='town'){ $where.=' AND c.town=?'; $params[]=$town; }
        elseif($audience==='quarter'){ $where.=' AND c.quarter=?'; $params[]=$quarter; }
        elseif($audience==='selected'){
            $marks=implode(',',array_fill(0,count($selected),'?')); $where.=" AND c.id IN ({$marks})"; $params=$selected;
        }
        $customers=$this->db->rows("SELECT c.id,c.name,c.phone,c.town,c.quarter FROM customers c WHERE {$where} ORDER BY c.name",$params);
        $recipients=[];
        foreach($customers as $c){ $normalized=normalize_whatsapp_phone($c['phone']??null); if($normalized)$recipients[]=[(int)$c['id'],$normalized]; }
        if(!$recipients) throw new \RuntimeException('No customers with valid WhatsApp phone numbers match this broadcast.');

        $this->db->begin();
        try{
            $id=$this->db->insert('whatsapp_broadcasts',[
                'broadcast_code'=>code('WA'),'name'=>$name,'message'=>$message,'audience'=>$audience,
                'town'=>$town?:null,'quarter'=>$quarter?:null,'status'=>'active','created_by'=>Auth::id()
            ]);
            foreach($recipients as [$customerId,$phone]) $this->db->insert('whatsapp_broadcast_recipients',['broadcast_id'=>$id,'customer_id'=>$customerId,'phone_normalized'=>$phone,'status'=>'pending']);
            $this->db->commit();
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
        audit('create_whatsapp_broadcast','whatsapp_broadcast',$id,['recipients'=>count($recipients)]);
        flash('success','WhatsApp broadcast prepared for '.count($recipients).' customer(s).');
        redirect(url('/whatsapp-broadcasts/'.$id));
    }

    public function show(string $id): void
    {
        $this->guard(); $broadcast=$this->db->row("SELECT wb.*,u.name created_by_name FROM whatsapp_broadcasts wb JOIN users u ON u.id=wb.created_by WHERE wb.id=?",[(int)$id]);
        if(!$broadcast) throw new \RuntimeException('WhatsApp broadcast not found.');
        $recipients=$this->db->rows("SELECT r.*,c.name customer_name,c.phone,c.town,c.quarter FROM whatsapp_broadcast_recipients r JOIN customers c ON c.id=r.customer_id WHERE r.broadcast_id=? ORDER BY FIELD(r.status,'pending','opened','sent','skipped'),r.id",[(int)$id]);
        $counts=['pending'=>0,'opened'=>0,'sent'=>0,'skipped'=>0]; foreach($recipients as $r){$counts[$r['status']]++;}
        render('whatsapp/show',['title'=>$broadcast['name'],'broadcast'=>$broadcast,'recipients'=>$recipients,'counts'=>$counts]);
    }

    public function open(string $id,string $recipientId): void
    {
        $this->guard();
        $row=$this->db->row("SELECT r.*,c.name customer_name,c.town,c.quarter,wb.message FROM whatsapp_broadcast_recipients r JOIN whatsapp_broadcasts wb ON wb.id=r.broadcast_id JOIN customers c ON c.id=r.customer_id WHERE r.id=? AND r.broadcast_id=?",[(int)$recipientId,(int)$id]);
        if(!$row) throw new \RuntimeException('Broadcast recipient not found.');
        $message=strtr((string)$row['message'],[
            '{name}'=>(string)$row['customer_name'],'{business}'=>(string)setting('business_name','Smart POS'),
            '{town}'=>(string)($row['town']??''),'{quarter}'=>(string)($row['quarter']??'')
        ]);
        $link=whatsapp_link((string)$row['phone_normalized'],$message); if(!$link) throw new \RuntimeException('This customer does not have a valid WhatsApp phone number.');
        if($row['status']==='pending') $this->db->query("UPDATE whatsapp_broadcast_recipients SET status='opened',opened_at=NOW() WHERE id=?",[(int)$recipientId]);
        header('Location: '.$link); exit;
    }

    public function recipientStatus(string $id): void
    {
        $this->guard(); $this->csrf(); $recipientId=(int)($_POST['recipient_id']??0); $status=(string)($_POST['status']??'');
        if(!in_array($status,['sent','skipped','pending'],true)) throw new \RuntimeException('Choose a valid broadcast status.');
        $exists=$this->db->value('SELECT id FROM whatsapp_broadcast_recipients WHERE id=? AND broadcast_id=?',[$recipientId,(int)$id]); if(!$exists) throw new \RuntimeException('Broadcast recipient not found.');
        if($status==='sent') $this->db->query("UPDATE whatsapp_broadcast_recipients SET status='sent',sent_at=NOW() WHERE id=?",[$recipientId]);
        elseif($status==='skipped') $this->db->query("UPDATE whatsapp_broadcast_recipients SET status='skipped' WHERE id=?",[$recipientId]);
        else $this->db->query("UPDATE whatsapp_broadcast_recipients SET status='pending',opened_at=NULL,sent_at=NULL WHERE id=?",[$recipientId]);
        redirect(url('/whatsapp-broadcasts/'.(int)$id));
    }

    public function complete(string $id): void
    {
        $this->guard(); $this->csrf();
        $this->db->query("UPDATE whatsapp_broadcasts SET status='completed',completed_at=NOW() WHERE id=?",[(int)$id]);
        audit('complete_whatsapp_broadcast','whatsapp_broadcast',(int)$id); flash('success','WhatsApp broadcast marked complete.'); redirect(url('/whatsapp-broadcasts/'.(int)$id));
    }
}
