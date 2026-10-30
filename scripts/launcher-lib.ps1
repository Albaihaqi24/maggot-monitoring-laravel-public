Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

function Get-MaggotPublicUrl([string]$Value) {
    $candidate = $Value.Trim().TrimEnd('/')
    if ($candidate -notmatch '^https://') { $candidate = 'https://' + $candidate }
    $uri = $null
    if (![Uri]::TryCreate($candidate, [UriKind]::Absolute, [ref]$uri) -or
        $uri.Scheme -ne 'https' -or $uri.Port -ne 443 -or $uri.UserInfo -or
        $uri.AbsolutePath -ne '/' -or $uri.Query -or $uri.Fragment -or
        $uri.DnsSafeHost -notmatch '^[a-z0-9][a-z0-9-]*\.ngrok-free\.(app|dev)$') {
        throw 'Gunakan assigned dev domain Free dari dashboard ngrok, tanpa path, port, atau parameter. Domain custom/berbayar tidak digunakan.'
    }
    return 'https://' + $uri.DnsSafeHost.ToLowerInvariant()
}

function Protect-MaggotDirectory([string]$Path) {
    New-Item -ItemType Directory -Path $Path -Force | Out-Null
    $directory = [IO.DirectoryInfo]::new($Path)
    $acl = $directory.GetAccessControl([Security.AccessControl.AccessControlSections]::Access)
    foreach ($rule in @($acl.Access)) { $acl.RemoveAccessRuleAll($rule) }
    $acl.SetAccessRuleProtection($true, $false)
    $userSid = [Security.Principal.WindowsIdentity]::GetCurrent().User
    $systemSid = [Security.Principal.SecurityIdentifier]::new('S-1-5-18')
    foreach ($identity in @($userSid, $systemSid)) {
        $acl.AddAccessRule([Security.AccessControl.FileSystemAccessRule]::new(
            $identity, 'FullControl', 'ContainerInherit,ObjectInherit', 'None', 'Allow'))
    }
    $directory.SetAccessControl($acl)
}

function Write-MaggotJson([string]$Path, $Value) {
    $temporary = $Path + '.tmp'
    [IO.File]::WriteAllText($temporary, ($Value | ConvertTo-Json -Depth 8), [Text.UTF8Encoding]::new($false))
    Move-Item -LiteralPath $temporary -Destination $Path -Force
}

function Get-MaggotListener([int]$Port, [string]$Executable = '', [string]$Marker = '') {
    try { $listeners = @(Get-NetTCPConnection -State Listen -ErrorAction Stop | Where-Object { $_.LocalPort -eq $Port }) }
    catch { $listeners = @() }
    if (@($listeners | Where-Object { $_.LocalAddress -notin @('127.0.0.1', '::1') }).Count -gt 0) {
        throw "Port $Port mendengar di luar loopback. Periksa layanan tersebut; launcher tidak mengubah firewall."
    }
    $listeners = @($listeners | Where-Object { $_.OwningProcess -gt 0 })
    if ($listeners.Count -eq 0) {
        $client = [Net.Sockets.TcpClient]::new()
        try {
            $pending = $client.BeginConnect('127.0.0.1', $Port, $null, $null)
            if (!$pending.AsyncWaitHandle.WaitOne(1000)) { return $null }
            try { $client.EndConnect($pending) } catch { return $null }
        } finally { $client.Dispose() }
        if (!$Executable -or !$Marker) { throw "Port $Port aktif, tetapi Windows tidak menyediakan metadata pemilik. Tidak membuat proses tambahan." }
        $candidates = @(Find-MaggotProcess $Executable $Marker)
        if ([IO.Path]::GetFileName($Executable) -ieq 'php.exe') {
            $candidates = @($candidates | Where-Object { $_.CommandLine -match ('-S\s+127\.0\.0\.1:' + $Port + '\b') })
        }
        if ($candidates.Count -eq 0) { throw "Port $Port aktif tetapi proses proyek tidak dapat diverifikasi. Tidak membuat duplikat." }
        return [pscustomobject]@{ LocalAddress = '127.0.0.1'; LocalPort = $Port; OwningProcess = $candidates[0].ProcessId }
    }
    return $listeners[0]
}

function Get-MaggotProcess([int]$ProcessId) {
    if ($ProcessId -le 0) { return $null }
    return Get-CimInstance Win32_Process -Filter "ProcessId = $ProcessId" -ErrorAction Stop
}

function Find-MaggotProcess([string]$Executable, [string]$Marker) {
    $name = [IO.Path]::GetFileName($Executable)
    return @(Get-CimInstance Win32_Process -Filter "Name = '$name'" -ErrorAction Stop | Where-Object {
        $_.ExecutablePath -and [IO.Path]::GetFullPath($_.ExecutablePath) -ieq [IO.Path]::GetFullPath($Executable) -and $_.CommandLine -and
        $_.CommandLine.IndexOf($Marker, [StringComparison]::OrdinalIgnoreCase) -ge 0
    })
}

function Assert-MaggotProcess($Process, [string]$Executable, [string]$Marker) {
    if (!$Process -or !$Process.ExecutablePath -or
        [IO.Path]::GetFullPath($Process.ExecutablePath) -ine [IO.Path]::GetFullPath($Executable) -or
        $Process.CommandLine.IndexOf($Marker, [StringComparison]::OrdinalIgnoreCase) -lt 0) {
        throw 'Port/proses dimiliki layanan lain atau identitasnya tidak dapat diverifikasi. Tidak membuat proses tambahan.'
    }
}

function Get-MaggotOwnedProcess($Entry) {
    if (!$Entry) { return $null }
    $process = Get-MaggotProcess ([int]$Entry.id)
    if (!$process -or $process.CreationDate.ToUniversalTime().ToString('o') -ne $Entry.created) { return $null }
    Assert-MaggotProcess $process $Entry.executable $Entry.marker
    return $process
}

function Start-MaggotProcess([string]$Executable, [string[]]$Arguments, [string]$Directory, [string]$LogPrefix, [string]$Marker) {
    $process = Start-Process -FilePath $Executable -ArgumentList $Arguments -WorkingDirectory $Directory `
        -WindowStyle Hidden -PassThru -RedirectStandardOutput ($LogPrefix + '.out.log') -RedirectStandardError ($LogPrefix + '.err.log')
    $identity = Get-MaggotProcess $process.Id
    if (!$identity) { throw 'Proses berhenti saat startup. Periksa log lokal; jangan membagikan log yang memuat data sensitif.' }
    return @{ id = $identity.ProcessId; created = $identity.CreationDate.ToUniversalTime().ToString('o'); executable = $Executable; marker = $Marker }
}

function Wait-MaggotReady([scriptblock]$Check, [string]$Description, [int]$Seconds = 45) {
    $deadline = [DateTime]::UtcNow.AddSeconds($Seconds)
    do {
        if (& $Check) { return }
        Start-Sleep -Milliseconds 700
    } while ([DateTime]::UtcNow -lt $deadline)
    throw "$Description belum siap setelah $Seconds detik. Periksa koneksi, port, dan log lokal."
}

function Test-MaggotLogin([string]$BaseUrl, [switch]$ProxyCheck) {
    try {
        $headers = @{ 'ngrok-skip-browser-warning' = '1' }
        if ($ProxyCheck) {
            $headers['X-Forwarded-Proto'] = 'https'
            $headers['X-Forwarded-Host'] = 'launcher-check.ngrok-free.app'
            $headers['X-Forwarded-Port'] = '443'
        }
        $response = Invoke-WebRequest -Uri ($BaseUrl + '/login') -Headers $headers -UseBasicParsing -TimeoutSec 8
        if ($response.StatusCode -ne 200 -or $response.Content -notmatch 'name="email"' -or $response.Content -notmatch 'type="password"') { return $false }
        if ($ProxyCheck) {
            $cookies = [string]$response.Headers['Set-Cookie']
            return $response.Content.Contains('https://launcher-check.ngrok-free.app') -and
                $response.Content -notmatch '(src|href)="http://' -and $cookies -match '(?i);\s*secure'
        }
        return $true
    } catch { return $false }
}

function Set-MaggotPublicEnvironment([string]$Path, [string]$PublicUrl) {
    $content = [IO.File]::ReadAllText($Path)
    $original = $content
    $values = [ordered]@{ APP_URL = $PublicUrl; APP_DEBUG = 'false'; SESSION_SECURE_COOKIE = 'true'; TRUSTED_PROXIES = '127.0.0.1'; ASSET_URL = '' }
    foreach ($key in $values.Keys) {
        $replacement = $key + '=' + $values[$key]
        if ([regex]::IsMatch($content, '(?m)^' + $key + '=')) {
            $content = [regex]::Replace($content, '(?m)^' + $key + '=[^\r\n]*', [Text.RegularExpressions.MatchEvaluator]{ param($match) $replacement })
        } else { $content = $content.TrimEnd() + "`r`n" + $replacement + "`r`n" }
    }
    if ($content -ceq $original) { return }
    $temporary = $Path + '.launcher-tmp'
    [IO.File]::WriteAllText($temporary, $content, [Text.UTF8Encoding]::new($false))
    [IO.File]::Replace($temporary, $Path, [NullString]::Value)
}

function Stop-MaggotOwned($Entry, [switch]$Database) {
    $process = Get-MaggotOwnedProcess $Entry
    if (!$process) { return }
    if ($Database) {
        # MySQL 8.4 Windows monitor exposes this event for a clean, flushing shutdown.
        $event = [Threading.EventWaitHandle]::OpenExisting("mysqld$($process.ProcessId)_shutdown")
        try { $event.Set() | Out-Null } finally { $event.Dispose() }
        Wait-MaggotReady { !(Get-MaggotProcess $process.ProcessId) } 'Shutdown bersih MySQL' 45
    } else {
        & "$env:SystemRoot\System32\taskkill.exe" /PID $process.ProcessId /T /F 2>&1 | Out-Null
        if ($LASTEXITCODE -ne 0) { throw 'Windows menolak penghentian proses milik launcher. Tutup terminal layanan secara manual.' }
    }
}
