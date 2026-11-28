# Script de formatage CSS : restructure un fichier CSS minifié sur plusieurs lignes avec des tabulations
$ErrorActionPreference = "Stop"

$cssPath = "d:\pos\assets\css\style.css"

if (-not (Test-Path $cssPath)) {
    Write-Host "FICHIER INTROUVABLE: $cssPath" -ForegroundColor Red
    exit 1
}

function Format-CssContent {
    param([string]$Content)

    $sb = New-Object System.Text.StringBuilder
    $indent = 0
    $line = New-Object System.Text.StringBuilder
    $inString = $false
    $stringChar = $null
    $inComment = $false
    $i = 0
    $len = $Content.Length

    while ($i -lt $len) {
        $c = $Content[$i]

        # --- À l'intérieur d'un commentaire /* ... */
        if ($inComment) {
            $line.Append($c)
            if ($c -eq '*' -and $i + 1 -lt $len -and $Content[$i + 1] -eq '/') {
                $line.Append('/')
                $inComment = $false
                $i += 2
                continue
            }
            $i++
            continue
        }

        # --- Début de commentaire
        if ($c -eq '/' -and $i + 1 -lt $len -and $Content[$i + 1] -eq '*') {
            # Flush la ligne en cours avant le commentaire
            $trimmed = $line.ToString().Trim()
            if ($trimmed) {
                $sb.Append(("`t" * $indent) + $trimmed + "`n")
                $line.Clear()
            }
            $line.Append('/*')
            $inComment = $true
            $i += 2
            continue
        }

        # --- À l'intérieur d'une chaîne de caractères
        if ($inString) {
            $line.Append($c)
            if ($c -eq $stringChar -and ($i -eq 0 -or $Content[$i - 1] -ne '\')) {
                $inString = $false
            }
            $i++
            continue
        }

        # --- Début de chaîne
        if ($c -eq '"' -or $c -eq "'") {
            $inString = $true
            $stringChar = $c
            $line.Append($c)
            $i++
            continue
        }

        # --- Accolade ouvrante
        if ($c -eq '{') {
            $trimmed = $line.ToString().Trim()
            if ($trimmed) {
                $sb.Append(("`t" * $indent) + $trimmed + " {`n")
            } else {
                $sb.Append(("`t" * $indent) + "{`n")
            }
            $line.Clear()
            $indent++
            $i++
            continue
        }

        # --- Accolade fermante
        if ($c -eq '}') {
            $trimmed = $line.ToString().Trim()
            if ($trimmed) {
                $sb.Append(("`t" * $indent) + $trimmed + "`n")
                $line.Clear()
            }
            $indent--
            if ($indent -lt 0) { $indent = 0 }
            $sb.Append(("`t" * $indent) + "}`n")
            $i++
            continue
        }

        # --- Point-virgule (séparateur de propriété)
        if ($c -eq ';') {
            $line.Append(';')
            $sb.Append(("`t" * $indent) + $line.ToString().Trim() + "`n")
            $line.Clear()
            $i++
            continue
        }

        $line.Append($c)
        $i++
    }

    # Reste de ligne
    $trimmed = $line.ToString().Trim()
    if ($trimmed) {
        $sb.Append(("`t" * $indent) + $trimmed)
    }

    return $sb.ToString()
}

$content = [System.IO.File]::ReadAllText($cssPath, [System.Text.Encoding]::UTF8)
$original = $content
$formatted = Format-CssContent $content

if ($formatted -ne $original) {
    [System.IO.File]::WriteAllText($cssPath, $formatted, [System.Text.Encoding]::UTF8)
    Write-Host "FORMATTED: $cssPath" -ForegroundColor Green
} else {
    Write-Host "UNCHANGED: $cssPath" -ForegroundColor Gray
}

Write-Host "Terminé." -ForegroundColor Cyan