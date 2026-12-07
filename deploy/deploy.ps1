param(
    [string]$Server = "103.93.162.64",
    [string]$Key = (Join-Path $HOME ".ssh\mibers_vps"),
    [string]$User = "deploy",
    [string]$Domain = "chat.mibersduoanam.my.id",
    [string]$Email,
    [switch]$FirstTime,
    [switch]$Secrets
)

$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $PSScriptRoot
$target = "$User@$Server"
$sshOpts = @("-i", $Key, "-o", "StrictHostKeyChecking=accept-new")

if ($FirstTime -and -not $Email) { throw "Pakai -Email untuk pendaftaran sertifikat HTTPS." }

Write-Host "Membangun tampilan (Vite)..."
Push-Location $root
try {
    & npm run build
    if ($LASTEXITCODE -ne 0) { throw "Build frontend gagal." }
} finally {
    Pop-Location
}

$archive = Join-Path $env:TEMP "genzchat-release.tar.gz"
if (Test-Path $archive) { Remove-Item $archive -Force }

Write-Host "Membungkus kode..."
Push-Location $root
try {
    $listFile = Join-Path $env:TEMP "genzchat-files.txt"
    $tracked = & git ls-files -co --exclude-standard
    if ($LASTEXITCODE -ne 0) { throw "Gagal membaca daftar file dari git." }
    $skip = '^(deploy|tests|\.claude|\.agents|\.windsurf)/|^skills-lock\.json$|^\.env'
    $files = @($tracked | Where-Object { $_ -notmatch $skip })
    $files += @(Get-ChildItem -Recurse -File (Join-Path $root "public\build") | ForEach-Object { $_.FullName.Substring($root.Length + 1).Replace('\', '/') })
    if (-not ($files -contains 'resources/views/vendor/wirechat/livewire/chat/partials/body.blade.php')) { throw "Tampilan WireChat hasil kustomisasi tidak ikut terbungkus." }
    if (-not ($files -contains 'public/build/manifest.json')) { throw "Hasil build Vite tidak ditemukan." }
    [System.IO.File]::WriteAllLines($listFile, $files)
    & "$env:SystemRoot\System32\tar.exe" -czf $archive -T $listFile
    if ($LASTEXITCODE -ne 0) { throw "Gagal membuat arsip." }
    Remove-Item $listFile -Force
} finally {
    Pop-Location
}
Write-Host ("Ukuran arsip: {0:N1} MB" -f ((Get-Item $archive).Length / 1MB))

& ssh @sshOpts $target "mkdir -p ~/genzchat-deploy && chmod 700 ~/genzchat-deploy"
if ($LASTEXITCODE -ne 0) { throw "Tidak bisa terhubung ke server lewat SSH." }

$files = @($archive, "$PSScriptRoot\update.sh", "$PSScriptRoot\php-fpm-pool.conf", "$PSScriptRoot\nginx-genzchat.conf", "$PSScriptRoot\genzchat-queue.service", "$PSScriptRoot\turnserver.conf")
if ($FirstTime) {
    $files += @("$PSScriptRoot\setup-server.sh")
}

$secretFile = $null
if ($Secrets) {
    $wanted = '^(APP_NAME|APP_LOCALE|APP_FALLBACK_LOCALE|APP_TIMEZONE|MAIL_SCHEME|MAIL_HOST|MAIL_PORT|MAIL_USERNAME|MAIL_PASSWORD|MAIL_FROM_ADDRESS|MAIL_FROM_NAME|PUSHER_APP_ID|PUSHER_APP_KEY|PUSHER_APP_SECRET|PUSHER_APP_CLUSTER|PUSHER_HOST|PUSHER_PORT|PUSHER_SCHEME|VAPID_PUBLIC_KEY|VAPID_PRIVATE_KEY|TURN_URL|TURN_USERNAME|TURN_CREDENTIAL)='
    $secretFile = Join-Path $env:TEMP "secrets.env"
    Get-Content (Join-Path $root ".env") | Where-Object { $_ -match $wanted } | Set-Content -Encoding ascii $secretFile
    $files += $secretFile
}

Write-Host "Mengunggah ke server..."
try {
    & scp @sshOpts @files "${target}:~/genzchat-deploy/"
    if ($LASTEXITCODE -ne 0) { throw "Gagal mengunggah file." }
} finally {
    if ($secretFile -and (Test-Path $secretFile)) { Remove-Item $secretFile -Force }
}

$remote = @(
    "set -e",
    "cd ~/genzchat-deploy",
    "sed -i 's/\r$//' *.sh *.conf *.service",
    $(if ($FirstTime) { "sudo bash setup-server.sh '$Domain' '$Email'" } else { "true" }),
    "sudo mkdir -p /opt/genzchat/incoming",
    "sudo mv genzchat-release.tar.gz /opt/genzchat/incoming/release.tar.gz",
    "sudo bash update.sh"
) -join " && "

Write-Host "Menjalankan instalasi di server..."
& ssh @sshOpts $target $remote
if ($LASTEXITCODE -ne 0) { throw "Deploy gagal. Lihat pesan di atas." }

Remove-Item $archive -Force
Write-Host "Selesai: https://$Domain"
