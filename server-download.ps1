# Download uploaded photos and videos from server
# Run: .\server-download.ps1

$SERVER     = "89.207.252.139"
$SSH_KEY    = "$env:USERPROFILE\.ssh\mebel_alatau_rsa"
$BACKUP_DIR = "$PSScriptRoot\backup\server-files"

$DIRS = @(
    @{ Remote = "/var/www/html/sofa/photos/"; Local = "$BACKUP_DIR\sofa\photos\" },
    @{ Remote = "/var/www/html/sofa/videos/"; Local = "$BACKUP_DIR\sofa\videos\" }
)

foreach ($d in $DIRS) {
    New-Item -ItemType Directory -Force -Path $d.Local | Out-Null
    Write-Host "Downloading $($d.Remote) ..."
    scp -i $SSH_KEY -r -o StrictHostKeyChecking=no "root@${SERVER}:$($d.Remote)*" $d.Local
}

Write-Host ""
Write-Host "Done! Files saved to: $BACKUP_DIR"
Write-Host "On new server upload to:"
Write-Host "  /var/www/html/sofa/photos/"
Write-Host "  /var/www/html/sofa/videos/"
