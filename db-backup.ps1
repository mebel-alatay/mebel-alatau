# MySQL dump from mebel-alatau.kz server
# Run: .\db-backup.ps1

$SERVER  = "89.207.252.139"
$SSH_KEY = "$env:USERPROFILE\.ssh\mebel_alatau_rsa"
$DB_USER = "mebel_user"
$DB_PASS = "Mebel@2026!Secure"
$DB_NAME = "mebel_alatau"
$DATE    = Get-Date -Format "yyyy-MM-dd_HH-mm"
$OUTFILE = "$PSScriptRoot\backup\${DB_NAME}_${DATE}.sql"

New-Item -ItemType Directory -Force -Path "$PSScriptRoot\backup" | Out-Null

Write-Host "Connecting to server and creating DB dump..."
ssh -i $SSH_KEY -o StrictHostKeyChecking=no root@$SERVER `
    "mysqldump -u${DB_USER} -p'${DB_PASS}' --single-transaction --routines --triggers ${DB_NAME}" `
    > $OUTFILE

if ($LASTEXITCODE -eq 0 -and (Test-Path $OUTFILE) -and (Get-Item $OUTFILE).Length -gt 1000) {
    $size = [math]::Round((Get-Item $OUTFILE).Length / 1KB, 1)
    Write-Host "Done! Dump saved: $OUTFILE ($size KB)"
} else {
    Write-Host "ERROR: dump not created or empty. Check SSH connection."
}
