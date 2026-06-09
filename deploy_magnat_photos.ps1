$KEY       = 'C:\Users\User\.ssh\mebel_alatau_rsa'
$SERVER    = 'root@89.207.252.139'
$REMOTE    = '/var/www/html/Photo/Magnat/MagnatColor'
$LOCAL_DIR = "$PSScriptRoot\website\Photo\Magnat\MagnatColor"
$SQL_FILE  = "$PSScriptRoot\sync_magnat_colors.sql"

Write-Host "=== Deploy Magnat color photos ===" -ForegroundColor Cyan

# 1. Create remote folder
Write-Host "1. mkdir on server..." -ForegroundColor Yellow
ssh -i $KEY $SERVER "mkdir -p $REMOTE"

# 2. Upload photos
Write-Host "2. Uploading photos..." -ForegroundColor Yellow
$files = Get-ChildItem $LOCAL_DIR -File
foreach ($f in $files) {
    Write-Host "   -> $($f.Name)" -ForegroundColor Gray
    scp -i $KEY $f.FullName "${SERVER}:${REMOTE}/"
}

# 3. Sync DB colors via pipe (no < operator)
Write-Host "3. Syncing colors in DB..." -ForegroundColor Yellow
$sql = Get-Content -Path $SQL_FILE -Raw -Encoding UTF8
$sql | ssh -i $KEY $SERVER 'mysql -u mebel_user -pMebel@2026!Secure mebel_alatau'

Write-Host ""
if ($LASTEXITCODE -eq 0) {
    Write-Host "=== DONE! ===" -ForegroundColor Green
    Write-Host "Photos uploaded + DB synced." -ForegroundColor Green
    Write-Host ""
    Write-Host "Next: Admin -> Sofas -> Magnat -> assign 4 colors" -ForegroundColor Cyan
    Write-Host "Next: Admin -> Import colors -> Magnat -> Import" -ForegroundColor Cyan
} else {
    Write-Host "ERROR (code: $LASTEXITCODE)" -ForegroundColor Red
}
