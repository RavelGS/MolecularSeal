param([Parameter(Mandatory)][string]$Deck)

. "$PSScriptRoot/local.ps1"
$source = (Resolve-Path -LiteralPath $Deck).Path
if ((Get-FileHash -LiteralPath $source).Hash -ne '9ADDA5F157AE56221D43AA6A2882E72C8B84B777C15F9B5C6A3A093E0A38DE8E') {
    throw 'PPTX berbeda dari MS60 Verifikasi Kasus. Periksa tata letak dan kunci sebelum impor.'
}
Add-Type -AssemblyName System.Drawing
$out = (New-Item -ItemType Directory -Force storage/app/private/ms60-test).FullName
$ppt = New-Object -ComObject PowerPoint.Application
$doc = $ppt.Presentations.Open($source, -1, 0, 0)
try {
    foreach ($i in 4..22) {
        $path = "$out/spread.png"
        $doc.Slides.Item($i).Export($path, 'PNG', 2000, 1400)
        $bmp = [Drawing.Bitmap]::new($path)
        try {
            foreach ($side in 0,1) {
                $n = 2*$i - 4 + $side
                $crop = $bmp.Clone([Drawing.Rectangle]::new(($side*1000),0,1000,1400), $bmp.PixelFormat)
                try { $crop.Save("$out/$n.png", [Drawing.Imaging.ImageFormat]::Png) }
                finally { $crop.Dispose() }
            }
        } finally { $bmp.Dispose() }
    }
} finally { $doc.Close() }
python tests/Postman/extract_ms60.py $source
if ($LASTEXITCODE) { throw 'Ekstraksi XML MS60 gagal.' }
php tests/Postman/import.php
if ($LASTEXITCODE) { throw 'Impor gagal. Pastikan database uji belum berisi edisi ini.' }
