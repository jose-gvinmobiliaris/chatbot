@echo off

cd /d "C:\Users\tuero\Documents\gv\chatbot-gv"

"C:\php83\php.exe" artisan queue:work database --queue=default --tries=5 --timeout=60 --stop-when-empty -v >> "C:\Users\tuero\Documents\gv\chatbot-gv\storage\logs\queue-cron-local.log" 2>&1

exit /b %ERRORLEVEL%