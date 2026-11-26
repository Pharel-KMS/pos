<?php
namespace SmartPOS\Controllers;
use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;
use SmartPOS\Services\AccountService;
use SmartPOS\Services\PaymentService;
final class ExpenseController extends Controller
{
    public function index(): void { $this->requireRole('admin','manager','accountant','cashier'); render('expenses/index',['title'=>'Expenses','expenses'=>$this->db->rows('SELECT e.*,u.name user_name FROM expenses e JOIN users u ON u.id=e.created_by ORDER BY expense_date DESC,id DESC LIMIT 200')]); }
    public function store(): void
    {
        $this->requireRole('admin','manager','accountant','cashier'); $this->csrf(); $amount=max(.01,(float)($_POST['amount'] ?? 0)); $method=in_array($_POST['payment_method'] ?? '',['cash','momo','orange','card','bank'],true)?$_POST['payment_method']:'cash';
        $shift=null; $svc=new PaymentService($this->db);
        if (Auth::hasRole('cashier') && setting('require_shift','1')==='1') $shift=$svc->ensureShift();
        else $shift=$svc->openShiftFor((int)Auth::id());
        $this->db->begin(); try {
            $id=$this->db->insert('expenses',['expense_code'=>code('EXP'),'category'=>trim((string)($_POST['category'] ?? 'Other')) ?: 'Other','description'=>trim((string)($_POST['description'] ?? '')) ?: null,'amount'=>$amount,'payment_method'=>$method,'expense_date'=>($_POST['expense_date'] ?? '') ?: date('Y-m-d'),'shift_id'=>$shift['id']??null,'created_by'=>Auth::id()]);
            (new AccountService($this->db))->recordForMethod($method,'out',$amount,'expense',$id,'Expense');
            $this->db->commit(); audit('expense','expense',$id);
        } catch(\Throwable $e){$this->db->rollback();throw $e;}
        flash('success','Expense saved.'); redirect(url('/expenses'));
    }
}
