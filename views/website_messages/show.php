<div class="page-head">
	<div>
		<div class="eyebrow">Website Message</div>
		<h1>
			<?=e($message['name'])?>
			</h1>
			<p class="subtle">
				<?=e(date('d M Y H:i',strtotime($message['created_at'])))?>
			</p>
		</div>
		<span class="status-chip
		<?=e($message['status'])?>
		">
		<?=e(strtoupper($message['status']))?>
	</span>
</div>
<div class="grid-2">
	<section class="card">
		<h3>Message</h3>
		<p style="white-space:pre-wrap">
			<?=e($message['message'])?>
		</p>
	</section>
	<section class="card">
		<h3>Contact</h3>
		<p>
			<strong>
				<?=e($message['name'])?>
			</strong>
			<br>
			<?=e($message['phone']??'')?>
			<?php if($message['email']):?>
			<br>
			<?=e($message['email'])?>
			<?php endif;?>
		</p>
		<?php if($message['customer_id']):?>
		<a class="btn btn-secondary" href="
		<?=e(url('/customers/'.$message['customer_id']))?>
		">OPEN CUSTOMER</a>
		<?php endif;?>
		<?php if($message['status']!=='resolved'):?>
		<form method="post" action="
		<?=e(url('/website-messages/'.$message['id'].'/resolve'))?>
		" style="margin-top:12px">
		<?=csrf_field()?>
		<button class="btn btn-primary">
			<?=ui_icon('check-circle')?>
			MARK RESOLVED</button>
		</form>
		<?php endif;?>
	</section>
</div>
