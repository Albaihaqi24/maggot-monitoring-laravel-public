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

function Get-MaggotListener([int]$Port, [string]$Executable = '', [string]$Marker = '', [switch]$AllowUnverified) {
    try { $listeners = @(Get-NetTCPConnection -State Listen -ErrorAction Stop | Where-Object { $_.LocalPort -eq $Port }) }
    catch { $listeners = @() }
    $externalListeners = @($listeners | Where-Object { $_.LocalAddress -notin @('127.0.0.1', '::1') })
    if ($externalListeners.Count -gt 0) {
        if ($AllowUnverified) { return $externalListeners[0] }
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
        if (!$Executable -or !$Marker) {
            if ($AllowUnverified) { return [pscustomobject]@{ LocalAddress = '127.0.0.1'; LocalPort = $Port; OwningProcess = 0 } }
            throw "Port $Port aktif, tetapi Windows tidak menyediakan metadata pemilik. Tidak membuat proses tambahan."
        }
        $candidates = @(Find-MaggotProcess $Executable $Marker)
        if ([IO.Path]::GetFileName($Executable) -ieq 'php.exe') {
            $candidates = @($candidates | Where-Object { $_.CommandLine -match ('-S\s+127\.0\.0\.1:' + $Port + '\b') })
        }
        if ($candidates.Count -eq 0) {
            if ($AllowUnverified) { return [pscustomobject]@{ LocalAddress = '127.0.0.1'; LocalPort = $Port; OwningProcess = 0 } }
            throw "Port $Port aktif tetapi proses proyek tidak dapat diverifikasi. Tidak membuat duplikat."
        }
        return [pscustomobject]@{ LocalAddress = '127.0.0.1'; LocalPort = $Port; OwningProcess = $candidates[0].ProcessId }
    }
    return $listeners[0]
}

function Get-MaggotAvailablePort([int]$StartPort = 8000, [int]$EndPort = 8010) {
    if ($StartPort -lt 1 -or $EndPort -gt 65535 -or $StartPort -gt $EndPort) {
        throw 'Rentang port Laravel tidak valid.'
    }
    for ($port = $StartPort; $port -le $EndPort; $port++) {
        if (!(Get-MaggotListener $port -AllowUnverified)) { return $port }
    }
    throw "Tidak ada port lokal kosong pada rentang $StartPort-$EndPort."
}

function Get-MaggotProcess([int]$ProcessId) {
    if ($ProcessId -le 0) { return $null }
    return Get-CimInstance Win32_Process -Filter "ProcessId = $ProcessId" -ErrorAction Stop
}

function Get-MaggotProcessPort([string]$CommandLine) {
    if ($CommandLine -match '(?i)--port(?:=|\s+)(\d+)\b') { return [int]$matches[1] }
    if ($CommandLine -match '(?i)-S\s+127\.0\.0\.1:(\d+)\b') { return [int]$matches[1] }
    return $null
}

function Find-MaggotProcess([string]$Executable, [string]$Marker) {
    $name = [IO.Path]::GetFileName($Executable)
    return @(Get-CimInstance Win32_Process -Filter "Name = '$name'" -ErrorAction Stop | Where-Object {
        $_.ExecutablePath -and [IO.Path]::GetFullPath($_.ExecutablePath) -ieq [IO.Path]::GetFullPath($Executable) -and $_.CommandLine -and
        $_.CommandLine.IndexOf($Marker, [StringComparison]::OrdinalIgnoreCase) -ge 0
    })
}

function Test-MaggotProcessIdentity($Process, [string]$Executable, [string]$Marker) {
    return [bool]($Process -and $Process.ExecutablePath -and $Process.CommandLine -and
        [IO.Path]::GetFullPath($Process.ExecutablePath) -ieq [IO.Path]::GetFullPath($Executable) -and
        $Process.CommandLine.IndexOf($Marker, [StringComparison]::OrdinalIgnoreCase) -ge 0)
}

function Assert-MaggotProcess($Process, [string]$Executable, [string]$Marker) {
    if (!(Test-MaggotProcessIdentity $Process $Executable $Marker)) {
        throw 'Port/proses dimiliki layanan lain atau identitasnya tidak dapat diverifikasi. Tidak membuat proses tambahan.'
    }
}

function Test-MaggotLaravelListener($Listener, [int]$Port, [string]$Executable, [string]$Marker) {
    if (!$Listener -or [int]$Listener.OwningProcess -le 0) { return $false }
    $owner = Get-MaggotProcess ([int]$Listener.OwningProcess)
    if (!$owner) { return $false }
    $candidates = @($owner)
    if ($owner.ParentProcessId -gt 0) {
        $parent = Get-MaggotProcess ([int]$owner.ParentProcessId)
        if ($parent) { $candidates += $parent }
    }
    foreach ($candidate in $candidates) {
        if (!(Test-MaggotProcessIdentity $candidate $Executable $Marker)) { continue }
        if ((Get-MaggotProcessPort $candidate.CommandLine) -ne $Port) { continue }
        if ($candidate.CommandLine -match '(?i)artisan.*serve|(?:^|\s)-S\s+') { return $true }
    }
    return $false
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

function Test-MaggotLoginResponse([int]$StatusCode, [string]$Content, [string]$Cookies, [switch]$ProxyCheck) {
    if ($StatusCode -ne 200 -or $Content -notmatch '(?i)<title>[^<]*Maggot Monitoring</title>' -or
        $Content -notmatch 'name="email"' -or $Content -notmatch 'type="password"') { return $false }
    if ($ProxyCheck) {
        return $Content.Contains('https://launcher-check.ngrok-free.app') -and
            $Content -notmatch '(src|href)="http://' -and $Cookies -match '(?i);\s*secure'
    }
    return $true
}

function Test-MaggotLogin([string]$BaseUrl, [switch]$ProxyCheck) {
    $request = [Net.HttpWebRequest]::Create([Uri]($BaseUrl + '/login'))
    $request.Method = 'GET'
    $request.Proxy = $null
    $request.Timeout = 8000
    $request.ReadWriteTimeout = 8000
    $request.Headers['ngrok-skip-browser-warning'] = '1'
    if ($ProxyCheck) {
        $request.Headers['X-Forwarded-Proto'] = 'https'
        $request.Headers['X-Forwarded-Host'] = 'launcher-check.ngrok-free.app'
        $request.Headers['X-Forwarded-Port'] = '443'
    }
    $response = $null
    try { $response = $request.GetResponse() }
    catch [Net.WebException] {
        $response = $_.Exception.Response
        if (!$response) { return $false }
    }
    try {
        $reader = [IO.StreamReader]::new($response.GetResponseStream())
        try { $content = $reader.ReadToEnd() } finally { $reader.Dispose() }
        return Test-MaggotLoginResponse ([int]$response.StatusCode) $content ([string]$response.Headers['Set-Cookie']) -ProxyCheck:$ProxyCheck
    } finally { $response.Dispose() }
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
