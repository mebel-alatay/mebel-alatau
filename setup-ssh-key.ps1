# Run this ONCE to set up SSH key authentication (no password needed after)
# Usage: .\setup-ssh-key.ps1

$SERVER_IP   = "89.207.252.139"
$SERVER_USER = "root"
$KEY_PATH    = "$env:USERPROFILE\.ssh\mebel_alatau_rsa"

Write-Host "=== Step 1: Generate SSH key pair ===" -ForegroundColor Cyan

if (Test-Path $KEY_PATH) {
    Write-Host "Key already exists at $KEY_PATH" -ForegroundColor Yellow
} else {
    ssh-keygen -t rsa -b 4096 -f $KEY_PATH -N "" -C "deploy@mebel-alatau.kz"
    Write-Host "Key generated: $KEY_PATH" -ForegroundColor Green
}

Write-Host ""
Write-Host "=== Step 2: Copy public key to server ===" -ForegroundColor Cyan
Write-Host "Enter your server password when prompted:"

$PUB_KEY = Get-Content "$KEY_PATH.pub"
ssh "${SERVER_USER}@${SERVER_IP}" "mkdir -p ~/.ssh && echo '$PUB_KEY' >> ~/.ssh/authorized_keys && chmod 700 ~/.ssh && chmod 600 ~/.ssh/authorized_keys"

Write-Host ""
Write-Host "=== Step 3: Test connection ===" -ForegroundColor Cyan
ssh -i $KEY_PATH -o BatchMode=yes "${SERVER_USER}@${SERVER_IP}" "echo 'SSH KEY AUTH WORKS!'"

Write-Host ""
Write-Host "=== Step 4: GitHub Secrets to add ===" -ForegroundColor Cyan
Write-Host "Go to: GitHub repo -> Settings -> Secrets -> Actions -> New repository secret"
Write-Host ""
Write-Host "SSH_HOST      = $SERVER_IP"
Write-Host "SSH_USER      = $SERVER_USER"
Write-Host "SSH_PORT      = 22"
Write-Host "DEPLOY_PATH   = /var/www/html"
Write-Host ""
Write-Host "SSH_PRIVATE_KEY = (content below - copy everything):" -ForegroundColor Yellow
Write-Host "---"
Get-Content $KEY_PATH
Write-Host "---"
