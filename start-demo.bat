@echo off
echo Starting Audit Trail Presentation & Demo UI on http://127.0.0.1:8080
echo Press Ctrl+C to stop.
php -S 127.0.0.1:8080 -t "%~dp0demo" "%~dp0demo\router.php"
