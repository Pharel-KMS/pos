<?php
namespace SmartPOS\Controllers;
use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;
final class WebsiteMessageController extends Controller
{
    private function guard(): void{$this->requireRole('admin','manager','customer_care');}
    public function index(): void{$this->guard();$messages=$this->db->rows("SELECT wm.*,c.name customer_name FROM website_messages wm LEFT JOIN customers c ON c.id=wm.customer_id ORDER BY FIELD(wm.status,'new','read','resolved'),wm.id DESC LIMIT 300");render('website_messages/index',['title'=>'Website Messages','messages'=>$messages]);}
    public function show(string $id): void{$this->guard();$m=$this->db->row('SELECT wm.*,c.name customer_name FROM website_messages wm LEFT JOIN customers c ON c.id=wm.customer_id WHERE wm.id=?',[(int)$id]);if(!$m)throw new \RuntimeException('Message not found.');if($m['status']==='new')$this->db->query("UPDATE website_messages SET status='read' WHERE id=?",[(int)$id]);render('website_messages/show',['title'=>'Website Message','message'=>$m]);}
    public function resolve(string $id): void{$this->guard();$this->csrf();$this->db->update('website_messages',['status'=>'resolved','handled_by'=>Auth::id(),'handled_at'=>date('Y-m-d H:i:s')],'id=:id',['id'=>(int)$id]);flash('success','Website message marked resolved.');redirect(url('/website-messages/'.$id));}
}
