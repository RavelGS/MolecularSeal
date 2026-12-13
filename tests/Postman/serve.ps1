. "$PSScriptRoot/local.ps1"
if (!(Get-Item $env:DB_DATABASE).Length) { throw 'Migrasikan SQLite uji lebih dahulu.' }
Set-Location public
php -S 127.0.0.1:8786 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
