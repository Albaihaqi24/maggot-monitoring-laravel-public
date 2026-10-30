. "$PSScriptRoot/runtime.ps1"
$env:APP_ENV='testing'
$env:APP_URL='http://127.0.0.1:8001'
$env:SESSION_DRIVER='database'
$env:APP_ROUTES_CACHE='bootstrap/cache/routes-testing.php'
$env:APP_CONFIG_CACHE='bootstrap/cache/config-testing.php'
Push-Location $projectRoot
try { & $phpExecutable artisan serve --env=testing --no-reload --host=127.0.0.1 --port=8001 --tries=1 } finally { Pop-Location }

