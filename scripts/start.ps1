. "$PSScriptRoot/start-mysql.ps1"
Push-Location $projectRoot
try { & $phpExecutable artisan serve --no-reload --host=127.0.0.1 --port=8000 --tries=1; $commandExitCode=$LASTEXITCODE } finally { Pop-Location }
exit $commandExitCode

