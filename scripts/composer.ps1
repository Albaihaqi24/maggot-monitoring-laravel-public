. "$PSScriptRoot/runtime.ps1"
Push-Location $projectRoot
try { & $phpExecutable -d extension=zip (Join-Path $runtimeRoot 'composer.phar') @args; $commandExitCode=$LASTEXITCODE } finally { Pop-Location }
exit $commandExitCode

