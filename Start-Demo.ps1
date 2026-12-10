param([string]$XamppPath='C:\xampp', [int]$WebPort=8000)
$ErrorActionPreference='Stop'
Set-Location $PSScriptRoot
$php=Join-Path $XamppPath 'php\php.exe'
$mysql=Join-Path $XamppPath 'mysql\bin\mysql.exe'
$env:XDEBUG_MODE='off'
$env:APP_ENV='local'
$env:APP_URL="http://127.0.0.1:$WebPort"
$env:DB_CONNECTION='mysql'
$env:DB_HOST='127.0.0.1'
$env:DB_PORT='3307'
$env:DB_DATABASE='riva_demo'
$env:DB_USERNAME='root'
$env:DB_PASSWORD=''
$data=Join-Path $PSScriptRoot '.local\mysql'
if(-not (Get-NetTCPConnection -LocalPort 3307 -State Listen -ErrorAction SilentlyContinue)) {
    if(-not (Test-Path (Join-Path $data 'my.ini'))) {
        New-Item -ItemType Directory -Force (Split-Path $data) | Out-Null
        & (Join-Path $XamppPath 'mysql\bin\mysql_install_db.exe') "--datadir=$data" --port=3307
        if($LASTEXITCODE -ne 0){throw 'Could not initialize the demo database.'}
    }
    $arguments=@("--defaults-file=`"$(Join-Path $data 'my.ini')`"",'--bind-address=127.0.0.1','--port=3307')
    Start-Process (Join-Path $XamppPath 'mysql\bin\mysqld.exe') -ArgumentList $arguments -WindowStyle Hidden
    for($i=0;$i -lt 30;$i++){if(Get-NetTCPConnection -LocalPort 3307 -State Listen -ErrorAction SilentlyContinue){break};Start-Sleep -Seconds 1}
}
& $mysql --host=127.0.0.1 --port=3307 --user=root --execute='CREATE DATABASE IF NOT EXISTS riva_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'
if($LASTEXITCODE -ne 0){throw 'Could not connect to the local demo database on port 3307.'}
& $php scripts/seed-demo.php
if($LASTEXITCODE -ne 0){throw 'Demo setup failed.'}
Write-Host "API documentation: http://127.0.0.1:$WebPort/api-docs"
Write-Host 'Login details: .demo-credentials.txt. Keep this terminal open; Ctrl+C stops the web server.'
& $php -S "127.0.0.1:$WebPort" router.php

