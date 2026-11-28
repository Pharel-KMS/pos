<div class="page-head">
	<div>
		<h1>
			<?=e($other['name'])?>
			</h1>
			<p class="subtle">
				<?=e(ucfirst($other['role']))?>
			</p>
		</div>
		<a class="btn btn-secondary" href="
		<?=e(url('/messages'))?>
		">ALL MESSAGES</a>
	</div>
	<div class="card" style="max-width:820px;margin:auto">
		<div class="message-thread">
			<?php foreach($messages as $m): $mine=(int)$m['sender_id']===(int)(current_user()['id']??0);?>
			<div class="message-bubble
			<?=$mine?'mine':''?>
			">
			<strong>
				<?=e($mine?'You':$m['sender_name'])?>
			</strong>
			<div>
				<?=nl2br(e($m['body']))?>
			</div>
			<small>
				<?=e($m['created_at'])?>
			</small>
		</div>
		<?php endforeach;?>
	</div>
	<form method="post" action="
	<?=e(url('/messages/send'))?>
	" style="margin-top:16px">
	<?=csrf_field()?>
	<input type="hidden" name="recipient_id" value="
	<?=$other['id']?>
	">
	<div class="field">
		<textarea required name="body" placeholder="Type a messageâ€¦"></textarea>
	</div>
	<button class="btn btn-primary">SEND</button>
</form>
</div>
