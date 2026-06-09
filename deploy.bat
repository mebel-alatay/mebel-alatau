@echo off
echo Deploying site to mebel-alatau.kz...
echo.
scp "D:\Books\II\ProjectAI\ProjectNurgulSalem\website\index.html" "D:\Books\II\ProjectAI\ProjectNurgulSalem\website\style.css" "D:\Books\II\ProjectAI\ProjectNurgulSalem\website\script.js" root@89.207.252.139:/var/www/html/
echo.
if %errorlevel%==0 (
    echo SUCCESS! Site is live at mebel-alatau.kz
) else (
    echo ERROR! Code: %errorlevel%
)
echo.
pause
