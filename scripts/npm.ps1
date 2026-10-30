. "$PSScriptRoot/runtime.ps1"
if (!$nodeDirectory) { throw 'Node portable tidak ditemukan. Gunakan npm dari instalasi Node Anda.' }
Push-Location $projectRoot
try { & (Join-Path $nodeDirectory 'node.exe') (Join-Path $nodeDirectory 'node_modules/npm/bin/npm-cli.js') @args; $commandExitCode=$LASTEXITCODE } finally { Pop-Location }
exit $commandExitCode

