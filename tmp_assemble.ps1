
$path = "D:\pos\views\layouts\app.php"
$content = Get-Content -LiteralPath $path -Raw
$head = Get-Content -LiteralPath "D:\pos\tmp_head.txt" -Raw
$header = Get-Content -LiteralPath "D:\pos\tmp_header.txt" -Raw
$rest = Get-Content -LiteralPath "D:\pos\tmp_rest.txt" -Raw
$content = $content + "`n" + $head + "`n" + $header + "`n" + $rest
Set-Content -LiteralPath $path -Value $content -Encoding UTF8
Write-output "Fichier assemblé"
