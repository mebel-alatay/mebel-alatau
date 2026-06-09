$key = Get-Content "C:\Users\User\.ssh\mebel_alatau_rsa.pub" -Raw
$key = $key.Trim()
Write-Host "Copying key to server..."
$cmd = "echo $key > ~/.ssh/authorized_keys && chmod 600 ~/.ssh/authorized_keys && echo SUCCESS"
ssh root@89.207.252.139 $cmd
