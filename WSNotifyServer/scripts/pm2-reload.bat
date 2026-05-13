@echo off
REM Принудительный reload pm2 для подхвата обновлённого win-acme серта.
REM Регистрируется в Windows Task Scheduler с расписанием раз в 2 месяца.
REM См. WSNotifyServer/README.md, раздел про Task Scheduler.

set LOGDIR=C:\logs
if not exist "%LOGDIR%" mkdir "%LOGDIR%"

echo [%date% %time%] pm2 reload all >> "%LOGDIR%\pm2-reload.log"
pm2 reload all >> "%LOGDIR%\pm2-reload.log" 2>&1
echo [%date% %time%] done (exit=%errorlevel%) >> "%LOGDIR%\pm2-reload.log"
echo. >> "%LOGDIR%\pm2-reload.log"
