param([switch]$CheckOnly, [switch]$NoBrowser)
$ErrorActionPreference = 'Stop'
$projectRoot = $PSScriptRoot
$stateDir = Join-Path $projectRoot 'var'
New-Item -ItemType Directory -Force -Path $stateDir | Out-Null
$phpExecutable = (Get-Command php -ErrorAction SilentlyContinue).Source
if (-not $phpExecutable -and (Test-Path 'C:\xampp\php\php.exe')) { $phpExecutable = 'C:\xampp\php\php.exe' }
if (-not $phpExecutable) { throw 'PHP 8.2+ belum tersedia. Ikuti README untuk memasang PHP.' }
$postgresRoot = Get-ChildItem -LiteralPath 'C:\Program Files\PostgreSQL' -Directory -ErrorAction SilentlyContinue | Sort-Object Name -Descending | Select-Object -First 1
if (-not $postgresRoot) { throw 'PostgreSQL lokal belum tersedia. Gunakan konfigurasi Supabase sesuai README.' }
$pgBin = Join-Path $postgresRoot.FullName 'bin'
$localConfig = Join-Path $projectRoot '.env.local'
$databaseDir = Join-Path $stateDir 'local-db'
function New-Secret {
    $bytes = New-Object byte[] 32
    $generator = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    $generator.GetBytes($bytes)
    $generator.Dispose()
    return [BitConverter]::ToString($bytes).Replace('-', '').ToLowerInvariant()
}
if (-not (Test-Path -LiteralPath $localConfig)) {
    $dbSecret = New-Secret
    $applicationKey = New-Secret
    @('APP_ENV=local',"APP_KEY=$applicationKey",'APP_URL=http://127.0.0.1:8088','DB_HOST=127.0.0.1','DB_PORT=55448','DB_NAME=bahasakita','DB_USER=bahasakita',"DB_PASSWORD=$dbSecret",'DB_SSLMODE=disable','DB_EMULATE_PREPARES=true') | Set-Content -LiteralPath $localConfig -Encoding UTF8
}
foreach ($line in Get-Content -LiteralPath $localConfig) {
    if ($line -match '^([A-Z_]+)=(.*)$') { [Environment]::SetEnvironmentVariable($matches[1], $matches[2], 'Process') }
}
$env:PGPASSWORD = $env:DB_PASSWORD
$env:PGCONNECT_TIMEOUT = '5'
if (-not (Test-Path -LiteralPath (Join-Path $databaseDir 'PG_VERSION'))) {
    $passwordFile = Join-Path $stateDir 'initialize-password.txt'
    [IO.File]::WriteAllText($passwordFile, $env:DB_PASSWORD, (New-Object Text.UTF8Encoding($false)))
    try {
        & (Join-Path $pgBin 'initdb.exe') -D $databaseDir -U $env:DB_USER -A scram-sha-256 --encoding=UTF8 --locale=C --pwfile=$passwordFile
        if ($LASTEXITCODE -ne 0) { throw 'Inisialisasi PostgreSQL gagal.' }
    } finally { Remove-Item -LiteralPath $passwordFile -ErrorAction SilentlyContinue }
}
$pgProcess = $null
$phpProcess = $null
try {
    $pgProcess = Start-Process -FilePath (Join-Path $pgBin 'postgres.exe') -ArgumentList @('-D', ('"' + $databaseDir + '"'), '-h', '127.0.0.1', '-p', $env:DB_PORT) -WindowStyle Hidden -PassThru -RedirectStandardError (Join-Path $stateDir 'postgres.log')
    $ready = $false
    for ($attempt = 0; $attempt -lt 20; $attempt++) {
        & (Join-Path $pgBin 'pg_isready.exe') -h 127.0.0.1 -p $env:DB_PORT -U $env:DB_USER *> $null
        if ($LASTEXITCODE -eq 0) { $ready = $true; break }
        Start-Sleep -Milliseconds 300
    }
    if (-not $ready -or $pgProcess.HasExited) { throw 'Database lokal belum bisa dimulai. Periksa var/postgres.log atau pastikan port tidak digunakan.' }
    Push-Location $projectRoot
    try {
        if (-not (Test-Path -LiteralPath (Join-Path $stateDir 'local-initialized'))) {
            & (Join-Path $pgBin 'createdb.exe') -h 127.0.0.1 -p $env:DB_PORT -U $env:DB_USER $env:DB_NAME
            if ($LASTEXITCODE -ne 0) { throw 'Pembuatan database gagal.' }
            & $phpExecutable -d extension=pdo_pgsql bin/migrate.php
            if ($LASTEXITCODE -ne 0) { throw 'Migrasi gagal.' }
            'ready' | Set-Content -LiteralPath (Join-Path $stateDir 'local-initialized')
        }
        # Regenerate the offline catalog from this database on every start.
        & $phpExecutable -d extension=pdo_pgsql seeds/seed.php
        if ($LASTEXITCODE -ne 0) { throw 'Seed gagal.' }
        & $phpExecutable -d extension=pdo_pgsql bin/seed-local-accounts.php
        if ($LASTEXITCODE -ne 0) { throw 'Penyiapan akun lokal gagal.' }
        & $phpExecutable -d extension=pdo_pgsql bin/seed-local-levels.php
        if ($LASTEXITCODE -ne 0) { throw 'Penyiapan akun SMP/SMA gagal.' }
        $uri = [Uri]$env:APP_URL
        $listen = '127.0.0.1:' + $uri.Port
        $phpProcess = Start-Process -FilePath $phpExecutable -ArgumentList @('-d', 'extension=pdo_pgsql', '-S', $listen, '-t', 'public', 'public/index.php') -WorkingDirectory $projectRoot -WindowStyle Hidden -PassThru -RedirectStandardError (Join-Path $stateDir 'php.log')
        Start-Sleep -Milliseconds 800
        $client = New-Object System.Net.WebClient
        $client.Proxy = $null
        try { $html = $client.DownloadString($env:APP_URL) } finally { $client.Dispose() }
        if (-not $html.Contains('Pijarasa')) { throw 'Halaman aplikasi belum siap.' }
        Write-Host ('Pijarasa siap: ' + $env:APP_URL)
        if (-not $CheckOnly) {
            if (-not $NoBrowser) { Start-Process -FilePath $env:APP_URL }
            Read-Host 'Biarkan jendela ini terbuka. Tekan Enter untuk menghentikan aplikasi' | Out-Null
        }
    } finally { Pop-Location }
} finally {
    if ($phpProcess -and -not $phpProcess.HasExited) { Stop-Process -Id $phpProcess.Id }
    if ($pgProcess -and -not $pgProcess.HasExited) {
        & (Join-Path $pgBin 'pg_ctl.exe') -D $databaseDir -m fast -w stop | Out-Null
    }
    [Environment]::SetEnvironmentVariable('PGPASSWORD', $null, 'Process')
}
