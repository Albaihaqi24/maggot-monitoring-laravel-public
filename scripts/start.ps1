. "$PSScriptRoot/start-mysql.ps1"
. "$PSScriptRoot/launcher-lib.ps1"
$laravelPort = Get-MaggotAvailablePort -StartPort 8000 -EndPort 8010
$env:APP_URL = "http://127.0.0.1:$laravelPort"
Write-Output "Laravel menggunakan http://127.0.0.1:$laravelPort"
Push-Location $projectRoot
try { & $phpExecutable artisan serve --no-reload --host=127.0.0.1 "--port=$laravelPort" --tries=1; $commandExitCode=$LASTEXITCODE } finally { Pop-Location }
exit $commandExitCode
