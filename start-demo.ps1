$port = 8080
Write-Host "Starting Audit Trail Presentation & Demo UI on http://127.0.0.1:$port" -ForegroundColor Cyan
Write-Host "Press Ctrl+C to stop." -ForegroundColor Gray
php -S "127.0.0.1:$port" -t "$PSScriptRoot\demo" "$PSScriptRoot\demo\router.php"
