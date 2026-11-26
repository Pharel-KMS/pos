<?php
namespace SmartPOS\Services;

use SmartPOS\Core\Database;

final class SuggestionService
{
    public function __construct(private ?Database $db = null) { $this->db ??= Database::instance(); }

    public function forDashboard(string $mode): array
    {
        $cards=[];
        if (in_array($mode,['hospitality','hybrid'],true)) {
            $bar=$this->db->row("SELECT id FROM stock_locations WHERE location_type='bar' AND is_active=1 ORDER BY id LIMIT 1");
            $store=$this->db->row("SELECT id FROM stock_locations WHERE location_type IN ('store','warehouse') AND is_active=1 ORDER BY is_default DESC,id LIMIT 1");
            if($bar&&$store){
                $low=$this->db->rows("SELECT p.id,p.name,p.low_stock_threshold,COALESCE(b.qty,0) bar_qty,COALESCE(st.qty,0) store_qty FROM products p LEFT JOIN product_stock b ON b.product_id=p.id AND b.location_id=? LEFT JOIN product_stock st ON st.product_id=p.id AND st.location_id=? JOIN categories c ON c.id=p.category_id WHERE p.track_stock=1 AND p.is_active=1 AND c.destination='bar' AND COALESCE(b.qty,0)<=p.low_stock_threshold ORDER BY b.qty LIMIT 2",[(int)$bar['id'],(int)$store['id']]);
                foreach($low as $r){
                    $suggest=max(0,min((float)$r['store_qty'],max((float)$r['low_stock_threshold']*2-(float)$r['bar_qty'],(float)$r['low_stock_threshold'])));
                    $cards[]=['tone'=>(float)$r['bar_qty']<=0?'red':'orange','title'=>'Move more '.$r['name'].' to bar','text'=>rtrim(rtrim(number_format((float)$r['bar_qty'],2,'.',''),'0'),'.').' at bar · '.rtrim(rtrim(number_format((float)$r['store_qty'],2,'.',''),'0'),'.').' in store'.($suggest>0?' · suggested '.rtrim(rtrim(number_format($suggest,2,'.',''),'0'),'.'):'') ,'action'=>$suggest>0?'Move stock':'Review stock','url'=>$suggest>0?url('/stock/transfer?product='.$r['id'].'&from='.$store['id'].'&to='.$bar['id'].'&qty='.$suggest):url('/stock')];
                }
            }
            $late=$this->db->row("SELECT o.id,t.name table_name,TIMESTAMPDIFF(MINUTE,COALESCE(MIN(oi.sent_at),o.created_at),NOW()) wait_min FROM orders o LEFT JOIN pos_tables t ON t.id=o.table_id LEFT JOIN order_items oi ON oi.order_id=o.id AND oi.status IN ('pending','preparing') WHERE o.status IN ('sent','preparing') GROUP BY o.id HAVING wait_min>=10 ORDER BY wait_min DESC LIMIT 1");
            if($late)$cards[]=['tone'=>'red','title'=>'Order delayed','text'=>($late['table_name']?:'Counter').' has waited '.$late['wait_min'].' minutes.','action'=>'Open','url'=>url('/hospitality/order/'.$late['id'])];
        } else {
            $loc=default_stock_location();
            $low=$this->db->rows("SELECT p.id,p.name,p.low_stock_threshold,COALESCE(ps.qty,0) qty FROM products p LEFT JOIN product_stock ps ON ps.product_id=p.id AND ps.location_id=? WHERE p.track_stock=1 AND p.is_active=1 AND COALESCE(ps.qty,0)<=p.low_stock_threshold ORDER BY qty LIMIT 3",[$loc]);
            foreach($low as $r)$cards[]=['tone'=>(float)$r['qty']<=0?'red':'orange','title'=>$r['name'].' may run out','text'=>rtrim(rtrim(number_format((float)$r['qty'],2,'.',''),'0'),'.').' left at the main stock place.','action'=>'View stock','url'=>url('/stock')];
        }
        if(feature('expiry')){
            $expiry=$this->db->row("SELECT p.name,ps.expiry_date,DATEDIFF(ps.expiry_date,CURDATE()) days_left FROM product_stock ps JOIN products p ON p.id=ps.product_id WHERE p.expiry_tracking=1 AND ps.qty>0 AND ps.expiry_date IS NOT NULL AND ps.expiry_date<=DATE_ADD(CURDATE(),INTERVAL 14 DAY) ORDER BY ps.expiry_date LIMIT 1");
            if($expiry)$cards[]=['tone'=>(int)$expiry['days_left']<0?'red':'orange','title'=>$expiry['name'].' needs expiry attention','text'=>(int)$expiry['days_left']<0?'Tracked stock is already expired.':'Expiry in '.$expiry['days_left'].' days.','action'=>'Review','url'=>url('/reports/stock')];
        }
        if(feature('debts')){
            $debt=(float)($this->db->value("SELECT COALESCE(SUM(remaining_amount),0) FROM debts WHERE status!='paid' AND due_date IS NOT NULL AND due_date<CURDATE()")??0);
            if($debt>0)$cards[]=['tone'=>'orange','title'=>'Customer debts are overdue','text'=>money($debt).' needs follow-up.','action'=>'Open','url'=>url('/debts')];
        }
        return array_slice($cards,0,5);
    }
}
