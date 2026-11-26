<?php
namespace SmartPOS\Controllers;
use SmartPOS\Core\Controller;
final class SearchController extends Controller
{
    public function index(): void
    {
        $this->requireLogin(); $q=trim((string)($_GET['q'] ?? '')); $like='%'.$q.'%'; $mode=business_mode(); $products=$customers=$sales=$orders=$tables=[];
        if($q!==''){
            $products=$this->db->rows('SELECT id,name,sale_price,item_type,barcode,sku FROM products WHERE is_active=1 AND (name LIKE ? OR name_fr LIKE ? OR barcode LIKE ? OR sku LIKE ?) ORDER BY name LIMIT 20',[$like,$like,$like,$like]);
            $customers=$this->db->rows('SELECT id,name,phone,total_spent FROM customers WHERE is_active=1 AND (name LIKE ? OR phone LIKE ? OR email LIKE ?) ORDER BY name LIMIT 20',[$like,$like,$like]);
            if(in_array($mode,['retail','hybrid'],true)) $sales=$this->db->rows("SELECT id,sale_code,total,created_at FROM sales WHERE sale_code LIKE ? AND status!='cancelled' ORDER BY id DESC LIMIT 20",[$like]);
            if(in_array($mode,['hospitality','hybrid'],true)){
                $orders=$this->db->rows("SELECT o.id,o.order_code,o.total,o.status,t.name table_name FROM orders o LEFT JOIN pos_tables t ON t.id=o.table_id LEFT JOIN customers c ON c.id=o.customer_id WHERE o.order_code LIKE ? OR t.name LIKE ? OR c.name LIKE ? ORDER BY o.id DESC LIMIT 20",[$like,$like,$like]);
                $tables=$this->db->rows('SELECT id,name,area,seats FROM pos_tables WHERE is_active=1 AND (name LIKE ? OR area LIKE ?) ORDER BY name LIMIT 20',[$like,$like]);
            }
        }
        render('search/index',['title'=>'Search','q'=>$q,'mode'=>$mode,'products'=>$products,'customers'=>$customers,'sales'=>$sales,'orders'=>$orders,'tables'=>$tables]);
    }
}
