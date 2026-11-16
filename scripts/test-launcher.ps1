. "$PSScriptRoot/launcher-lib.ps1"
$passed = 0
function Assert-Launcher([bool]$Condition, [string]$Message) {
    if (!$Condition) { throw "FAIL: $Message" }
    $script:passed++
}
function Assert-LauncherRejects([scriptblock]$Check, [string]$Message) {
    $rejected = $false
    try { & $Check | Out-Null } catch { $rejected = $true }
    Assert-Launcher $rejected $Message
}

$testRoot = Join-Path ([IO.Path]::GetTempPath()) ('maggot-launcher-test-' + [Guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory -Path $testRoot | Out-Null
$ownedFixture = $null
try {
    Assert-Launcher ((Get-MaggotPublicUrl 'assigned-name.ngrok-free.app') -eq 'https://assigned-name.ngrok-free.app') 'Normalize assigned domain'
    Assert-Launcher ((Get-MaggotPublicUrl 'https://assigned-name.ngrok-free.dev/') -eq 'https://assigned-name.ngrok-free.dev') 'Normalize HTTPS domain'
    foreach ($invalid in @('', 'http://name.ngrok-free.app', 'https://name.ngrok-free.app/path', 'https://name.ngrok-free.app:8000', 'name.trycloudflare.com', 'custom.ngrok.app', 'name.ngrok-free.app?x=1', 'user@name.ngrok-free.app', 'name.ngrok-free.app.evil.test')) {
        Assert-LauncherRejects { Get-MaggotPublicUrl $invalid } 'Reject random/custom domain, port, credentials or path'
    }
    $privateFixture = Join-Path $testRoot 'private'
    Protect-MaggotDirectory $privateFixture
    Protect-MaggotDirectory $privateFixture
    Assert-Launcher (Test-Path $privateFixture) 'Private directory permission update is repeat safe'
    $environmentPath = Join-Path $testRoot '.env'
    [IO.File]::WriteAllText($environmentPath, "APP_URL=http://127.0.0.1:8000`r`nAPP_DEBUG=true`r`nDB_DATABASE=fixture_database`r`nDB_PASSWORD=fixture-do-not-change`r`nAPP_KEY=fixture-key`r`n")
    Set-MaggotPublicEnvironment $environmentPath 'https://assigned-name.ngrok-free.app'
    $content = [IO.File]::ReadAllText($environmentPath)
    Assert-Launcher ($content.Contains('DB_PASSWORD=fixture-do-not-change') -and $content.Contains('APP_KEY=fixture-key') -and $content.Contains('DB_DATABASE=fixture_database')) 'Preserve database and app credentials'
    Assert-Launcher ($content.Contains('APP_DEBUG=false') -and $content.Contains('SESSION_SECURE_COOKIE=true') -and $content.Contains('TRUSTED_PROXIES=127.0.0.1')) 'Safe public settings'
    $loginHtml = '<html><head><title>Masuk · Maggot Monitoring</title></head><body><input type="email" name="email"><input type="password" name="password"></body></html>'
    Assert-Launcher (Test-MaggotLoginResponse 200 $loginHtml 'session=fixture; Path=/') 'Accept the actual Maggot login page'
    Assert-Launcher (!(Test-MaggotLoginResponse 404 '{"detail":"Not Found"}' '')) 'Reject JSON 404 from an unrelated listener'
    $proxyLoginHtml = $loginHtml.Replace('</body>', '<a href="https://launcher-check.ngrok-free.app/login">Login</a></body>')
    Assert-Launcher (Test-MaggotLoginResponse 200 $proxyLoginHtml 'session=fixture; Path=/; Secure' -ProxyCheck) 'Check HTTPS proxy URL and secure cookie'
    Assert-Launcher (!(Test-MaggotLoginResponse 200 $loginHtml 'session=fixture; Path=/' -ProxyCheck)) 'Reject insecure proxy cookie'
    $oldTimestamp = [DateTime]::UtcNow.AddMinutes(-5)
    [IO.File]::SetLastWriteTimeUtc($environmentPath, $oldTimestamp)
    Set-MaggotPublicEnvironment $environmentPath 'https://assigned-name.ngrok-free.app'
    Assert-Launcher ([IO.File]::ReadAllText($environmentPath) -eq $content) 'Environment update is repeat safe'
    Assert-Launcher ([IO.File]::GetLastWriteTimeUtc($environmentPath) -eq $oldTimestamp) 'Unchanged environment does not trigger server reload'
    $jsonPath = Join-Path $testRoot 'state.json'
    Write-MaggotJson $jsonPath @{ name = 'fixture'; nested = @{ id = 7 } }
    Assert-Launcher ((Get-Content $jsonPath -Raw | ConvertFrom-Json).nested.id -eq 7) 'State round trip'
    $lockPath = Join-Path $testRoot 'test.lock'
    $fileLock = [IO.File]::Open($lockPath, 'OpenOrCreate', 'ReadWrite', 'None')
    try { Assert-LauncherRejects { [IO.File]::Open($lockPath, 'OpenOrCreate', 'ReadWrite', 'None') } 'Concurrent launcher lock' }
    finally { $fileLock.Dispose() }
    $fake = [pscustomobject]@{ ExecutablePath = 'C:\fixture\php.exe'; CommandLine = 'php.exe C:\fixture\artisan serve' }
    Assert-MaggotProcess $fake 'C:\fixture\php.exe' 'C:\fixture\artisan'
    Assert-LauncherRejects { Assert-MaggotProcess $fake 'C:\other\php.exe' 'artisan' } 'Reject executable mismatch'
    Assert-LauncherRejects { Assert-MaggotProcess $fake 'C:\fixture\php.exe' 'another-project' } 'Reject project mismatch'
    $currentProcess = Get-MaggotProcess $PID
    Assert-Launcher (!(Get-MaggotProcess 0)) 'Never treat the Windows idle process as a service'
    $fixtureListener = [Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback, 0)
    $fixtureListener.Start()
    try {
        $fixturePort = $fixtureListener.LocalEndpoint.Port
        function Get-NetTCPConnection { param($State, $ErrorAction) [pscustomobject]@{ LocalAddress = '127.0.0.1'; LocalPort = $fixturePort; OwningProcess = 0 } }
        $fallback = Get-MaggotListener $fixturePort $currentProcess.ExecutablePath $currentProcess.CommandLine
        Assert-Launcher ($fallback.OwningProcess -eq $PID) 'PID zero metadata falls back to real TCP and verified process'
        $unverified = Get-MaggotListener $fixturePort -AllowUnverified
        Assert-Launcher ($unverified.OwningProcess -eq 0) 'Treat an active unknown listener as occupied'
        $availablePort = Get-MaggotAvailablePort -StartPort $fixturePort -EndPort ($fixturePort + 1)
        Assert-Launcher ($availablePort -eq ($fixturePort + 1)) 'Select a free fallback port instead of an unknown listener'
        function Get-NetTCPConnection { param($State, $ErrorAction) throw 'Metadata unavailable in fixture' }
        $fallback = Get-MaggotListener $fixturePort $currentProcess.ExecutablePath $currentProcess.CommandLine
        Assert-Launcher ($fallback.OwningProcess -eq $PID) 'Unavailable port metadata still requires TCP and process identity'
    } finally {
        Remove-Item Function:Get-NetTCPConnection
        $fixtureListener.Stop()
    }
    Assert-Launcher (@(Find-MaggotProcess $currentProcess.ExecutablePath 'test-launcher.ps1' | Where-Object { $_.ProcessId -eq $PID }).Count -eq 1) 'Find a running service before its listener is ready'
    $stale = [pscustomobject]@{ id = $PID; created = '2000-01-01T00:00:00.0000000Z'; executable = $currentProcess.ExecutablePath; marker = 'test' }
    Assert-Launcher (!(Get-MaggotOwnedProcess $stale)) 'Never stop a reused PID'
    $tokens = $null
    $parseErrors = $null
    [Management.Automation.Language.Parser]::ParseFile((Join-Path $PSScriptRoot 'public.ps1'), [ref]$tokens, [ref]$parseErrors) | Out-Null
    Assert-Launcher ($parseErrors.Count -eq 0) 'Public launcher parses'
    $parseErrors = $null
    [Management.Automation.Language.Parser]::ParseFile((Join-Path $PSScriptRoot 'start.ps1'), [ref]$tokens, [ref]$parseErrors) | Out-Null
    Assert-Launcher ($parseErrors.Count -eq 0) 'Debug startup script parses'
    $ownedFixture = Start-MaggotProcess "$env:SystemRoot\System32\WindowsPowerShell\v1.0\powershell.exe" @('-NoProfile', '-Command', '"Start-Sleep -Seconds 30"') $testRoot (Join-Path $testRoot 'fixture-process') 'Start-Sleep'
    Assert-Launcher ([bool](Get-MaggotOwnedProcess $ownedFixture)) 'Real child process ownership'
    Stop-MaggotOwned $ownedFixture
    Assert-Launcher (!(Get-MaggotOwnedProcess $ownedFixture)) 'Stop only the owned child process'
    Write-Host "PASS: $passed assertions. Temporary files and owned fixture process only; no database/app/tunnel/account changed."
} finally {
    if ($ownedFixture) { Stop-MaggotOwned $ownedFixture }
    $resolvedTest = [IO.Path]::GetFullPath($testRoot)
    $temporaryRoot = [IO.Path]::GetFullPath([IO.Path]::GetTempPath()).TrimEnd('\') + '\'
    if ($resolvedTest.StartsWith($temporaryRoot, [StringComparison]::OrdinalIgnoreCase) -and (Split-Path $resolvedTest -Leaf).StartsWith('maggot-launcher-test-')) {
        Remove-Item -LiteralPath $resolvedTest -Recurse -Force
    }
}
