<div class="page-head"><div><div class="eyebrow">Products</div><h1><?=e($product?'Edit Product':'Add Product')?></h1><p class="subtle"><?=e($product?'Change only what you need. Product code stays linked to this product.':'Enter the basic selling details. Smart POS creates the barcode and QR code automatically when you save.')?></p></div><div class="actions"><?php if($product):?><a class="btn btn-secondary" target="_blank" href="<?=e(url('/products/label/'.$product['id']))?>"><?=ui_icon('qr-code')?> PRINT CODE</a><?php endif;?><a class="btn btn-secondary" href="<?=e(url('/products'))?>">BACK</a></div></div>

<?php if($product && !empty($product['barcode'])):?><div class="card product-code-summary"><div><div class="section-title" style="margin-top:0">Product code</div><strong class="product-code-value"><?=e($product['barcode'])?></strong><div class="muted">Generated automatically and used by the Sell scanner.</div></div><div class="product-code-mini"><?=code128_svg((string)$product['barcode'],36,1)?></div></div><?php endif;?>

<style>#hair-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}#hair-fields > .field{grid-column:span 1}@media(max-width:900px){#hair-fields{grid-template-columns:1fr}}</style><form class="card form-card product-simple-form" method="post" enctype="multipart/form-data" action="<?=e(url('/products/save'))?>"><?=csrf_field()?><input type="hidden" name="id" value="<?=e($product['id']??0)?>">
  <div class="product-form-section"><h3>1. Product</h3><div class="form-grid">
    <div class="field"><label>Product name</label><input name="name" required value="<?=e($product['name']??'')?>" placeholder="Example: Coca-Cola 1.5L"><small class="field-help">The name cashiers and storekeepers will see.</small></div>
    <div class="field"><label>Category</label><div class="category-select-row"><select name="category_id" id="productCategory" data-hair-toggle="1"><option value="">Uncategorized</option><?php foreach($categories as $c):?><option value="<?=e($c['id'])?>" <?=($product['category_id']??'')==$c['id']?'selected':''?>><?=e($c['name'])?></option><?php endforeach;?></select><button class="btn btn-secondary btn-sm" type="button" data-quick-category-toggle><?=ui_icon('plus')?> CATEGORY</button></div><small class="field-help">Examples: FOOD, DRINKS, GROCERIES. Categories appear on the Sell/POS page.</small></div>
    <div id="hair-fields" class="hair-fields" style="display:none; margin-top:3px; padding-top:4px; grid-column:1/-1;">
    <div class="field"><label>Qualité de cheveux</label><select name="quality_id"><option value="">Non spécifié</option><?php foreach($qualities as $q):?><option value="<?=e($q['id'])?>" <?=($product['quality_id']??'')==$q['id']?'selected':''?>><?=e($q['name'])?></option><?php endforeach;?></select><small class="field-help">Raw Hair, Virgin Hair, Remy Hair, etc.</small></div>
    <div class="field"><label>Taille / Longueur</label><select name="length_id"><option value="">Non spécifié</option><?php foreach($lengths as $l):?><option value="<?=e($l['id'])?>" <?=($product['length_id']??'')==$l['id']?'selected':''?>><?=e($l['name'])?></option><?php endforeach;?></select><small class="field-help">06" à 40" par pas de 2.</small></div>
    <div class="field"><label>Type de Lace</label><select name="lace_type_id"><option value="">Non spécifié</option><?php foreach($laceTypes as $lt):?><option value="<?=e($lt['id'])?>" <?=($product['lace_type_id']??'')==$lt['id']?'selected':''?>><?=e($lt['name'])?></option><?php endforeach;?></select><small class="field-help">Closure, Frontal, Full Lace, Sans Lace, Bundles.</small></div>
    <div class="field"><label>Couleur / Nuance</label><select name="color_id" class="color-pastille-select"><option value="">Non spécifié</option><?php foreach($colors as $c):?><option value="<?=e($c['id'])?>" <?=($product['color_id']??'')==$c['id']?'selected':''?> style="background:<?=e($c['color_code']??'#cccccc')?>; color: #ffffff; border-left: 4px solid <?=e($c['color_code']??'#cccccc')?>;"><?=e($c['name_pos'])?> (<?=e($c['usinier_code'])?>)</option><?php endforeach;?></select><small class="field-help">Nuancier avec pastille visuelle.</small></div>
    </div>

    <div class="field full quick-category-create" data-quick-category-box hidden><div class="quick-category-inner"><div class="field"><label>New category name</label><input type="text" data-quick-category-name placeholder="Example: Drinks"></div><div class="field"><label>French name (optional)</label><input type="text" data-quick-category-name-fr placeholder="Example: Boissons"></div><button class="btn btn-primary" type="button" data-quick-category-save>CREATE CATEGORY</button></div></div>
    <div class="field"><label>Product picture</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp" capture="environment"><small class="field-help">A clear photo helps the cashier identify the product quickly.</small><?php if($product):?><img src="<?=e(product_card_image($product['image_path']??null))?>" alt="Product image" class="product-form-image"><?php endif;?></div>
    <div class="field"><label>Multiple product shots</label><input type="file" name="gallery_images[]" accept="image/jpeg,image/png,image/webp" multiple><small class="field-help">Upload up to 12 different angles. These photos automatically slide on the website product cards and product detail page.</small></div>
    <div class="field"><label>Unit</label><input name="unit" value="<?=e($product['unit']??'unit')?>" placeholder="unit"><small class="field-help">How you count it: unit, bottle, pack, kg, plate, carton…</small></div>
  </div></div>

  <div class="product-form-section"><h3>2. Price</h3><div class="form-grid">
    <div class="field"><label>Selling price</label><input type="number" min="0" step="0.01" name="sale_price" value="<?=e($product['sale_price']??0)?>" required><small class="field-help">The price the customer pays.</small></div>
    <div class="field"><label>Cost price</label><input type="number" min="0" step="0.01" name="cost_price" value="<?=e($product['cost_price']??0)?>"><small class="field-help">What the business pays to buy or make one unit. Used for profit reports.</small></div>
  </div></div>

  <div class="product-form-section"><h3>3. Stock</h3><label class="check-row"><span><strong>Track stock</strong><small class="field-help">Turn off only for services or items where quantity should not be controlled.</small></span><input type="checkbox" name="track_stock" <?=($product===null||(int)($product['track_stock']??0)===1)?'checked':''?>></label><div class="form-grid" style="margin-top:10px">
    <?php if(!$product):?><div class="field"><label>Opening quantity</label><input type="number" min="0" step="0.001" name="opening_stock" value="0"><small class="field-help">How many you already have now. You can also leave 0 and use Receive Stock later.</small></div><div class="field"><label>Stock place</label><select name="opening_location_id"><?php foreach($locations as $l):?><option value="<?=e($l['id'])?>" <?=!empty($l['is_default'])?'selected':''?>><?=e($l['name'])?></option><?php endforeach;?></select><small class="field-help">Where the opening quantity is physically kept.</small></div><?php endif;?>
    <div class="field"><label>Low stock alert</label><input type="number" min="0" step="0.001" name="low_stock_threshold" value="<?=e($product['low_stock_threshold']??10)?>"><small class="field-help">Smart POS warns you when available quantity reaches this level.</small></div>
  </div></div>

  <div class="product-form-section"><h3>Website / Online Store</h3><p class="subtle">Products use the same POS price and live stock. Add customer-friendly details and multiple angles here.</p><label class="check-row"><span><strong>Show on website</strong><small class="field-help">Hide only items that must remain POS-only.</small></span><input type="checkbox" name="website_visible" <?=($product===null||(int)($product['website_visible']??1)===1)?'checked':''?>></label><label class="check-row"><span><strong>Feature on homepage</strong><small class="field-help">Highlights this product in the homepage collection.</small></span><input type="checkbox" name="website_featured" <?=(int)($product['website_featured']??0)===1?'checked':''?>></label><div class="form-grid" style="margin-top:10px"><div class="field full"><label>Website description</label><textarea name="website_description" rows="4" placeholder="Describe the product, material, style, benefits, origin, etc."><?=e($product['website_description']??'')?></textarea><small class="field-help">Shown below the product name and on the detail page.</small></div><div class="field full"><label>Specifications / product details</label><textarea name="website_specs" rows="5" placeholder="Example:&#10;Length: 22 inches&#10;Material: 100% human hair&#10;Color: Brown Orange&#10;Density: 180%"><?=e($product['website_specs']??'')?></textarea><small class="field-help">Use one specification per line. These details appear clearly on the website.</small></div><div class="field"><label>Website display order</label><input type="number" name="website_sort_order" value="<?=e($product['website_sort_order']??0)?>"><small class="field-help">Lower numbers appear first.</small></div></div>
  <?php if($product && !empty($gallery)):?><div class="product-gallery-admin"><div class="section-title">Current extra product shots</div><div class="product-gallery-admin-grid"><?php foreach($gallery as $img):?><div class="product-gallery-admin-item"><img src="<?=e(product_card_image($img['image_path']))?>" alt="Product shot"><button type="submit" form="deleteGallery<?=e($img['id'])?>" class="btn btn-danger btn-sm" onclick="return confirm('Remove this product shot?')">REMOVE</button></div><?php endforeach;?></div></div><?php endif;?></div>

  <details class="product-advanced"><summary><?=ui_icon('sliders')?> More product options</summary><div class="form-grid" style="margin-top:14px">
    <div class="field"><label>French name</label><input name="name_fr" value="<?=e($product['name_fr']??'')?>"><small class="field-help">Optional French product name.</small></div>
    <div class="field"><label>Type</label><select name="item_type"><?php foreach(['retail'=>'Retail Product','menu'=>'Menu Item','ingredient'=>'Ingredient','service'=>'Service'] as $k=>$v):?><option value="<?=e($k)?>" <?=($product['item_type']??'retail')===$k?'selected':''?>><?=e($v)?></option><?php endforeach;?></select><small class="field-help">Retail Product for normal shop items; Menu Item for prepared food/drinks; Ingredient for recipes; Service for non-stock work.</small></div>
    <div class="field"><label>SKU</label><input name="sku" value="<?=e($product['sku']??'')?>"><small class="field-help">Optional internal code. Leave blank if you do not use SKU numbers.</small></div>
    <div class="field"><label>Brand</label><input name="brand" value="<?=e($product['brand']??'')?>"><small class="field-help">Optional manufacturer or brand name.</small></div>
    <div class="field"><label>Custom barcode (optional)</label><input name="barcode" value="<?=e($product['barcode']??'')?>" placeholder="Leave blank to generate automatically"><small class="field-help">Normally leave this blank. Smart POS creates a unique code automatically. Enter a manufacturer barcode only when you need to keep that existing code.</small></div>
    <div class="field"><label>Warranty (days)</label><input type="number" min="0" name="warranty_days" value="<?=e($product['warranty_days']??0)?>"><small class="field-help">Use 0 when the product has no warranty tracking.</small></div>
    <div class="field"><label>Tax rate (%)</label><input type="number" min="0" step="0.001" name="tax_rate" value="<?=e($product['tax_rate']??0)?>"><small class="field-help">Optional product tax percentage. Leave 0 when tax is not used.</small></div>
    <div class="field"><label>Tax method</label><select name="tax_method"><option value="inclusive" <?=($product['tax_method']??'inclusive')==='inclusive'?'selected':''?>>Included in price</option><option value="exclusive" <?=($product['tax_method']??'inclusive')==='exclusive'?'selected':''?>>Added to price</option></select><small class="field-help">Inclusive means the selling price already contains tax.</small></div>
  </div><label class="check-row"><span><strong>Not for selling</strong><small class="field-help">Use this for ingredients or internal items that cashiers must not sell directly.</small></span><input type="checkbox" name="not_for_sale" <?=(int)($product['not_for_sale']??0)===1?'checked':''?>></label><label class="check-row"><span><strong>Track IMEI / serial number</strong><small class="field-help">Use this for phones, electronics or unique items where each unit has its own serial number.</small></span><input type="checkbox" name="track_serial" <?=(int)($product['track_serial']??0)===1?'checked':''?>></label><label class="check-row"><span><strong>Track expiry dates</strong><small class="field-help">Use this for food, medicine or other products where expiry dates matter.</small></span><input type="checkbox" name="expiry_tracking" <?=(int)($product['expiry_tracking']??0)===1?'checked':''?>></label><label class="check-row"><span><strong>Active</strong><small class="field-help">Turn this off to hide the product without deleting its history.</small></span><input type="checkbox" name="is_active" <?=($product===null||(int)($product['is_active']??0)===1)?'checked':''?>></label></details>

  <button class="btn btn-primary btn-block" style="margin-top:16px"><?=ui_icon('check-circle')?> <?=e($product?'SAVE CHANGES':'SAVE PRODUCT & GENERATE CODE')?></button>
</form>

<?php if($product && !empty($gallery)):?><?php foreach($gallery as $img):?><form id="deleteGallery<?=e($img['id'])?>" method="post" action="<?=e(url('/products/gallery/delete/'.$img['id']))?>" style="display:none"><?=csrf_field()?>

</form><?php endforeach;?><?php endif;?>
<script>
// Afficher/masquer les champs cheveux selon la catégorie sélectionnée
function toggleHairFields() {
  const catSelect = document.getElementById('productCategory');
  const hairFields = document.getElementById('hair-fields');
  if (!catSelect || !hairFields) return;
  const selectedOption = catSelect.options[catSelect.selectedIndex];
  const isHair = selectedOption.text.toLowerCase().includes('cheveu');
  hairFields.style.display = isHair ? 'grid' : 'none';
}

// Écouter le changement
document.addEventListener('DOMContentLoaded', function() {
  const catSelect = document.getElementById('productCategory');
  if (catSelect) {
    catSelect.addEventListener('change', toggleHairFields);
    // État initial
    toggleHairFields();
  }
});
</script>








