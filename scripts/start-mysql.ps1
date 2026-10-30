. "$PSScriptRoot/runtime.ps1"
$mysqlHome=Join-Path $runtimeRoot 'mysql-8.4.13-winx64'
$dataDirectory=Join-Path $runtimeRoot 'mysql-data'
$configuration=Join-Path $runtimeRoot 'mysql.cnf'
if (!(Test-Path (Join-Path $mysqlHome 'bin/mysqld.exe'))) { throw 'MySQL 8.4 belum tersedia. Lihat README.' }
if (!(Test-Path (Join-Path $dataDirectory 'auto.cnf'))) {
  if ((Test-Path $dataDirectory) -and (Get-ChildItem -LiteralPath $dataDirectory -Force | Measure-Object).Count -gt 0) { throw 'Datadir tidak kosong; inisialisasi dibatalkan untuk menjaga data.' }
  New-Item -ItemType Directory -Force -Path $dataDirectory | Out-Null
  $initialization=Start-Process -FilePath (Join-Path $mysqlHome 'bin/mysqld.exe') -ArgumentList @('--no-defaults','--initialize-insecure',"--basedir=$mysqlHome","--datadir=$dataDirectory") -WindowStyle Hidden -Wait -PassThru -RedirectStandardOutput (Join-Path $runtimeRoot 'initialize.out') -RedirectStandardError (Join-Path $runtimeRoot 'initialize.log')
  if ($initialization.ExitCode -ne 0) { throw 'Inisialisasi MySQL gagal. Periksa .tools/laravel/initialize.log.' }
}
$settings="[mysqld]
basedir=$($mysqlHome.Replace('\','/'))
datadir=$($dataDirectory.Replace('\','/'))
bind-address=127.0.0.1
port=33307
mysqlx=0
skip-log-bin
pid-file=$($runtimeRoot.Replace('\','/'))/mysql.pid
log-error=$($runtimeRoot.Replace('\','/'))/mysql.log
"
[IO.File]::WriteAllText($configuration,$settings,[Text.UTF8Encoding]::new($false))
$connection=Get-NetTCPConnection -LocalAddress 127.0.0.1 -LocalPort 33307 -State Listen -ErrorAction SilentlyContinue
if (!$connection) {
  Start-Process -FilePath (Join-Path $mysqlHome 'bin/mysqld.exe') -ArgumentList "--defaults-file=$configuration" -WindowStyle Hidden
}
Write-Output 'MySQL lokal disiapkan pada 127.0.0.1:33307. Tidak mengubah XAMPP.'
