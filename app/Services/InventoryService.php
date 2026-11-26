<?php
namespace SmartPOS\Services;

use SmartPOS\Core\Database;

final class InventoryService
{
    public function __construct(private ?Database $db = null) { $this->db ??= Database::instance(); }

    public function stock(int $productId, int $locationId): float
    {
        return (float)($this->db->value('SELECT qty FROM product_stock WHERE product_id=? AND location_id=?', [$productId,$locationId]) ?? 0);
    }

    /**
     * Maximum units/servings available from the chosen stock location.
     * null means stock is not tracked for that product.
     */
    public function availableToSell(int $productId, int $locationId, ?int $excludeLayawaySaleId = null, ?int $excludeWebsiteOrderId = null): ?float
    {
        $product=$this->db->row('SELECT track_stock,item_type FROM products WHERE id=?',[$productId]);
        if(!$product) return 0.0;
        $combo=$this->db->rows('SELECT component_product_id,qty FROM combo_items WHERE combo_product_id=?',[$productId]);
        if($combo){
            $max=null;
            foreach($combo as $c){
                $need=max(0.000001,(float)$c['qty']); $componentAvailable=$this->availableToSell((int)$c['component_product_id'],$locationId,$excludeLayawaySaleId,$excludeWebsiteOrderId); $available=($componentAvailable===null?$this->stock((int)$c['component_product_id'],$locationId):$componentAvailable)/$need;
                $max=$max===null?$available:min($max,$available);
            }
            return max(0,(float)$max);
        }
        $recipe=$this->db->rows('SELECT ingredient_product_id,quantity_required FROM recipe_items WHERE menu_product_id=?',[$productId]);
        if($recipe){
            $max=null;
            foreach($recipe as $r){
                $need=max(0.000001,(float)$r['quantity_required']); $componentAvailable=$this->availableToSell((int)$r['ingredient_product_id'],$locationId,$excludeLayawaySaleId,$excludeWebsiteOrderId); $available=($componentAvailable===null?$this->stock((int)$r['ingredient_product_id'],$locationId):$componentAvailable)/$need;
                $max=$max===null?$available:min($max,$available);
            }
            return max(0,(float)$max);
        }
        if((int)$product['track_stock']!==1 || ($product['item_type']??'')==='service') return null;
        $params=[$productId,$locationId];
        $excludeSql='';
        if($excludeLayawaySaleId){$excludeSql=' AND lp.sale_id<>?';$params[]=$excludeLayawaySaleId;}
        $reserved=(float)($this->db->value("SELECT COALESCE(SUM(si.qty),0) FROM layaway_plans lp JOIN sale_items si ON si.sale_id=lp.sale_id WHERE si.product_id=? AND lp.stock_location_id=? AND lp.status IN ('active','ready'){$excludeSql}",$params)??0);
        $webParams=[$productId,$locationId]; $webExclude='';
        if($excludeWebsiteOrderId){$webExclude=' AND wo.id<>?';$webParams[]=$excludeWebsiteOrderId;}
        $websiteReserved=(float)($this->db->value("SELECT COALESCE(SUM(woi.qty),0) FROM website_orders wo JOIN website_order_items woi ON woi.website_order_id=wo.id WHERE woi.product_id=? AND COALESCE(woi.stock_location_id,wo.stock_location_id)=? AND COALESCE(woi.reservation_active,1)=1 AND wo.status IN ('pending','confirmed','assigned','awaiting_payment'){$webExclude}",$webParams)??0);
        return max(0,$this->stock($productId,$locationId)-$reserved-$websiteReserved);
    }

    public function assertConsumable(int $productId, float $qty, int $locationId, ?int $excludeLayawaySaleId = null, ?int $excludeWebsiteOrderId = null): void
    {
        if($qty<=0) throw new \RuntimeException('Quantity must be greater than zero.');
        $available=$this->availableToSell($productId,$locationId,$excludeLayawaySaleId,$excludeWebsiteOrderId);
        if($available===null) return;
        if($qty>$available+0.0001){
            $name=(string)($this->db->value('SELECT name FROM products WHERE id=?',[$productId])??'Product');
            throw new \RuntimeException($name.' is out of stock or does not have enough stock. Available: '.format_qty($available).'.');
        }
    }

    public function change(int $productId, int $locationId, float $qtyDelta, string $reason, ?string $refType = null, ?int $refId = null, ?string $note = null): void
    {
        $this->db->query('INSERT INTO product_stock (product_id,location_id,qty) VALUES (?,?,?) ON DUPLICATE KEY UPDATE qty = qty + VALUES(qty)', [$productId,$locationId,$qtyDelta]);
        $this->db->insert('stock_movements', [
            'product_id'=>$productId,'location_id'=>$locationId,'quantity'=>$qtyDelta,'movement_type'=>$reason,
            'reference_type'=>$refType,'reference_id'=>$refId,'note'=>$note,'user_id'=>\SmartPOS\Core\Auth::id()
        ]);
    }

    public function consumeProduct(int $productId, float $qty, int $locationId, string $refType, int $refId, ?int $excludeLayawaySaleId = null, ?int $excludeWebsiteOrderId = null): void
    {
        $this->assertConsumable($productId,$qty,$locationId,$excludeLayawaySaleId,$excludeWebsiteOrderId);
        $combo = $this->db->rows('SELECT component_product_id,qty FROM combo_items WHERE combo_product_id=?',[$productId]);
        if ($combo) {
            foreach ($combo as $c) $this->change((int)$c['component_product_id'],$locationId,-1*$qty*(float)$c['qty'],'sale',$refType,$refId,'Combo product consumption');
            return;
        }
        $recipe = $this->db->rows('SELECT ri.ingredient_product_id,ri.quantity_required FROM recipe_items ri WHERE ri.menu_product_id=?', [$productId]);
        if ($recipe) {
            foreach ($recipe as $r) {
                $this->change((int)$r['ingredient_product_id'], $locationId, -1 * $qty * (float)$r['quantity_required'], 'sale', $refType, $refId, 'Recipe consumption');
            }
            return;
        }
        $product = $this->db->row('SELECT track_stock FROM products WHERE id=?', [$productId]);
        if ($product && (int)$product['track_stock'] === 1) {
            $this->change($productId, $locationId, -$qty, 'sale', $refType, $refId);
        }
    }

    public function restoreProduct(int $productId, float $qty, int $locationId, string $refType, int $refId): void
    {
        if($qty<=0) return;
        $combo=$this->db->rows('SELECT component_product_id,qty FROM combo_items WHERE combo_product_id=?',[$productId]);
        if($combo){foreach($combo as $c)$this->change((int)$c['component_product_id'],$locationId,$qty*(float)$c['qty'],'return',$refType,$refId,'Combo return restored components');return;}
        $recipe=$this->db->rows('SELECT ingredient_product_id,quantity_required FROM recipe_items WHERE menu_product_id=?',[$productId]);
        if($recipe){foreach($recipe as $r)$this->change((int)$r['ingredient_product_id'],$locationId,$qty*(float)$r['quantity_required'],'return',$refType,$refId,'Recipe return restored ingredients');return;}
        $track=(int)($this->db->value('SELECT track_stock FROM products WHERE id=?',[$productId])??0)===1;
        if($track)$this->change($productId,$locationId,$qty,'return',$refType,$refId,'Returned stock restored');
    }

    public function transfer(int $productId, int $from, int $to, float $qty, ?string $note = null): void
    {
        if ($qty <= 0) throw new \RuntimeException('Enter a quantity greater than zero.');
        if ($from === $to) throw new \RuntimeException('Choose two different stock places.');
        if ($this->availableToSell($productId, $from) < $qty) throw new \RuntimeException('There is not enough available stock in the source place. Some stock may be reserved for Layaway Payment or an online order.');
        $this->db->begin();
        try {
            $this->change($productId,$from,-$qty,'transfer_out','transfer',null,$note);
            $this->change($productId,$to,$qty,'transfer_in','transfer',null,$note);
            $this->db->commit();
        } catch (\Throwable $e) { $this->db->rollback(); throw $e; }
    }
}
