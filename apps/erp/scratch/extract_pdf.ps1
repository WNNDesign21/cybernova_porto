
$pdfPath = Join-Path $PSScriptRoot "..\Kelengkapan Data\Perbaikan\Daftar Revisi & Spesifikasi Kebutuhan Sistem.pdf"
Write-Host "File exists: $(Test-Path $pdfPath)"
Write-Host "Path: $pdfPath"

if (Test-Path $pdfPath) {
    $bytes = [System.IO.File]::ReadAllBytes($pdfPath)
    $enc = [System.Text.Encoding]::GetEncoding("ISO-8859-1")
    $content = $enc.GetString($bytes)
    
    # Extract text blocks between BT...ET
    $btPattern = [regex]'(?s)BT\s(.*?)ET'
    $btMatches = $btPattern.Matches($content)
    
    foreach ($bm in $btMatches) {
        $block = $bm.Groups[1].Value
        # Extract parenthesized strings (text in PDF)
        $tPattern = [regex]'\(([^)\\]|\\[^)]*)*\)'
        $tMatches = $tPattern.Matches($block)
        foreach ($t in $tMatches) {
            $text = $t.Value -replace '^\(', '' -replace '\)$', ''
            if ($text.Trim().Length -gt 0) {
                Write-Host $text
            }
        }
    }
}
