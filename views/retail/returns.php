<div class="page-head"><div><h1>Returns</h1><p class="subtle">Find the original receipt and request a return. Money is only returned after Admin, Manager or Accountant approval.</p></div><a class="btn btn-secondary" href="<?=e(url('/refunds'))?>">APPROVAL QUEUE</a></div>
<form class="card form-card" method="get" action="<?=e(base_url('index.php'))?>"><input type="hidden" name="route" value="/returns"><div class="field"><label>Receipt / Sale Code</label><input name="code" value="<?=e($code)?>" placeholder="SALE-..."></div><button class="btn btn-primary" style="margin-top:12px">FIND SALE</button></form>
<?php if($sale):?>
<form class="card" style="margin-top:16px" method="post" action="<?=e(url('/returns/process'))?>"><?=csrf_field()?><input type="hidden" name="sale_id" value="<?=e($sale['id'])?>">
  <div class="split"><div><h3><?=e($sale['sale_code'])?> · <?=e(money($sale['total']))?></h3><p class="muted">Select items being returned. Pending requests are reserved so they cannot be requested twice.</p></div><span class="badge orange">APPROVAL REQUIRED</span></div>
  <div class="scroll-x"><table class="data-table"><thead><tr><th>Item</th><th>Sold</th><th>Returned</th><th>Pending approval</th><th>Available</th><th>Return now</th></tr></thead><tbody>
  <?php foreach($items as $i): $available=max(0,(float)$i['qty']-(float)$i['returned_qty']-(float)($i['requested_qty']??0)); ?><tr><td><?=e($i['product_name'])?></td><td><?=e(format_qty($i['qty']))?></td><td><?=e(format_qty($i['returned_qty']))?></td><td><?=e(format_qty($i['requested_qty']??0))?></td><td><strong><?=e(format_qty($available))?></strong></td><td><input style="width:90px" type="number" min="0" step="1" max="<?=e($available)?>" name="qty[<?=e($i['id'])?>]" value="0" <?=$available<=0?'disabled':''?>></td></tr><?php endforeach;?>
  </tbody></table></div>
  <div class="form-grid" style="margin-top:12px"><label class="check-row"><span>Return selected items to stock</span><input type="checkbox" name="restock" checked></label><div class="field"><label>Reason for return / refund</label><textarea name="reason" required placeholder="Why is the customer returning these items?"></textarea></div></div>
  <button class="btn btn-danger" style="margin-top:12px">REQUEST RETURN / REFUND</button>
</form>
<?php elseif($code!==''):?><div class="card empty">Sale not found or cannot be returned.</div><?php endif;?>
