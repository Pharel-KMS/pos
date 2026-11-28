<div class="page-head">
	<div>
		<h1>Messages</h1>
		<p class="subtle">Internal staff messages from Midnight Terminal, kept inside Smart POS.</p>
	</div>
</div>
<div class="grid grid-2">
	<div class="card">
		<h3>Start a Conversation</h3>
		<form method="post" action="
		<?=e(url('/messages/send'))?>
		">
		<?=csrf_field()?>
		<div class="field">
			<label>To</label>
			<select required name="recipient_id">
				<option value="">Choose staff</option>
				<?php foreach($users as $u):?>
				<option value="
				<?=$u['id']?>
				">
				<?=e($u['name'].' Â· '.$u['role'])?>
			</option>
			<?php endforeach;?>
		</select>
	</div>
	<div class="field">
		<label>Message</label>
		<textarea required name="body"></textarea>
	</div>
	<button class="btn btn-primary">SEND</button>
</form>
</div>
<div class="card">
	<h3>Conversations</h3>
	<div class="list">
		<?php foreach($threads as $t):?>
		<a class="list-row" style="text-decoration:none;color:inherit" href="
		<?=e(url('/messages/'.$t['other_id']))?>
		">
		<div>
			<strong>
				<?=e($t['name'])?>
			</strong>
			<div class="muted">
				<?=e($t['role'].' Â· '.$t['last_at'])?>
			</div>
		</div>
		<div>
			<?php if($t['unread']):?>
			<span class="badge red">
				<?=e($t['unread'])?>
				unread</span>
				<?php else:?>
				<span class="badge">Open</span>
				<?php endif;?>
			</div>
		</a>
		<?php endforeach;?>
		<?php if(!$threads):?>
		<div class="empty">No conversations yet.</div>
		<?php endif;?>
	</div>
</div>
</div>
