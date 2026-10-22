@echo off
rem Start Teacher Planner locally: double-click this file, then close the window (or press Ctrl+C) to stop.
cd /d "%~dp0"
echo Teacher Planner running at http://localhost:8000
echo Close this window or press Ctrl+C to stop.
start "" http://localhost:8000
php -S localhost:8000 -t www
pause
