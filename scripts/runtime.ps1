$ErrorActionPreference='Stop'
$projectRoot=Split-Path $PSScriptRoot -Parent
$workspaceRoot=Split-Path $projectRoot -Parent
$runtimeRoot=Join-Path $workspaceRoot '.tools/laravel'
$phpExecutable='C:/xampp/php/php.exe'
$nodeDirectory=if(Test-Path (Join-Path $runtimeRoot 'node-path.txt')){(Get-Content (Join-Path $runtimeRoot 'node-path.txt') -Raw).Trim()}else{$null}
if($nodeDirectory){$env:PATH=$nodeDirectory+';'+$env:PATH}
$env:PATH='C:/xampp/php;'+$env:PATH
