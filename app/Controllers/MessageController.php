<?php
namespace SmartPOS\Controllers;
use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;

final class MessageController extends Controller
{
    public function index(): void
    {
        $this->requireLogin(); $uid=(int)Auth::id(); $users=$this->db->rows('SELECT id,name,role FROM users WHERE is_active=1 AND id<>? ORDER BY name',[$uid]);
        $threads=$this->db->rows("SELECT x.other_id,u.name,u.role,x.last_at,x.unread FROM (SELECT CASE WHEN sender_id=? THEN recipient_id ELSE sender_id END other_id,MAX(created_at) last_at,SUM(CASE WHEN recipient_id=? AND read_at IS NULL THEN 1 ELSE 0 END) unread FROM messages WHERE sender_id=? OR recipient_id=? GROUP BY other_id) x JOIN users u ON u.id=x.other_id ORDER BY x.last_at DESC",[$uid,$uid,$uid,$uid]);
        render('messages/index',['title'=>'Messages','users'=>$users,'threads'=>$threads]);
    }
    public function conversation(int $id): void
    {
        $this->requireLogin(); $uid=(int)Auth::id(); $other=$this->db->row('SELECT id,name,role FROM users WHERE id=? AND is_active=1',[$id]); if(!$other) throw new \RuntimeException('User not found.');
        $this->db->query('UPDATE messages SET read_at=NOW() WHERE sender_id=? AND recipient_id=? AND read_at IS NULL',[$id,$uid]);
        $messages=$this->db->rows('SELECT m.*,s.name sender_name FROM messages m JOIN users s ON s.id=m.sender_id WHERE (m.sender_id=? AND m.recipient_id=?) OR (m.sender_id=? AND m.recipient_id=?) ORDER BY m.id ASC LIMIT 500',[$uid,$id,$id,$uid]);
        render('messages/conversation',['title'=>'Conversation','other'=>$other,'messages'=>$messages]);
    }
    public function send(): void
    {
        $this->requireLogin(); $this->csrf(); $to=(int)($_POST['recipient_id']??0); $body=trim((string)($_POST['body']??'')); if(!$to||$body==='') throw new \RuntimeException('Choose a recipient and enter a message.');
        if(!$this->db->value('SELECT id FROM users WHERE id=? AND is_active=1',[$to])) throw new \RuntimeException('Recipient not found.');
        $this->db->insert('messages',['sender_id'=>Auth::id(),'recipient_id'=>$to,'body'=>$body]); audit('message_send','user',$to); redirect(url('/messages/'.$to));
    }
}
