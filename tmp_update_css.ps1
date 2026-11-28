$path = 'D:\pos\views\layouts\app.php'
$content = Get-Content -LiteralPath $path -Raw
$oldPattern = '<link rel="stylesheet" href="[^"]*css/app\.css[^"]*"><link rel="stylesheet" href="[^"]*css/topbar-fix\.css[^"]*"><link rel="stylesheet" href="[^"]*css/sidebar-fix\.css[^"]*">'
$newTag = '<link rel="stylesheet" href="<?=e(asset('"'"'css/style.css?v=1'"'"'))?>>'
if ($content -match [regex]::escape($oldPattern)) {
    $content = $content -replace [regex]::escape($oldPattern), $newTag
    Set-Content -LiteralPath $path -Value $content -Encoding UTF8
    Write-Output "app.php mis à jour avec style.css"
} else {
    Write-Output "Pattern CSS non trouvé, tentative de remplacement individuel"
    $content = $content -replace '<link rel="stylesheet" href="[^"]*css/app\.css[^"]*">', ''
    $content = $content -replace '<link rel="stylesheet" href="[^"]*css/topbar-fix\.css[^"]*">', ''
    $content = $content -replace '<link rel="stylesheet" href="[^"]*css/sidebar-fix\.css[^"]*">', ''
    $content = $content -replace '(<link rel="manifest" href=[^>]+>)', '$1' + "`n<link rel=`"stylesheet`" href=`"<?=e(asset(`"css/style.css?v=1`"))?>`">`"
    Set-Content -LiteralPath $path -Value $content -Encoding UTF8
    Write-Output "app.php mis à jour (remplacement individuel)"
}
