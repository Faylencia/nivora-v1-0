param(
    [int] $Port = 8000,
    [switch] $Serve
)

$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
$cloudflared = Get-Command cloudflared -ErrorAction SilentlyContinue

if (-not $cloudflared) {
    $localCloudflared = Join-Path $projectRoot 'tools/cloudflared.exe'

    if (Test-Path $localCloudflared) {
        $cloudflaredPath = $localCloudflared
    } else {
        throw 'cloudflared belum ditemukan. Instal cloudflared dan tambahkan ke PATH, atau letakkan cloudflared.exe di folder tools/.'
    }
} else {
    $cloudflaredPath = $cloudflared.Source
}

$server = $null

try {
    if ($Serve) {
        $server = Start-Process -FilePath 'php' `
            -ArgumentList @('artisan', 'serve', '--host=127.0.0.1', "--port=$Port") `
            -WorkingDirectory $projectRoot `
            -PassThru `
            -NoNewWindow

        Start-Sleep -Seconds 2

        if ($server.HasExited) {
            throw "Laravel server berhenti saat startup (exit code $($server.ExitCode))."
        }
    }

    Write-Host "Laravel berjalan di http://127.0.0.1:$Port"
    Write-Host 'Tunnel hanya meneruskan HTTP dan tidak mengubah konfigurasi email Laravel.'
    if (-not $Serve) {
        Write-Host 'Pastikan Laravel sudah berjalan pada port tersebut. Gunakan -Serve untuk menjalankannya dari skrip ini.'
    }
    Write-Host 'URL publik Cloudflare akan muncul di bawah. Tekan Ctrl+C untuk berhenti.'

    & $cloudflaredPath tunnel --url "http://127.0.0.1:$Port"
} finally {
    if ($server -and -not $server.HasExited) {
        Stop-Process -Id $server.Id -Force
    }
}
