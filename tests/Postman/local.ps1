$ErrorActionPreference='Stop'
Set-Location (Resolve-Path "$PSScriptRoot/../..")
if (Test-Path bootstrap/cache/config.php) { throw 'Konfigurasi tercache. Gunakan checkout tanpa cache.' }
$env:APP_ENV='catalogtest'
$env:APP_DEBUG='false'
$env:APP_URL='http://127.0.0.1:8786'
$env:APP_KEY='base64:'+[Convert]::ToBase64String([System.Security.Cryptography.RandomNumberGenerator]::GetBytes(32))
$env:DB_CONNECTION='sqlite'
$env:DB_DATABASE="$PWD/storage/framework/testing/catalog-ms60.sqlite"
$env:SESSION_DRIVER='database'
$env:SESSION_COOKIE='ms60_catalog_test'
$env:CACHE_STORE='database'
$env:QUEUE_CONNECTION='sync'
$env:MAIL_MAILER='array'
if ($env:DB_URL) { throw 'DB_URL harus kosong.' }
if (!(Test-Path .env.catalogtest)) { New-Item -ItemType File .env.catalogtest | Out-Null }
if ((Get-Item .env.catalogtest).Length) { throw 'Gunakan .env.catalogtest kosong.' }
if (!(Test-Path $env:DB_DATABASE)) { New-Item -ItemType File -Force $env:DB_DATABASE | Out-Null }
