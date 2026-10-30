. "$PSScriptRoot/runtime.ps1"
Push-Location $projectRoot
try { & $phpExecutable artisan @args; $commandExitCode=$LASTEXITCODE } finally { Pop-Location }
exit $commandExitCode

