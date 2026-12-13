param([Parameter(Mandatory)][string]$Deck)
$ErrorActionPreference = 'Stop'
Set-Location (Resolve-Path "$PSScriptRoot/..")
$source = (Resolve-Path -LiteralPath $Deck).Path
if ((Get-FileHash -LiteralPath $source).Hash -ne 'FC85299BCD05BE545EEA82B50DFE8370C2661758466CB4A78DF12067A1BFB53E') {
    throw 'PPTX berbeda dari MS60 Refactor Navigasi.'
}
$out = (New-Item -ItemType Directory -Force storage/app/private/books/ms60-ebook).FullName
Add-Type -AssemblyName System.Drawing
$ppt = New-Object -ComObject PowerPoint.Application
$doc = $ppt.Presentations.Open($source, -1, 0, 0)
try {
    for ($i = 1; $i -le 32; $i++) {
        $spread = "$out/spread.tmp.png"
        $doc.Slides.Item($i).Export($spread, 'PNG', 2400, 1680)
        $bitmap = [Drawing.Bitmap]::new($spread)
        try {
            foreach ($side in 0,1) {
                $page = 2*$i-4+$side
                if ($i -eq 1 -and $side -eq 1) { $page = 0 }
                if (($page -lt 1 -and $i -ne 1) -or $page -lt 0 -or $page -gt 60) { continue }
                $crop = $bitmap.Clone([Drawing.Rectangle]::new(($side*1200),0,1200,1680), $bitmap.PixelFormat)
                try { $crop.Save("$out/$page.png", [Drawing.Imaging.ImageFormat]::Png) }
                finally { $crop.Dispose() }
            }
        } finally { $bitmap.Dispose() }
    }
} finally { $doc.Close() }
Remove-Item -LiteralPath $spread
python scripts/extract-ms60-ebook.py $source | Set-Content -Encoding utf8NoBOM "$out/pages.json"
if ($LASTEXITCODE) { throw 'Gagal membaca tautan PPTX.' }

