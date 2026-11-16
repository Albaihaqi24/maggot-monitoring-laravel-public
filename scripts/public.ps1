param([ValidateSet('Start', 'Local', 'Setup', 'Status', 'Stop', 'StopTunnel', 'Check')][string]$Action = 'Start')
. "$PSScriptRoot/runtime.ps1"
. "$PSScriptRoot/launcher-lib.ps1"

$privateRoot = Join-Path $env:LOCALAPPDATA 'MaggotMonitoring'
$settingsPath = Join-Path $privateRoot 'settings.json'
$statePath = Join-Path $privateRoot 'processes.json'
$agentConfig = Join-Path $privateRoot 'ngrok.yml'
$ngrokExecutable = Join-Path $workspaceRoot '.tools/ngrok/ngrok.exe'
$mysqlConfiguration = Join-Path $runtimeRoot 'mysql.cnf'
$lock = $null
$state = @{ mysql = $null; laravel = $null; tunnel = $null }

try {
    Protect-MaggotDirectory $privateRoot
    try { $lock = [IO.File]::Open((Join-Path $privateRoot 'launcher.lock'), 'OpenOrCreate', 'ReadWrite', 'None') }
    catch { throw 'Launcher lain sedang bekerja. Tunggu hingga selesai; tidak membuat proses ganda.' }
    if (Test-Path -LiteralPath $statePath) {
        $saved = Get-Content -LiteralPath $statePath -Raw | ConvertFrom-Json
        foreach ($name in @('mysql', 'laravel', 'tunnel')) { $state[$name] = $saved.$name }
    }
    if ($Action -in @('Stop', 'StopTunnel')) {
        Stop-MaggotOwned $state.tunnel
        $state.tunnel = $null
        if ($Action -eq 'Stop') {
            Stop-MaggotOwned $state.laravel
            $state.laravel = $null
            Stop-MaggotOwned $state.mysql -Database
            $state.mysql = $null
        }
        Write-MaggotJson $statePath $state
        Write-Host 'Proses milik launcher dihentikan. Layanan yang sudah berjalan sebelum launcher tidak dihentikan.'
        exit 0
    }
    if ($Action -eq 'Status') {
        foreach ($name in @('mysql', 'laravel', 'tunnel')) {
            $owned = Get-MaggotOwnedProcess $state[$name]
            Write-Host "$name - milik launcher aktif: $([bool]$owned)"
        }
        if (Test-Path -LiteralPath $settingsPath) { Write-Host ('Domain konfigurasi: ' + (Get-Content $settingsPath -Raw | ConvertFrom-Json).publicUrl) }
        $statusPort = if ($state.laravel -and $state.laravel.port) { [int]$state.laravel.port } else { 8000 }
        Write-Host "Lokal: http://127.0.0.1:$statusPort/login"
        Write-Host "Halaman login Maggot aktif: $(Test-MaggotLogin "http://127.0.0.1:$statusPort")"
        exit 0
    }
    $requiredPaths = @($phpExecutable, (Join-Path $projectRoot 'artisan'), (Join-Path $projectRoot '.env'), $mysqlConfiguration)
    if ($Action -ne 'Local') { $requiredPaths += $ngrokExecutable }
    foreach ($path in $requiredPaths) {
        if (!(Test-Path -LiteralPath $path -PathType Leaf)) { throw "Prasyarat tidak ditemukan: $path" }
    }
    if ($Action -ne 'Local') {
        $signature = Get-AuthenticodeSignature -LiteralPath $ngrokExecutable
        if ($signature.Status -ne 'Valid' -or $signature.SignerCertificate.Subject -notmatch 'ngrok') { throw 'Tanda tangan executable ngrok tidak valid. Unduh ulang dari sumber resmi; jangan menonaktifkan antivirus.' }
    }
    if ($Action -eq 'Setup') {
        if ((Read-Host 'Pastikan dashboard ngrok menunjukkan paket Free tanpa kartu. Ketik FREE untuk melanjutkan') -cne 'FREE') { throw 'Setup dihentikan. Tidak mengaktifkan paket atau resource berbayar.' }
        $publicUrl = Get-MaggotPublicUrl (Read-Host 'Assigned dev domain dari dashboard (contoh nama-akun.ngrok-free.app)')
        if (Test-Path -LiteralPath $agentConfig) { throw 'Kredensial lokal sudah ada. Jangan menimpa; jalankan Start atau periksa konfigurasi lokal terlebih dahulu.' }
        $secure = Read-Host 'Tempel authtoken ngrok di sini saja (input disembunyikan, jangan kirim ke chat)' -AsSecureString
        $pointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
        try {
            $tokenValue = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($pointer)
            if ($tokenValue -notmatch '^[A-Za-z0-9_]{15,256}$') { throw 'Format authtoken tidak dikenali. Salin ulang dari halaman Your Authtoken.' }
            [IO.File]::WriteAllText($agentConfig, "version: `"3`"`r`nagent:`r`n  authtoken: $tokenValue`r`n  web_addr: 127.0.0.1:4040`r`n", [Text.UTF8Encoding]::new($false))
        } finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($pointer); $tokenValue = $null; $secure.Dispose() }
        & $ngrokExecutable config check --config $agentConfig *> (Join-Path $privateRoot 'config-check.log')
        if ($LASTEXITCODE -ne 0) { Remove-Item -LiteralPath $agentConfig; throw 'Konfigurasi ngrok ditolak. Periksa input lokal; token tidak ditampilkan.' }
        Write-MaggotJson $settingsPath @{ publicUrl = $publicUrl; freePlanConfirmed = $true; project = $projectRoot }
        Set-MaggotPublicEnvironment (Join-Path $projectRoot '.env') $publicUrl
        Write-Host "Setup lokal tersimpan. Domain yang diminta: $publicUrl"
        Write-Host 'Belum dinyatakan online. Jalankan Mulai Maggot.cmd untuk memverifikasi domain dengan akun ngrok.'
        exit 0
    }
    if ($Action -eq 'Local') {
        $publicUrl = $null
    } else {
        if (!(Test-Path -LiteralPath $settingsPath) -or !(Test-Path -LiteralPath $agentConfig)) { throw 'Domain akun/kredensial belum dikonfigurasi. Selesaikan login ngrok Free lalu jalankan Setup Ngrok.cmd. Tidak memakai URL acak.' }
        $settings = Get-Content -LiteralPath $settingsPath -Raw | ConvertFrom-Json
        if (!$settings.freePlanConfirmed -or $settings.project -ine $projectRoot) { throw 'Konfigurasi belum mengonfirmasi paket Free atau milik proyek lain.' }
        $publicUrl = Get-MaggotPublicUrl $settings.publicUrl
    }
    if (Test-Path -LiteralPath (Join-Path $projectRoot 'bootstrap/cache/config.php')) { throw 'Konfigurasi Laravel masih dicache. Jalankan php artisan config:clear dari proyek ini, lalu coba lagi. Tidak menjalankan migration.' }
    if (Test-Path -LiteralPath (Join-Path $projectRoot 'public/hot')) { throw 'public/hot masih aktif. Hentikan Vite dev server dan buat build release sebelum akses publik.' }
    if (!(Test-Path -LiteralPath (Join-Path $projectRoot 'public/build/manifest.json'))) { throw 'Build aset belum tersedia. Jalankan npm run build dari proyek Laravel.' }
    $mysqlValues = @{}
    foreach ($line in [IO.File]::ReadAllLines($mysqlConfiguration)) {
        if ($line -match '^\s*(basedir|datadir|bind-address|port|mysqlx)\s*=\s*(.*?)\s*$') { $mysqlValues[$matches[1]] = $matches[2].Trim('"') }
    }
    if ($mysqlValues['bind-address'] -ne '127.0.0.1' -or $mysqlValues['port'] -ne '33307' -or $mysqlValues['mysqlx'] -ne '0') { throw 'Konfigurasi MySQL tidak sesuai loopback 127.0.0.1:33307 atau mysqlx masih aktif. Tidak mengubah konfigurasi secara otomatis.' }
    $mysqlExecutable = Join-Path $mysqlValues['basedir'] 'bin/mysqld.exe'
    if (!(Test-Path $mysqlExecutable) -or !(Test-Path (Join-Path $mysqlValues['datadir'] 'auto.cnf'))) { throw 'Executable/data MySQL lama tidak ditemukan. Tidak membuat database baru atau menginisialisasi datadir.' }
    if ($Action -eq 'Check') { Write-Host 'Prasyarat file dan domain valid. Autentikasi/domain live belum dibuktikan sampai Start berhasil.'; exit 0 }
    if ($Action -ne 'Local') { Set-MaggotPublicEnvironment (Join-Path $projectRoot '.env') $publicUrl }
    $mysqlListener = Get-MaggotListener 33307 $mysqlExecutable $mysqlConfiguration
    if ($mysqlListener) {
        Assert-MaggotProcess (Get-MaggotProcess $mysqlListener.OwningProcess) $mysqlExecutable $mysqlConfiguration
    } else {
        if (@(Find-MaggotProcess $mysqlExecutable $mysqlConfiguration).Count -gt 0) {
            Wait-MaggotReady { [bool](Get-MaggotListener 33307 $mysqlExecutable $mysqlConfiguration) } 'MySQL yang sedang mulai'
            Assert-MaggotProcess (Get-MaggotProcess (Get-MaggotListener 33307 $mysqlExecutable $mysqlConfiguration).OwningProcess) $mysqlExecutable $mysqlConfiguration
        } else {
            $state.mysql = Start-MaggotProcess $mysqlExecutable @("--defaults-file=`"$mysqlConfiguration`"") $runtimeRoot (Join-Path $privateRoot 'mysql') $mysqlConfiguration
        Write-MaggotJson $statePath $state
        Wait-MaggotReady { [bool](Get-MaggotListener 33307 $mysqlExecutable $mysqlConfiguration) } 'MySQL'
        }
    }
    $artisan = Join-Path $projectRoot 'artisan'
    $databaseLog = Join-Path $privateRoot 'database-check.log'
    Push-Location $projectRoot
    try { & $phpExecutable $artisan db:show --json --no-interaction 1> $databaseLog 2> (Join-Path $privateRoot 'database-check.err.log'); $databaseExit = $LASTEXITCODE } finally { Pop-Location }
    if ($databaseExit -ne 0) { throw 'Koneksi database lama gagal atau target bukan maggot_monitoring/maggot_app. Tidak membuat, memigrasikan, atau mengisi database.' }
    try { $databaseInfo = Get-Content -LiteralPath $databaseLog -Raw | ConvertFrom-Json }
    catch { throw 'Pemeriksaan database tidak menghasilkan metadata valid. Periksa log privat secara lokal.' }
    if ($databaseInfo.platform.config.driver -ne 'mysql' -or $databaseInfo.platform.config.database -ne 'maggot_monitoring' -or $databaseInfo.platform.config.username -ne 'maggot_app') { throw 'Target database tidak sesuai database lama maggot_monitoring/maggot_app. Startup dihentikan.' }
    $ownedWeb = Get-MaggotOwnedProcess $state.laravel
    $laravelPort = $null
    $webListener = $null
    $reuseWeb = $false
    $appUrl = $null
    if ($ownedWeb) {
        $laravelPort = if ($state.laravel.port) { [int]$state.laravel.port } else { Get-MaggotProcessPort $ownedWeb.CommandLine }
        if (!$laravelPort) { throw 'Port Laravel milik launcher tidak tercatat dan tidak dapat dipulihkan dari command line.' }
        $appUrl = if ($Action -eq 'Local') { "http://127.0.0.1:$laravelPort" } else { $publicUrl }
        if (!$state.laravel.appUrl -or $state.laravel.appUrl -cne $appUrl) {
            Stop-MaggotOwned $state.laravel
            $state.laravel = $null
            Write-MaggotJson $statePath $state
            $ownedWeb = $null
        } else {
            $webListener = Get-MaggotListener $laravelPort $phpExecutable $projectRoot -AllowUnverified
            if (!$webListener) {
                Wait-MaggotReady {
                    $candidate = Get-MaggotListener $laravelPort $phpExecutable $projectRoot -AllowUnverified
                    $candidate -and (Test-MaggotLaravelListener $candidate $laravelPort $phpExecutable $projectRoot)
                } 'Laravel milik launcher yang sedang mulai'
                $webListener = Get-MaggotListener $laravelPort $phpExecutable $projectRoot -AllowUnverified
            }
            if (!(Test-MaggotLaravelListener $webListener $laravelPort $phpExecutable $projectRoot)) { throw "Port $laravelPort tidak dimiliki Laravel proyek yang tercatat." }
            $reuseWeb = $true
        }
    }
    if (!$ownedWeb) {
        $startingWeb = @(Find-MaggotProcess $phpExecutable $projectRoot | Where-Object { $_.CommandLine -match '(?i)artisan.*serve' })
        if ($startingWeb.Count -gt 1) { throw 'Ada beberapa proses Laravel proyek yang belum dapat dibedakan. Periksa proses secara lokal; tidak membuat duplikat.' }
        if ($startingWeb.Count -eq 1) {
            $laravelPort = Get-MaggotProcessPort $startingWeb[0].CommandLine
            if (!$laravelPort) { throw 'Laravel proyek sedang berjalan tetapi port-nya tidak dapat diverifikasi. Tidak membuat duplikat.' }
            Wait-MaggotReady {
                $candidate = Get-MaggotListener $laravelPort $phpExecutable $projectRoot -AllowUnverified
                $candidate -and (Test-MaggotLaravelListener $candidate $laravelPort $phpExecutable $projectRoot)
            } 'Laravel proyek yang sedang mulai'
            $webListener = Get-MaggotListener $laravelPort $phpExecutable $projectRoot -AllowUnverified
            if (!(Test-MaggotLaravelListener $webListener $laravelPort $phpExecutable $projectRoot)) { throw "Port $laravelPort belum dapat diverifikasi sebagai Laravel proyek." }
            $reuseWeb = $true
        } else {
            $laravelPort = Get-MaggotAvailablePort -StartPort 8000 -EndPort 8010
        }
        $appUrl = if ($Action -eq 'Local') { "http://127.0.0.1:$laravelPort" } else { $publicUrl }
    }
    if ($laravelPort -ne 8000) { Write-Host "Port 8000 tidak tersedia; menggunakan port lokal $laravelPort." }
    $localUrl = "http://127.0.0.1:$laravelPort"
    $env:APP_URL = $appUrl
    $env:APP_DEBUG = 'false'
    $env:SESSION_SECURE_COOKIE = if ($Action -eq 'Local') { 'null' } else { 'true' }
    $env:TRUSTED_PROXIES = '127.0.0.1'
    $env:ASSET_URL = ''
    if (!$reuseWeb) {
        $state.laravel = Start-MaggotProcess $phpExecutable @("`"$artisan`"", 'serve', '--no-reload', '--host=127.0.0.1', "--port=$laravelPort", '--tries=1') $projectRoot (Join-Path $privateRoot 'laravel') $artisan
        $state.laravel.port = $laravelPort
        $state.laravel.appUrl = $appUrl
        Write-MaggotJson $statePath $state
    }
    Wait-MaggotReady { Test-MaggotLogin $localUrl -ProxyCheck:($Action -ne 'Local') } 'Halaman login Laravel Maggot dan konfigurasi proxy'
    if ($Action -eq 'Local') {
        Write-Host "BERHASIL: Laravel lokal siap di $localUrl/login"
        Write-Host 'Proses berjalan di latar belakang; jendela launcher boleh ditutup. Tidak menyalakan atau mengganti tunnel.'
        exit 0
    }
    $agentListener = Get-MaggotListener 4040 $ngrokExecutable $agentConfig
    if ($agentListener) {
        Assert-MaggotProcess (Get-MaggotProcess $agentListener.OwningProcess) $ngrokExecutable $agentConfig
    } elseif (@(Find-MaggotProcess $ngrokExecutable $agentConfig).Count -gt 0) {
        Wait-MaggotReady { [bool](Get-MaggotListener 4040 $ngrokExecutable $agentConfig) } 'Agent ngrok yang sedang mulai'
        Assert-MaggotProcess (Get-MaggotProcess (Get-MaggotListener 4040 $ngrokExecutable $agentConfig).OwningProcess) $ngrokExecutable $agentConfig
    } else {
        $state.tunnel = Start-MaggotProcess $ngrokExecutable @('http', $localUrl, "--url=$publicUrl", "--config=`"$agentConfig`"", '--inspect=false', '--log=stdout', '--log-format=json') $projectRoot (Join-Path $privateRoot 'ngrok') $agentConfig
        $state.tunnel.port = $laravelPort
        Write-MaggotJson $statePath $state
    }
    Wait-MaggotReady {
        try {
            $tunnels = (Invoke-RestMethod 'http://127.0.0.1:4040/api/tunnels' -TimeoutSec 3).tunnels
            return @($tunnels | Where-Object { $_.public_url -eq $publicUrl -and $_.config.addr -eq $localUrl }).Count -eq 1
        } catch { return $false }
    } 'ngrok assigned domain (jika akun/kuota menolak, periksa dashboard Free dan log lokal)' 40
    Wait-MaggotReady { Test-MaggotLogin $publicUrl } 'Login HTTPS publik pada domain yang diminta' 40
    Write-Host 'BERHASIL: halaman login lokal dan publik telah merespons.'
    Write-Host "Lokal : $localUrl/login"
    Write-Host "Publik: $publicUrl/login"
    Write-Host 'Alamat harus sama setiap restart selama assigned dev domain dan akun ini tidak diubah.'
} catch {
    Write-Host ('GAGAL: ' + $_.Exception.Message) -ForegroundColor Red
    Write-Host 'Tidak memakai tunnel acak atau mengaktifkan paket berbayar. Log privat ada di LOCALAPPDATA\MaggotMonitoring; jangan tempelkan isinya tanpa menyamarkan secret.'
    exit 1
} finally { if ($lock) { $lock.Dispose() } }
