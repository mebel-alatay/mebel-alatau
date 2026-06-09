# deploy.ps1 - запустите этот скрипт чтобы залить сайт на сервер
# Использование: правая кнопка -> "Run with PowerShell"
# Или в PowerShell: .\deploy.ps1

$KEY      = "C:\Users\User\.ssh\mebel_alatau_rsa"
$SERVER   = "root@89.207.252.139"
$REMOTE   = "/var/www/html"
$LOCAL    = "$PSScriptRoot\website"

Write-Host "Заливаем сайт на mebel-alatau.kz ..." -ForegroundColor Cyan

scp -i $KEY `
    "$LOCAL\index.html" `
    "$LOCAL\style.css" `
    "$LOCAL\script.js" `
    "${SERVER}:${REMOTE}/"

if ($LASTEXITCODE -eq 0) {
    Write-Host "ГОТОВО! Сайт обновлён на mebel-alatau.kz" -ForegroundColor Green
} else {
    Write-Host "ОШИБКА при деплое (код: $LASTEXITCODE)" -ForegroundColor Red
}

Read-Host "Нажмите Enter для выхода"
