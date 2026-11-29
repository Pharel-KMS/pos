<?php
namespace SmartPOS\Controllers;

use SmartPOS\Core\Auth;
use SmartPOS\Core\Controller;
use SmartPOS\Services\InventoryService;
use SmartPOS\Services\HairReferenceService;

/**
 * Contrôleur catalogue : produits, catégories, SKU, galerie, recettes.
 * Étendu pour les attributs cheveux (Qualité, Taille, Lace, Couleur) et SKU auto.
 */
final class CatalogController extends Controller
{
    private function guard(): void { $this->requireRole('admin','manager','storekeeper'); }

    public function scanLookup(): void
    {
        $this->requireRole('admin','manager','storekeeper','cashier','waiter'); $this->csrf();
        $barcode=trim((string)($_POST['barcode'] ?? '')); if($barcode==='') json_response(['ok'=>false,'message'=>'Enter or scan a barcode.'],422);
        $product=$this->db->row('SELECT id,name,sku,barcode FROM products WHERE is_active=1 AND (barcode=? OR sku=?) LIMIT 1',[$barcode,$barcode]);
        if(!$product){ $v=$this->db->row('SELECT p.id,p.name,p.sku,p.barcode FROM product_variants pv JOIN products p ON p.id=pv.product_id WHERE pv.is_active=1 AND p.is_active=1 AND (pv.barcode=? OR pv.sku=?) LIMIT 1',[$barcode,$barcode]); if($v)$product=$v; }
        if(!$product) json_response(['ok'=>false,'message'=>'Product not found.'],404);
        json_response(['ok'=>true,'product'=>$product]);
    }

    public function products(): void
    {
        $this->guard(); $q=trim((string)($_GET['q'] ?? '')); $params=[]; $where='1=1';
        if($q!==''){ $where.=' AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ? OR c.name LIKE ?)'; $like='%'.$q.'%'; $params=[$like,$like,$like,$like]; }
        $products=$this->db->rows("SELECT p.*,c.name category_name,COALESCE(SUM(ps.qty),0) stock_qty FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN product_stock ps ON ps.product_id=p.id WHERE {$where} GROUP BY p.id ORDER BY p.is_active DESC,p.name LIMIT 300",$params);
        render('catalog/products',['title'=>'Products / Menu','products'=>$products,'q'=>$q]);
    }

    public function form(string $id='0'): void
    {
        $this->guard();
        $product=(int)$id ? $this->db->row('SELECT * FROM products WHERE id=?',[(int)$id]) : null;
        $cats=$this->db->rows('SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order,name');
        $locations=$this->db->rows('SELECT id,name,is_default FROM stock_locations WHERE is_active=1 ORDER BY is_default DESC,name');
        $gallery=[];
        if($product){try{$gallery=$this->db->rows('SELECT * FROM product_images WHERE product_id=? AND is_active=1 ORDER BY sort_order,id',[(int)$product['id']]);}catch(\Throwable){} }

        // Référentiel attributs cheveux
        $hair = new HairReferenceService();
        $qualities = $hair->qualities();
        $lengths = $hair->lengths();
        $laceTypes = $hair->laceTypes();
        $colors = $hair->colors();

        render('catalog/form',[
            'title'=>$product?'Edit Product':'Add Product',
            'product'=>$product,
            'categories'=>$cats,
            'locations'=>$locations,
            'gallery'=>$gallery,
            'qualities'=>$qualities,
            'lengths'=>$lengths,
            'laceTypes'=>$laceTypes,
            'colors'=>$colors,
        ]);
    }

    public function save(): void
    {
        $this->guard(); $this->csrf();
        $id=(int)($_POST['id'] ?? 0); $isNew=$id===0;
        $name=trim((string)($_POST['name'] ?? '')); if($name==='') throw new \RuntimeException('Product name is required.');
        $categoryId=(int)($_POST['category_id'] ?? 0) ?: null;
        if($categoryId && !$this->db->value('SELECT id FROM categories WHERE id=? AND is_active=1',[$categoryId])) throw new \RuntimeException('Choose a valid category.');
        $sku=trim((string)($_POST['sku'] ?? '')) ?: null;
        $barcode=trim((string)($_POST['barcode'] ?? '')) ?: null;
        if($sku && $this->db->value('SELECT id FROM products WHERE sku=? AND id<>? LIMIT 1',[$sku,$id])) throw new \RuntimeException('This SKU is already used by another product.');
        if($barcode && $this->db->value('SELECT id FROM products WHERE barcode=? AND id<>? LIMIT 1',[$barcode,$id])) throw new \RuntimeException('This barcode is already used by another product.');

        // Attributs cheveux
        $qualityId=(int)($_POST['quality_id'] ?? 0) ?: null;
        $lengthId=(int)($_POST['length_id'] ?? 0) ?: null;
        $laceTypeId=(int)($_POST['lace_type_id'] ?? 0) ?: null;
        $colorId=(int)($_POST['color_id'] ?? 0) ?: null;

        // Règle : si combinaison existe déjà, incrémenter le stock plutôt que créer un doublon
        if ($isNew && $qualityId && $lengthId && $laceTypeId && $colorId) {
            $existing = $this->db->row(
                'SELECT id FROM products WHERE quality_id=? AND length_id=? AND lace_type_id=? AND color_id=? AND is_active=1 LIMIT 1',
                [$qualityId,$lengthId,$laceTypeId,$colorId]
            );
            if ($existing) {
                $addQty=max(0,(float)($_POST['opening_stock'] ?? 0));
                $loc=(int)($_POST['opening_location_id'] ?? default_stock_location());
                if ($addQty>0) {
                    (new InventoryService($this->db))->change((int)$existing['id'],$loc,$addQty,'opening','product',(int)$existing['id'],'Stock incrémenté (combinaison attributs existante)');
                }
                flash('info','Produit déjà existant pour cette combinaison d’attributs. Stock mis à jour.');
                redirect(url('/products/edit/'.(int)$existing['id']));
                return;
            }
        }

        // Génération SKU auto si absent
        if (!$sku) {
            $hair = new HairReferenceService();
            $sku = $hair->generateSku([
                'quality_id' => $qualityId,
                'length_id' => $lengthId,
                'lace_type_id' => $laceTypeId,
                'color_id' => $colorId,
            ]);
            // Vérifier unicité
            $candidate=$sku; $suffix=1;
            while($this->db->value('SELECT id FROM products WHERE sku=? AND id<>? LIMIT 1',[$candidate,$id])) $candidate=$sku.'-'.($suffix++);
            $sku=$candidate;
        }

        $data=[
            'category_id'=>$categoryId,'sku'=>$sku,'barcode'=>$barcode,
            'name'=>$name,'name_fr'=>trim((string)($_POST['name_fr'] ?? '')) ?: null,'brand'=>trim((string)($_POST['brand'] ?? '')) ?: null,
            'quality_id'=>$qualityId,'length_id'=>$lengthId,'lace_type_id'=>$laceTypeId,'color_id'=>$colorId,
            'website_visible'=>isset($_POST['website_visible'])?1:0,'website_featured'=>isset($_POST['website_featured'])?1:0,'website_description'=>trim((string)($_POST['website_description'] ?? '')) ?: null,'website_specs'=>trim((string)($_POST['website_specs'] ?? '')) ?: null,'website_sort_order'=>(int)($_POST['website_sort_order'] ?? 0),
            'barcode_type'=>'CODE128','not_for_sale'=>isset($_POST['not_for_sale'])?1:0,'warranty_days'=>max(0,(int)($_POST['warranty_days'] ?? 0)),
            'track_serial'=>isset($_POST['track_serial'])?1:0,'item_type'=>in_array($_POST['item_type'] ?? '',['retail','menu','ingredient','service'],true)?$_POST['item_type']:'retail',
            'unit'=>trim((string)($_POST['unit'] ?? 'unit')) ?: 'unit','sale_price'=>max(0,(float)($_POST['sale_price'] ?? 0)),'cost_price'=>max(0,(float)($_POST['cost_price'] ?? 0)),
            'tax_rate'=>max(0,(float)($_POST['tax_rate'] ?? 0)),'tax_method'=>in_array($_POST['tax_method'] ?? '',['inclusive','exclusive'],true)?$_POST['tax_method']:'inclusive',
            'track_stock'=>isset($_POST['track_stock'])?1:0,'low_stock_threshold'=>max(0,(float)($_POST['low_stock_threshold'] ?? 10)),
            'expiry_tracking'=>isset($_POST['expiry_tracking'])?1:0,'is_active'=>isset($_POST['is_active'])?1:0
        ];
        if($data['item_type']==='service') $data['track_stock']=0;

        if(!empty($_FILES['image']['tmp_name']) && is_uploaded_file($_FILES['image']['tmp_name'])){
            if((int)($_FILES['image']['size'] ?? 0)>5*1024*1024) throw new \RuntimeException('Product picture is too large. Maximum 5 MB.');
            $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($_FILES['image']['tmp_name']);
            $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime] ?? null; if(!$ext) throw new \RuntimeException('Use a JPG, PNG or WEBP product picture.');
            $dir=BASE_PATH.'/storage/uploads/products'; if(!is_dir($dir)) mkdir($dir,0775,true);
            $file='product_'.date('YmdHis').'_'.bin2hex(random_bytes(4)).'.'.$ext;
            if(!move_uploaded_file($_FILES['image']['tmp_name'],$dir.'/'.$file)) throw new \RuntimeException('Could not save the product picture.');
            $data['image_path']='products/'.$file;
        }

        $openingQty=max(0,(float)($_POST['opening_stock'] ?? 0));
        $openingLocation=(int)($_POST['opening_location_id'] ?? default_stock_location());
        $this->db->begin();
        try{
            if($id){
                $this->db->update('products',$data,'id=:id',['id'=>$id]);
            }else{
                $id=$this->db->insert('products',$data);
            }
            $autoGenerated=false;
            if(!$barcode){
                $barcode=product_generated_barcode($id); $autoGenerated=true; $candidate=$barcode; $suffix=1;
                while($this->db->value('SELECT id FROM products WHERE barcode=? AND id<>? LIMIT 1',[$candidate,$id])) $candidate=$barcode.'-'.($suffix++);
                $barcode=$candidate;
                $this->db->query("UPDATE products SET barcode=?,barcode_type='CODE128' WHERE id=?",[$barcode,$id]);
            }
            if($isNew && $openingQty>0 && (int)$data['track_stock']===1){
                if(!$this->db->value('SELECT id FROM stock_locations WHERE id=? AND is_active=1',[$openingLocation])) throw new \RuntimeException('Choose a valid stock place for opening stock.');
                (new InventoryService($this->db))->change($id,$openingLocation,$openingQty,'opening','product',$id,'Opening stock entered when product was created');
            }
            $this->saveProductGalleryUploads($id);
            $this->db->commit();
        }catch(\Throwable $e){$this->db->rollback();throw $e;}

        audit('save_product','product',$id,['barcode'=>$barcode,'sku'=>$sku,'opening_stock'=>$isNew?$openingQty:0]);
        flash('success',$isNew?'Product saved. Its barcode and QR code are ready to print.':'Product updated.');
        redirect(url('/products/edit/'.$id));
    }

    public function deleteGalleryImage(string $id): void
    {
        $this->guard();$this->csrf();$imageId=(int)$id;
        $row=$this->db->row('SELECT * FROM product_images WHERE id=?',[$imageId]);
        if(!$row) throw new \RuntimeException('Gallery image not found.');
        $this->db->query('DELETE FROM product_images WHERE id=?',[$imageId]);
        $relative=trim((string)$row['image_path']);
        if(str_starts_with($relative,'products/')){$file=BASE_PATH.'/storage/uploads/'.$relative;if(is_file($file))@unlink($file);}
        audit('delete_product_gallery_image','product',(int)$row['product_id'],['image_id'=>$imageId]);
        flash('success','Gallery image removed.');redirect(url('/products/edit/'.(int)$row['product_id']));
    }

    private function saveProductGalleryUploads(int $productId): void
    {
        if(!isset($_FILES['gallery_images']) || !is_array($_FILES['gallery_images']['name']??null)) return;
        $names=(array)$_FILES['gallery_images']['name'];$tmp=(array)$_FILES['gallery_images']['tmp_name'];$sizes=(array)$_FILES['gallery_images']['size'];$errors=(array)$_FILES['gallery_images']['error'];
        $incoming=0;foreach($errors as $err)if((int)$err!==UPLOAD_ERR_NO_FILE)$incoming++;
        if($incoming===0)return;
        $existing=(int)($this->db->value('SELECT COUNT(*) FROM product_images WHERE product_id=? AND is_active=1',[$productId])??0);
        if($existing+$incoming>12)throw new \RuntimeException('A product can have up to 12 additional gallery images. Remove old images or upload fewer shots.');
        $sort=(int)($this->db->value('SELECT COALESCE(MAX(sort_order),0) FROM product_images WHERE product_id=?',[$productId])??0);
        $dir=BASE_PATH.'/storage/uploads/products';if(!is_dir($dir)&&!mkdir($dir,0775,true)&&!is_dir($dir))throw new \RuntimeException('Could not create product upload folder.');
        foreach($names as $i=>$name){
            $err=(int)($errors[$i]??UPLOAD_ERR_NO_FILE);if($err===UPLOAD_ERR_NO_FILE)continue;if($err!==UPLOAD_ERR_OK)throw new \RuntimeException('One of the gallery images could not be uploaded.');
            $fileTmp=(string)($tmp[$i]??'');if($fileTmp===''||!is_uploaded_file($fileTmp))throw new \RuntimeException('A gallery upload could not be verified.');
            if((int)($sizes[$i]??0)>5*1024*1024)throw new \RuntimeException('Gallery images must be 5 MB or smaller each.');
            $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($fileTmp);$ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;if(!$ext)throw new \RuntimeException('Gallery images must be JPG, PNG or WEBP.');
            $file='gallery_'.$productId.'_'.date('YmdHis').'_'.bin2hex(random_bytes(4)).'.'.$ext;
            if(!move_uploaded_file($fileTmp,$dir.'/'.$file))throw new \RuntimeException('Could not save a gallery image. Check folder permissions.');
            $this->db->insert('product_images',['product_id'=>$productId,'image_path'=>'products/'.$file,'sort_order'=>++$sort,'is_active'=>1]);
        }
    }

    public function label(string $id): void
    {
        $this->guard(); $product=$this->db->row('SELECT p.*,c.name category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.id=?',[(int)$id]);
        if(!$product) throw new \RuntimeException('Product not found.');
        if(empty($product['barcode'])){ $barcode=product_generated_barcode((int)$product['id']); $this->db->query("UPDATE products SET barcode=?,barcode_type='CODE128' WHERE id=?",[$barcode,(int)$product['id']]); $product['barcode']=$barcode; }
        view('catalog/label',['product'=>$product]);
    }

    public function categories(): void
    {
        $this->guard(); $cats=$this->db->rows('SELECT * FROM categories ORDER BY is_active DESC,sort_order,name');
        render('catalog/categories',['title'=>'Categories','categories'=>$cats]);
    }

    public function saveCategory(): void
    {
        $this->guard(); $this->csrf();
        $id=(int)($_POST['id'] ?? 0); $name=trim((string)($_POST['name'] ?? ''));
        if($name==='') throw new \RuntimeException('Category name is required.');
        $duplicate=$this->db->row('SELECT id FROM categories WHERE LOWER(name)=LOWER(?) AND id<>? LIMIT 1',[$name,$id]);
        if($duplicate) throw new \RuntimeException('A category with this name already exists.');
        $data=['name'=>$name,'name_fr'=>trim((string)($_POST['name_fr'] ?? '')) ?: null,'business_scope'=>in_array($_POST['business_scope'] ?? '',['retail','hospitality','both'],true)?$_POST['business_scope']:'both','destination'=>in_array($_POST['destination'] ?? '',['none','bar','kitchen','hookah'],true)?$_POST['destination']:'none','sort_order'=>(int)($_POST['sort_order'] ?? 0),'is_active'=>isset($_POST['is_active'])?1:($id?0:1)];
        if($id) $this->db->update('categories',$data,'id=:id',['id'=>$id]); else $id=$this->db->insert('categories',$data);
        audit('save_category','category',$id); flash('success','Category saved.');
        $return=trim((string)($_POST['return_to']??'')); redirect($return!==''?url($return):url('/categories'));
    }

    public function quickCategory(): void
    {
        $this->guard(); $this->csrf(); $name=trim((string)($_POST['name']??'')); if($name==='') json_response(['ok'=>false,'message'=>'Category name is required.'],422);
        $existing=$this->db->row('SELECT id,name,name_fr FROM categories WHERE LOWER(name)=LOWER(?) LIMIT 1',[$name]);
        if($existing){ if(!$this->db->value('SELECT is_active FROM categories WHERE id=?',[(int)$existing['id']])) $this->db->query('UPDATE categories SET is_active=1 WHERE id=?',[(int)$existing['id']]); json_response(['ok'=>true,'category'=>$existing,'message'=>'Category is ready.']); }
        $id=$this->db->insert('categories',['name'=>$name,'name_fr'=>trim((string)($_POST['name_fr']??''))?:null,'business_scope'=>business_mode()==='hospitality'?'hospitality':'both','destination'=>'none','sort_order'=>0,'is_active'=>1]);
        audit('create_category','category',$id); json_response(['ok'=>true,'category'=>['id'=>$id,'name'=>$name],'message'=>'Category created.']);
    }

    public function recipe(string $id): void
    {
        $this->guard(); $product=$this->db->row('SELECT * FROM products WHERE id=?',[(int)$id]); if(!$product) throw new \RuntimeException('Product not found.');
        $ingredients=$this->db->rows("SELECT id,name,unit FROM products WHERE is_active=1 AND id<>? AND track_stock=1 ORDER BY name",[(int)$id]);
        $recipe=$this->db->rows('SELECT ri.*,p.name ingredient_name,p.unit FROM recipe_items ri JOIN products p ON p.id=ri.ingredient_product_id WHERE ri.menu_product_id=?',[(int)$id]);
        render('catalog/recipe',['title'=>'Recipe','product'=>$product,'ingredients'=>$ingredients,'recipe'=>$recipe]);
    }
    public function addRecipe(): void
    {
        $this->guard(); $this->csrf(); $menu=(int)($_POST['menu_product_id'] ?? 0); $ing=(int)($_POST['ingredient_product_id'] ?? 0); $qty=max(.001,(float)($_POST['quantity_required'] ?? 0));
        $this->db->query('INSERT INTO recipe_items(menu_product_id,ingredient_product_id,quantity_required) VALUES(?,?,?) ON DUPLICATE KEY UPDATE quantity_required=VALUES(quantity_required)',[$menu,$ing,$qty]); redirect(url('/products/recipe/'.$menu));
    }
    public function removeRecipe(): void
    {
        $this->guard(); $this->csrf(); $id=(int)($_POST['id'] ?? 0); $row=$this->db->row('SELECT * FROM recipe_items WHERE id=?',[$id]);
        if($row){$this->db->query('DELETE FROM recipe_items WHERE id=?',[$id]); redirect(url('/products/recipe/'.$row['menu_product_id']));} redirect(url('/products'));
    }
}
