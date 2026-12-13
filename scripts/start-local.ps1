$ErrorActionPreference = 'Stop'
$project = Split-Path -Parent $PSScriptRoot
Set-Location -LiteralPath $project

php artisan serve --host=127.0.0.1 --port=8001 --tries=1
exit $LASTEXITCODE
