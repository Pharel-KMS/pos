$path = 'D:\pos\assets\css\style.css'
$content = Get-Content -LiteralPath $path -Raw

$old = '.footer-main{padding:48px 0;display:grid;grid-template-columns:1.4fr .8fr 1fr 1fr;gap:46px}.footer .brand-name'

$new = '.footer-main{padding:48px 0;display:grid;grid-template-columns:1.4fr .8fr 1fr 1fr;gap:46px}.footer .brand{display:flex;align-items:center;gap:12px}.footer .brand-name'

if ($content -contains $old) {
    $content = $content -replace [regex]::escape($old), $new
    Set-Content -LiteralPath $path -Value $content -Encoding UTF8
    Write-Host "SUCCESS: Footer brand CSS added"
} else {
    Write-Host "Pattern not found - checking bytes"
    $idx = $content.IndexOf('.footer-main')
    $sample = $content.Substring($idx - 10, 100)
    for ($i = 0; $i -lt $sample.Length; $i++) {
        $c = $sample[$i]
        if ($c -eq "`t") { Write-Host -NoNewline "[TAB]" }
        elseif ($c -eq "`n") { Write-Host -NoNewline "[LF]`n" }
        elseif ($c -eq "`r") { Write-Host -NoNewline "[CR]" }
        else { Write-Host -NoNewline $c }
    }
    Write-Host ""
}
