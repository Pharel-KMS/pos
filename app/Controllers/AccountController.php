<?php
namespace SmartPOS\Controllers;

use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;

final class AccountController extends Controller
{
    private function guard(): void { $this->requireRole('admin','manager','accountant'); }
    public function index(): void
    {
        $this->guard();
        $accounts=$this->db->rows("SELECT a.*,a.opening_balance+COALESCE(SUM(CASE WHEN t.direction='in' THEN t.amount ELSE -t.amount END),0) balance FROM accounts a LEFT JOIN account_transactions t ON t.account_id=a.id GROUP BY a.id ORDER BY a.is_active DESC,a.name");
        $transactions=$this->db->rows("SELECT t.*,a.name account_name,u.name user_name FROM account_transactions t JOIN accounts a ON a.id=t.account_id LEFT JOIN users u ON u.id=t.user_id ORDER BY t.id DESC LIMIT 100");
        render('accounts/index',['title'=>'Accounts','accounts'=>$accounts,'transactions'=>$transactions]);
    }
    public function save(): void
    {
        $this->guard(); $this->csrf(); $id=(int)($_POST['id']??0); $name=trim((string)($_POST['name']??'')); if($name==='') throw new \RuntimeException('Account name is required.');
        $method=in_array($_POST['payment_method']??'', ['cash','momo','orange','card','bank','other'],true)?$_POST['payment_method']:'other';
        $data=['name'=>$name,'payment_method'=>$method,'opening_balance'=>max(0,(float)($_POST['opening_balance']??0)),'is_default'=>isset($_POST['is_default'])?1:0,'is_active'=>isset($_POST['is_active'])?1:0];
        if($data['is_default']) $this->db->query('UPDATE accounts SET is_default=0 WHERE payment_method=?',[$method]);
        if($id) $this->db->update('accounts',$data,'id=:id',['id'=>$id]); else $id=$this->db->insert('accounts',$data);
        audit('save_account','account',$id); flash('success','Account saved.'); redirect(url('/accounts'));
    }
    public function transaction(): void
    {
        $this->guard(); $this->csrf(); $accountId=(int)($_POST['account_id']??0); $amount=max(.01,(float)($_POST['amount']??0)); $direction=in_array($_POST['direction']??'', ['in','out'],true)?$_POST['direction']:'in';
        if(!$this->db->row('SELECT id FROM accounts WHERE id=? AND is_active=1',[$accountId])) throw new \RuntimeException('Choose an active account.');
        $id=$this->db->insert('account_transactions',['account_id'=>$accountId,'direction'=>$direction,'amount'=>$amount,'reference_type'=>'manual','reference_id'=>null,'note'=>trim((string)($_POST['note']??''))?:'Manual entry','user_id'=>Auth::id()]);
        audit('account_transaction','account_transaction',$id,['direction'=>$direction,'amount'=>$amount]); flash('success','Account entry recorded.'); redirect(url('/accounts'));
    }
}
