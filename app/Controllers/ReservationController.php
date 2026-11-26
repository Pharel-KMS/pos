<?php
namespace SmartPOS\Controllers;
use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;
final class ReservationController extends Controller
{
    private function guard(): void { $this->requireRole('admin','manager','waiter','customer_care'); }
    public function index(): void
    {
        $this->guard(); if(!feature('reservations')){ flash('error','Reservations are not enabled.'); redirect(url('/more')); }
        $rows=$this->db->rows("SELECT r.*,t.name table_name FROM reservations r LEFT JOIN pos_tables t ON t.id=r.table_id WHERE r.reservation_date>=DATE_SUB(CURDATE(),INTERVAL 1 DAY) ORDER BY r.reservation_date,r.reservation_time");
        render('reservations/index',['title'=>'Reservations','reservations'=>$rows,'tables'=>$this->db->rows('SELECT id,name,area FROM pos_tables WHERE is_active=1 ORDER BY area,name'),'customers'=>$this->db->rows('SELECT id,name,phone FROM customers WHERE is_active=1 ORDER BY name')]);
    }
    public function store(): void
    {
        $this->guard(); $this->csrf(); $name=trim((string)($_POST['customer_name'] ?? '')); $customerId=(int)($_POST['customer_id'] ?? 0) ?: null; if($customerId){$c=$this->db->row('SELECT name,phone FROM customers WHERE id=?',[$customerId]); if($c){$name=$c['name'];$_POST['phone']=$c['phone'];}}
        if($name==='') throw new \RuntimeException('Customer name is required.'); $id=$this->db->insert('reservations',['customer_id'=>$customerId,'customer_name'=>$name,'phone'=>trim((string)($_POST['phone'] ?? '')) ?: null,'reservation_date'=>$_POST['reservation_date'] ?: date('Y-m-d'),'reservation_time'=>$_POST['reservation_time'] ?: '18:00','guests'=>max(1,(int)($_POST['guests'] ?? 2)),'area'=>trim((string)($_POST['area'] ?? '')) ?: null,'table_id'=>(int)($_POST['table_id'] ?? 0) ?: null,'note'=>trim((string)($_POST['note'] ?? '')) ?: null,'status'=>'booked','created_by'=>Auth::id()]); audit('create_reservation','reservation',$id); flash('success','Reservation saved.'); redirect(url('/reservations'));
    }
    public function status(): void { $this->guard(); $this->csrf(); $id=(int)($_POST['id'] ?? 0); $status=in_array($_POST['status'] ?? '',['booked','seated','completed','cancelled'],true)?$_POST['status']:'booked'; $this->db->query('UPDATE reservations SET status=? WHERE id=?',[$status,$id]); redirect(url('/reservations')); }
}
