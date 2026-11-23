$ErrorActionPreference = 'Stop'

$projectRoot = Split-Path -Parent $PSScriptRoot
Set-Location $projectRoot

$cloudflared = Get-Command cloudflared -ErrorAction SilentlyContinue
if ($cloudflared) {
    $cloudflaredPath = $cloudflared.Source
} else {
    $localCloudflaredPath = Join-Path $projectRoot 'tools/cloudflared.exe'

    if (Test-Path $localCloudflaredPath) {
        $cloudflaredPath = $localCloudflaredPath
    } else {
    throw 'cloudflared belum terpasang. Instal cloudflared terlebih dahulu, lalu jalankan ulang script ini.'
    }
}

if (-not (Test-Path '.env')) {
    throw 'File .env belum ada. Salin .env.example ke .env dan atur koneksi database Nivora terlebih dahulu.'
}

Write-Host 'Membangun asset frontend Nivora...'
npm run build
if ($LASTEXITCODE -ne 0) {
    throw 'Build frontend gagal; tunnel tidak dijalankan.'
}

$server = Start-Process -FilePath 'php' `
    -ArgumentList @('artisan', 'serve', '--host=127.0.0.1', '--port=8000') `
    -WorkingDirectory $projectRoot `
    -PassThru `
    -NoNewWindow

try {
    $serverReady = $false

    for ($attempt = 0; $attempt -lt 30; $attempt++) {
        if ($server.HasExited) {
            throw 'Laravel development server berhenti sebelum siap.'
        }

        try {
            $null = Invoke-WebRequest -Uri 'http://127.0.0.1:8000/up' -TimeoutSec 2
            $serverReady = $true
            break
        } catch {
            Start-Sleep -Seconds 1
        }
    }

    if (-not $serverReady) {
        throw 'Laravel tidak merespons di http://127.0.0.1:8000.'
    }

    Write-Host 'Nivora siap. URL trycloudflare.com akan tampil di bawah. Tekan Ctrl+C untuk menghentikan tunnel.'
    & $cloudflaredPath tunnel --url 'http://127.0.0.1:8000'
} finally {
    if (-not $server.HasExited) {
        Stop-Process -Id $server.Id
        Wait-Process -Id $server.Id -ErrorAction SilentlyContinue
    }
}
