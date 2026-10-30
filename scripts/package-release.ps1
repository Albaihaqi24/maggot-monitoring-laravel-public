$ErrorActionPreference='Stop'
$projectRoot=[IO.Path]::GetFullPath((Split-Path $PSScriptRoot -Parent))
$releaseDirectory=Join-Path $projectRoot 'storage/app/private/releases'
New-Item -ItemType Directory -Force -Path $releaseDirectory | Out-Null
if (!(Test-Path -LiteralPath (Join-Path $projectRoot 'public/build/manifest.json'))) { throw 'Build aset belum tersedia. Jalankan npm run build.' }
$releasePath=Join-Path $releaseDirectory ('maggot-monitoring-'+[DateTime]::UtcNow.ToString('yyyyMMdd-HHmmss')+'.zip')
Add-Type -AssemblyName System.IO.Compression.FileSystem
Add-Type -AssemblyName System.IO.Compression
$archive=[IO.Compression.ZipFile]::Open($releasePath,[IO.Compression.ZipArchiveMode]::Create)
$count=0
try {
 foreach($folder in @('app','bootstrap','config','database','lang','public','resources','routes','docs','scripts','tests')) {
  foreach($item in (Get-ChildItem -LiteralPath (Join-Path $projectRoot $folder) -Recurse -File -Force)) {
   $relative=$item.FullName.Substring($projectRoot.Length+1).Replace('\','/')
   if($relative.StartsWith('bootstrap/cache/') -or $relative.StartsWith('public/storage/') -or $relative -eq 'public/hot' -or $relative -match '(^|/)\.env($|\.)' -or ($item.Attributes -band [IO.FileAttributes]::ReparsePoint)) { continue }
   [IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive,$item.FullName,$relative,[IO.Compression.CompressionLevel]::Optimal) | Out-Null
   $count++
  }
 }
 foreach($name in @('artisan','composer.json','composer.lock','package.json','package-lock.json','vite.config.js','phpunit.xml','README.md','.env.example','.env.production.example')) {
  [IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive,(Join-Path $projectRoot $name),$name,[IO.Compression.CompressionLevel]::Optimal) | Out-Null
  $count++
 }
 foreach($directory in @('bootstrap/cache/','storage/app/private/','storage/app/public/','storage/framework/cache/data/','storage/framework/sessions/','storage/framework/views/','storage/logs/')) { $archive.CreateEntry($directory) | Out-Null }
} finally { $archive.Dispose() }
Write-Output "Paket source dan build: $releasePath"
Write-Output "Jumlah file: $count. Tidak berisi .env asli, database, log, vendor, atau node_modules."
Get-FileHash -LiteralPath $releasePath -Algorithm SHA256 | Select-Object Hash,Path

