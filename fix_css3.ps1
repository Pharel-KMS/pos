$path = 'D:\pos\assets\css\style.css'
$content = Get-Content -LiteralPath $path -Raw

# Find .footer-main{...} pattern and add .footer .brand after it
# The pattern uses semicolons and braces without spaces
$oldPart = '.footer-main{padding:48px 0;display:grid;grid-template-columns:1.4fr .8fr 1fr 1fr;gap:46px}'

if ($content -contains $oldPart) {
    # Find position after the closing brace of .footer-main
    $startIdx = $content.IndexOf($oldPart)
    $openIdx = $content.IndexOf('{', $startIdx)
    # Find matching closing brace
    $depth = 1
    $i = $openIdx + 1
    while ($depth -gt 0 -and $i -lt $content.Length) {
        if ($content[$i] -eq '{') { $depth++ }
        if ($content[$i] -eq '}') { $depth-- }
        $i++
    }
    $endIdx = $i - 1  # position of closing brace
    
    # Build new CSS to insert
    $newCSS = '.footer .brand{display:flex;align-items:center;gap:12px}'
    
    # Insert after closing brace
    $newContent = $content.Substring(0, $endIdx + 1) + $newCSS + $content.Substring($endIdx + 1)
    Set-Content -LiteralPath $path -Value $newContent -Encoding UTF8
    Write-Host "SUCCESS: Footer brand CSS added"
} else {
    Write-Host "Pattern not found"
    # Debug
    $idx = $content.IndexOf('.footer-main')
    Write-Host "Found at: $idx"
    if ($idx -ge 0) {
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
}
