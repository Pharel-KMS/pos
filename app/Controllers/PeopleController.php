<?php
namespace SmartPOS\Controllers;
use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;
use SmartPOS\Services\PaymentService;

final class PeopleController extends Controller
{
    private function guard(): void { $this->requireRole('admin','manager','cashier','customer_care','waiter'); }
    public function customers(): void
    {
        $this->guard(); $q=trim((string)($_GET['q'] ?? '')); $params=[]; $where='1=1'; if($q!==''){ $like='%'.$q.'%'; $where='(c.name LIKE ? OR c.phone LIKE ? OR c.email LIKE ? OR c.town LIKE ? OR c.quarter LIKE ?)'; $params=[$like,$like,$like,$like,$like]; }
        $customers=$this->db->rows("SELECT c.*,COALESCE((SELECT SUM(d.remaining_amount) FROM debts d WHERE d.customer_id=c.id AND d.status!='paid'),0) debt FROM customers c WHERE {$where} ORDER BY c.name LIMIT 300",$params); render('people/customers',['title'=>'Customers','customers'=>$customers,'q'=>$q]);
    }
    public function saveCustomer(): void
    {
        $this->guard(); $this->csrf(); $id=(int)($_POST['id'] ?? 0); $data=['name'=>trim((string)($_POST['name'] ?? '')),'phone'=>trim((string)($_POST['phone'] ?? '')) ?: null,'email'=>trim((string)($_POST['email'] ?? '')) ?: null,'tax_number'=>customer_tax_field_enabled() ? (trim((string)($_POST['tax_number'] ?? '')) ?: null) : null,'town'=>trim((string)($_POST['town'] ?? '')) ?: null,'quarter'=>trim((string)($_POST['quarter'] ?? '')) ?: null,'address'=>trim((string)($_POST['address'] ?? '')) ?: null,'birthday'=>($_POST['birthday'] ?? '') ?: null,'preferred_item'=>trim((string)($_POST['preferred_item'] ?? '')) ?: null,'notes'=>trim((string)($_POST['notes'] ?? '')) ?: null,'is_active'=>1]; if($data['name']==='') throw new \RuntimeException('Customer name is required.'); if($id)$this->db->update('customers',$data,'id=:id',['id'=>$id]); else $id=$this->db->insert('customers',$data); flash('success','Customer saved.'); redirect(url('/customers/'.$id));
    }
    public function customer(string $id): void
    {
        $this->guard(); $customer=$this->db->row('SELECT * FROM customers WHERE id=?',[(int)$id]); if(!$customer) throw new \RuntimeException('Customer not found.');
        $sales=$this->db->rows("SELECT 'sale' kind,sale_code code,total,created_at FROM sales WHERE customer_id=? AND status!='cancelled' UNION ALL SELECT 'order',order_code,total,created_at FROM orders WHERE customer_id=? AND status!='cancelled' ORDER BY created_at DESC LIMIT 40",[(int)$id,(int)$id]);
        $debts=$this->db->rows("SELECT * FROM debts WHERE customer_id=? ORDER BY status='paid',created_at DESC",[(int)$id]); $tasks=$this->db->rows('SELECT * FROM customer_care_tasks WHERE customer_id=? ORDER BY status,created_at DESC',[(int)$id]);
        $layaways=[]; if(feature('layaway')) $layaways=$this->db->rows("SELECT lp.*,s.sale_code FROM layaway_plans lp JOIN sales s ON s.id=lp.sale_id WHERE lp.customer_id=? ORDER BY lp.status='collected',lp.id DESC",[(int)$id]);
        render('people/customer',['title'=>$customer['name'],'customer'=>$customer,'sales'=>$sales,'debts'=>$debts,'tasks'=>$tasks,'layaways'=>$layaways]);
    }
    public function suppliers(): void { $this->requireRole('admin','manager','storekeeper'); render('people/suppliers',['title'=>'Suppliers','suppliers'=>$this->db->rows('SELECT * FROM suppliers ORDER BY name')]); }
    public function saveSupplier(): void { $this->requireRole('admin','manager','storekeeper'); $this->csrf(); $name=trim((string)($_POST['name'] ?? '')); if($name==='') throw new \RuntimeException('Supplier name is required.'); $this->db->insert('suppliers',['name'=>$name,'phone'=>trim((string)($_POST['phone'] ?? '')) ?: null,'email'=>trim((string)($_POST['email'] ?? '')) ?: null,'tax_number'=>trim((string)($_POST['tax_number'] ?? '')) ?: null,'address'=>trim((string)($_POST['address'] ?? '')) ?: null,'notes'=>trim((string)($_POST['notes'] ?? '')) ?: null]); flash('success','Supplier added.'); redirect(url('/suppliers')); }
    public function staff(): void { $this->requireRole('admin','manager'); render('people/staff',['title'=>'Staff','staff'=>$this->db->rows('SELECT id,name,email,role,phone,language,is_active,last_login_at,created_at FROM users ORDER BY role,name')]); }
    public function saveStaff(): void
    {
        $this->requireRole('admin','manager'); $this->csrf(); $id=(int)($_POST['id'] ?? 0); $role=(string)($_POST['role'] ?? 'cashier'); $roles=['admin','manager','accountant','cashier','storekeeper','customer_care','waiter','bartender','chef','hookah']; if(!in_array($role,$roles,true))$role='cashier'; $name=trim((string)($_POST['name'] ?? '')); $email=mb_strtolower(trim((string)($_POST['email'] ?? ''))); if($name===''||$email==='') throw new \RuntimeException('Name and email are required.');
        if($id){ $this->db->query('UPDATE users SET name=?,email=?,role=?,phone=?,is_active=? WHERE id=?',[$name,$email,$role,trim((string)($_POST['phone'] ?? '')) ?: null,isset($_POST['is_active'])?1:0,$id]); if(!empty($_POST['password'])) $this->db->query('UPDATE users SET password_hash=? WHERE id=?',[password_hash((string)$_POST['password'],PASSWORD_DEFAULT),$id]); }
        else { $password=(string)($_POST['password'] ?? ''); if(strlen($password)<6) throw new \RuntimeException('Password must be at least 6 characters.'); $id=$this->db->insert('users',['name'=>$name,'email'=>$email,'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'role'=>$role,'phone'=>trim((string)($_POST['phone'] ?? '')) ?: null,'language'=>language(),'is_active'=>1]); }
        flash('success','Staff account saved.'); redirect(url('/staff'));
    }
    public function care(): void
    {
        $this->guard(); $tasks=$this->db->rows("SELECT ct.*,c.name customer_name,c.phone FROM customer_care_tasks ct LEFT JOIN customers c ON c.id=ct.customer_id WHERE ct.status='open' ORDER BY COALESCE(ct.due_date,CURDATE()),ct.id");
        $birthdays=upcoming_customer_birthdays();
        $inactive=$this->db->rows("SELECT id,name,phone,last_visit_at FROM customers WHERE is_active=1 AND last_visit_at IS NOT NULL AND last_visit_at<DATE_SUB(NOW(),INTERVAL 30 DAY) ORDER BY last_visit_at LIMIT 10");
        render('people/care',['title'=>'Customer Care','tasks'=>$tasks,'birthdays'=>$birthdays,'inactive'=>$inactive,'birthdayDays'=>birthday_reminder_days()]);
    }
    public function addCare(): void { $this->guard(); $this->csrf(); $id=$this->db->insert('customer_care_tasks',['customer_id'=>(int)($_POST['customer_id'] ?? 0) ?: null,'task_type'=>in_array($_POST['task_type'] ?? '',['birthday','back_in_stock','inactive','loyalty','debt','complaint','reservation','campaign','follow_up'],true)?$_POST['task_type']:'follow_up','title'=>trim((string)($_POST['title'] ?? 'Follow up')),'details'=>trim((string)($_POST['details'] ?? '')) ?: null,'due_date'=>($_POST['due_date'] ?? '') ?: null,'status'=>'open','created_by'=>Auth::id()]); audit('customer_care_task','customer_care',$id); redirect(url('/customer-care')); }
    public function completeCare(): void { $this->guard(); $this->csrf(); $id=(int)($_POST['id'] ?? 0); $this->db->query("UPDATE customer_care_tasks SET status='done',result_note=?,completed_by=?,completed_at=NOW() WHERE id=?",[trim((string)($_POST['result_note'] ?? '')) ?: 'Completed',Auth::id(),$id]); redirect(url('/customer-care')); }
    public function debts(): void { $this->guard(); $debts=$this->db->rows("SELECT d.*,c.name customer_name,c.phone FROM debts d JOIN customers c ON c.id=d.customer_id WHERE d.status!='paid' ORDER BY (d.due_date IS NULL),d.due_date,d.created_at"); render('people/debts',['title'=>'Customer Debts','debts'=>$debts]); }
    public function debtPayment(): void
    {
        $this->guard(); $this->csrf(); $id=(int)$_POST['debt_id']; $debt=$this->db->row("SELECT * FROM debts WHERE id=? AND status!='paid'",[$id]); if(!$debt) throw new \RuntimeException('Debt not found.'); $amount=min((float)$debt['remaining_amount'],max(.01,(float)($_POST['amount'] ?? 0))); $method=in_array($_POST['method'] ?? '',['cash','momo','orange','card','bank'],true)?$_POST['method']:'cash';
        $svc=new PaymentService($this->db); $shift=null; if(setting('require_shift','1')==='1' && in_array((string)(current_user()['role']??''),['cashier','admin','manager'],true)) $shift=$svc->ensureShift();
        $this->db->begin(); try { $this->db->insert('debt_payments',['debt_id'=>$id,'amount'=>$amount,'tendered_amount'=>$amount,'change_amount'=>0,'method'=>$method,'received_by'=>Auth::id()]); $remaining=(float)$debt['remaining_amount']-$amount; $this->db->query('UPDATE debts SET remaining_amount=?,status=?,paid_at=? WHERE id=?',[$remaining,$remaining<=.001?'paid':'partial',$remaining<=.001?date('Y-m-d H:i:s'):null,$id]); $svc->addPayment('debt',$id,$amount,$method,$shift['id']??null); $this->db->commit(); } catch(\Throwable $e){$this->db->rollback();throw $e;} flash('success','Debt payment recorded.'); redirect(url('/debts'));
    }
    public function vouchers(): void { $this->guard(); render('people/vouchers',['title'=>'Vouchers','vouchers'=>$this->db->rows('SELECT v.*,c.name customer_name FROM vouchers v LEFT JOIN customers c ON c.id=v.customer_id ORDER BY v.id DESC LIMIT 100'),'customers'=>$this->db->rows('SELECT id,name FROM customers WHERE is_active=1 ORDER BY name')]); }
    public function createVoucher(): void { $this->guard(); $this->csrf(); $value=max(1,(float)($_POST['value'] ?? 0)); $id=$this->db->insert('vouchers',['voucher_code'=>strtoupper(trim((string)($_POST['voucher_code'] ?? ''))) ?: code('GIFT'),'customer_id'=>(int)($_POST['customer_id'] ?? 0) ?: null,'initial_value'=>$value,'remaining_value'=>$value,'expiry_date'=>($_POST['expiry_date'] ?? '') ?: null,'status'=>'active','created_by'=>Auth::id()]); audit('create_voucher','voucher',$id); flash('success','Voucher created.'); redirect(url('/vouchers')); }
    public function cancelVoucher(): void { $this->guard(); $this->csrf(); $id=(int)($_POST['id']??0); $this->db->query("UPDATE vouchers SET status='cancelled' WHERE id=? AND status IN ('active','partial')",[$id]); audit('cancel_voucher','voucher',$id); flash('success','Voucher cancelled.'); redirect(url('/vouchers')); }
    public function printVoucher(string $id): void { $this->guard(); $v=$this->db->row('SELECT v.*,c.name customer_name FROM vouchers v LEFT JOIN customers c ON c.id=v.customer_id WHERE v.id=?',[(int)$id]); if(!$v) throw new \RuntimeException('Voucher not found.'); view('people/voucher_print',['voucher'=>$v]); }
    public function debtNote(): void { $this->guard(); $this->csrf(); $id=(int)($_POST['debt_id']??0); $note=trim((string)($_POST['note']??'')); $this->db->query('UPDATE debts SET note=? WHERE id=?',[$note?:null,$id]); audit('debt_note','debt',$id); flash('success','Debt note saved.'); redirect(url('/debts')); }
}
