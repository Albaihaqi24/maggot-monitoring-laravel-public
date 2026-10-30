. "$PSScriptRoot/runtime.ps1"
$cloudExecutable=Join-Path $workspaceRoot '.tools/cloud-cli/builds/cloud'
if(!(Test-Path -LiteralPath $cloudExecutable)){throw 'CLI Laravel Cloud belum terpasang di folder .tools/cloud-cli.'}
Push-Location $projectRoot
try { & $phpExecutable -d extension=sockets -d extension=sodium $cloudExecutable @args; $commandExitCode=$LASTEXITCODE } finally { Pop-Location }
exit $commandExitCode

