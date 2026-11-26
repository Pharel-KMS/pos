<div class="page-head"><div><div class="eyebrow">Who needs attention?</div><h1>Customer Care</h1><p class="subtle">Contact → reward / resolve → record result → next.</p></div></div>
<?php if(setting('birthday_reminders','1')==='1'):?>
<div class="section-title">Birthday reminders · next <?=e($birthdayDays)?> day<?=((int)$birthdayDays===1?'':'s')?></div>
<div class="card list birthday-list">
<?php foreach($birthdays as $c):?>
<div class="list-row birthday-row <?=((int)$c['days_until']===0?'birthday-today':'')?>">
  <div class="birthday-person">
    <strong class="inline-icon-label"><?=ui_icon('cake')?> <span><?=e($c['name'])?></span></strong>
    <div class="muted"><?=e($c['phone']??'')?><?=!empty($c['phone'])&&!empty($c['email'])?' · ':''?><?=e($c['email']??'')?></div>
    <div class="birthday-date"><?=e(date('D, d M',strtotime($c['next_birthday'])))?><?=((int)$c['turning_age']>0?' · Turns '.e($c['turning_age']):'')?></div>
  </div>
  <div class="birthday-actions"><span class="birthday-when <?=((int)$c['days_until']===0?'today':'')?>"><?=e($c['reminder_label'])?></span><a class="btn btn-secondary" href="<?=e(url('/customers/'.$c['id']))?>">CONTACT</a></div>
</div>
<?php endforeach;?>
<?php if(!$birthdays):?><div class="empty"><div class="tick"><?=ui_icon('cake')?></div>No customer birthdays in the next <?=e($birthdayDays)?> day<?=((int)$birthdayDays===1?'':'s')?>.</div><?php endif;?>
</div>
<?php endif;?>
<div class="section-title">Open follow-ups</div><div class="card list"><?php foreach($tasks as $t):?><div class="list-row"><div><strong><?=e($t['title'])?></strong><div class="muted"><?=e($t['customer_name']??'General')?> · <?=e($t['details']??'')?><?=!empty($t['due_date'])?' · Due '.e($t['due_date']):''?></div></div><form method="post" action="<?=e(url('/customer-care/complete'))?>"><?=csrf_field()?><input type="hidden" name="id" value="<?=e($t['id'])?>"><input type="hidden" name="result_note" value="Completed"><button class="btn btn-primary">RESOLVE</button></form></div><?php endforeach;?><?php if(!$tasks):?><div class="empty"><div class="tick"><?=ui_icon('check-circle')?></div>No customer follow-ups waiting.</div><?php endif;?></div>
<?php if($inactive):?><div class="section-title">Regulars to check on</div><div class="card list"><?php foreach($inactive as $c):?><div class="list-row"><div><strong><?=e($c['name'])?></strong><div class="muted">Last visit <?=e($c['last_visit_at'])?></div></div><a class="btn btn-secondary" href="<?=e(url('/customers/'.$c['id']))?>">CONTACT</a></div><?php endforeach;?></div><?php endif;?>
