<!doctype html>
<html>
	<head>
		<link rel="icon" type="image/png" sizes="32x32" href="
		<?=e(asset('icons/favicon-32.png'))?>
		">
		<meta name="viewport" content="width=device-width,initial-scale=1">
		<link rel="stylesheet" href="
		<?=e(asset('css/style.css?v=1'))?>
		">
		<title>
			<?=e($title??'Smart POS')?>
		</title>
	</head>
	<body>
		<main class="workspace">
			<div class="card empty">
				<div class="tick">!</div>
				<h1>
					<?=e($title??'Something went wrong')?>
					</h1>
					<p>
						<?=e($message??'Something went wrong. Your work has not intentionally been discarded.')?>
					</p>
					<div class="actions" style="justify-content:center">
						<a class="btn btn-primary" href="javascript:history.back()">Try Again</a>
						<a class="btn btn-secondary" href="
						<?=e(url('/dashboard'))?>
						">Home</a>
					</div>
				</div>
				<div class="standalone-credit">
					<span>Â©
					<?=e(date('Y'))?>
					Smart POS.
					<?=language()==='fr'?'Tous droits rÃ©servÃ©s.':'All rights reserved.'?>
				</span>
				<span>
					<?=language()==='fr'?'DÃ©veloppÃ© par':'Developed by'?>
				</span>
			</div>
		</main>
	</body>
</html>
