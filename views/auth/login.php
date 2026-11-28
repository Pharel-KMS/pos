<!doctype html>
<html lang="
<?=e(language())?>
">
<head>
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<meta charset="utf-8">
	<meta name="csrf-token" content="
	<?=e(csrf_token())?>
	">
	<meta name="smartpos-base" content="
	<?=e(base_url())?>
	">
	<meta name="smartpos-beep" content="
	<?=e(asset('audio/Beep.wav'))?>
	">
	<link rel="icon" type="image/png" sizes="32x32" href="
	<?=e(asset('icons/favicon-32.png'))?>
	">
	<link rel="apple-touch-icon" sizes="180x180" href="
	<?=e(asset('icons/apple-touch-icon.png'))?>
	">
	<link rel="stylesheet" href="
	<?=e(asset('css/style.css?v=1'))?>
	">
	<title>Sign in Â·
	<?=e(setting('business_name','Smart POS'))?>
</title>
</head>
<body data-pos-sounds="
<?=e(setting('pos_sounds','1'))?>
">
<div class="login-page">
	<div class="login-box">
		<div class="login-logo">
			<?php if($logo=business_logo_url()):?>
			<img class="login-business-logo" width="64" height="64" src="
			<?=e($logo)?>
			" alt="
			<?=e(setting('business_name','Your Business'))?>
			logo">
			<?php endif;?>
			<strong>
				<?=e(setting('business_name','Your Business'))?>
			</strong>
			<div>Smart POS</div>
		</div>
		<?php if($m=flash('error')):?>
		<div class="flash-error" data-feedback-type="error" style="padding:12px;border-radius:12px;margin-bottom:12px">
			<?=e($m)?>
		</div>
		<?php endif;?>
		<form class="card" method="post" action="
		<?=e(url('/login'))?>
		">
		<?=csrf_field()?>
		<div class="section-title">Welcome back</div>
		<div class="field">
			<label>Email</label>
			<input type="email" name="email" autocomplete="username" required autofocus></div>
			<div class="field" style="margin-top:12px">
				<label>Password</label>
				<input type="password" name="password" autocomplete="current-password" required></div>
				<button class="btn btn-primary btn-block" style="margin-top:18px">SIGN IN</button>
				<p class="muted" style="text-align:center;margin-bottom:0">One Smart POS Â· the right workspace for your job</p>
			</form>
			<div class="login-credit">
				<span>Â©
				<?=e(date('Y'))?>
				Smart POS.
				<?=language()==='fr'?'Tous droits rÃ©servÃ©s.':'All rights reserved.'?>
			</span>
			<span>
				<?=language()==='fr'?'DÃ©veloppÃ© par':'Developed by'?>
			</span>
		</div>
	</div>
</div>
<div id="smartposFeedback" class="feedback-toast" role="status" aria-live="polite"></div>
<script>window.SMARTPOS_LANG=
<?=json_encode(language(),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>
;window.SMARTPOS_I18N=
<?=json_encode(smartpos_js_translation_payload(),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>
;</script>
<script src="
<?=e(asset('js/script.js'))?>
"></script>
</body>
</html>
