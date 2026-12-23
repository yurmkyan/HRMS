$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$phpSrc = 'D:\OSPanel\modules\PHP-8.3'
$stage = Join-Path $root 'build\portable'
$payload = Join-Path $root 'build\payload.zip'
$dist = Join-Path $root 'dist'

Write-Output '== [1/5] Staging PHP runtime =='
if (Test-Path $stage) { Remove-Item $stage -Recurse -Force }
New-Item -ItemType Directory -Force -Path "$stage\php\ext" | Out-Null

$runtimeFiles = @(
    'php.exe', 'php8.dll',
    'libcrypto-3-x64.dll', 'libssl-3-x64.dll', 'libsqlite3.dll',
    'libssh2.dll', 'nghttp2.dll', 'libzstd.dll', 'libxml2.dll'
)
foreach ($f in $runtimeFiles) { Copy-Item (Join-Path $phpSrc $f) "$stage\php\$f" }
foreach ($f in 'vcruntime140.dll', 'vcruntime140_1.dll', 'msvcp140.dll') {
    Copy-Item "C:\Windows\System32\$f" "$stage\php\$f"
}
$extensions = @('php_pdo_sqlite.dll', 'php_sqlite3.dll', 'php_mbstring.dll', 'php_openssl.dll', 'php_gd.dll', 'php_fileinfo.dll', 'php_curl.dll')
foreach ($f in $extensions) { Copy-Item (Join-Path $phpSrc "ext\$f") "$stage\php\ext\$f" }
Copy-Item (Join-Path $root 'build\php.ini') "$stage\php\php.ini"
$caSrc = 'D:\OSPanel\system\ssl\cacert.pem'
if (-not (Test-Path $caSrc)) { $caSrc = 'C:\Program Files\Git\mingw64\etc\ssl\certs\ca-bundle.crt' }
Copy-Item $caSrc "$stage\php\cacert.pem"

Write-Output '== [2/5] Staging application =='
$app = "$stage\app"
New-Item -ItemType Directory -Force -Path $app | Out-Null
$dirs = @('assets', 'attendance', 'config', 'database', 'departments', 'employees', 'includes', 'leave', 'oauth', 'payroll', 'uploads', 'users')
foreach ($d in $dirs) { Copy-Item (Join-Path $root $d) "$app\$d" -Recurse }
Remove-Item "$app\config\config.local.php" -Force -ErrorAction SilentlyContinue
if (-not (Test-Path "$app\config\config.portable.php")) { Write-Warning 'config.portable.php not found: Google login will be disabled' }
Get-ChildItem "$app\uploads\avatars" -File | Where-Object Name -ne '.gitkeep' | Remove-Item -Force
$rootFiles = @('captcha.php', 'dashboard.php', 'forgot_password.php', 'index.php', 'login.php', 'logout.php', 'profile.php', 'register.php', 'reset_password.php', 'router.php', 'README.md')
foreach ($f in $rootFiles) { Copy-Item (Join-Path $root $f) "$app\$f" }
'1.1.3' | Set-Content "$stage\VERSION" -NoNewline

Write-Output '== [3/5] Creating payload zip =='
if (Test-Path $payload) { Remove-Item $payload -Force }
Add-Type -AssemblyName System.IO.Compression.FileSystem
[System.IO.Compression.ZipFile]::CreateFromDirectory($stage, $payload, [System.IO.Compression.CompressionLevel]::Optimal, $false)
Write-Output ("payload: {0:N1} MB" -f ((Get-Item $payload).Length / 1MB))

Write-Output '== [4/5] Compiling launcher =='
New-Item -ItemType Directory -Force -Path $dist | Out-Null
$csc = 'C:\Windows\Microsoft.NET\Framework64\v4.0.30319\csc.exe'
& $csc /nologo /target:winexe /optimize+ /out:"$dist\HRMS.exe" `
    /resource:"$payload,HRMS.payload.zip" `
    /r:System.IO.Compression.dll /r:System.IO.Compression.FileSystem.dll `
    /r:System.Windows.Forms.dll /r:System.Drawing.dll `
    (Join-Path $root 'build\launcher.cs')
if ($LASTEXITCODE -ne 0) { throw "csc failed with exit code $LASTEXITCODE" }

Write-Output '== [5/5] Done =='
Get-Item "$dist\HRMS.exe" | Select-Object FullName, @{N='MB';E={[math]::Round($_.Length/1MB,2)}}