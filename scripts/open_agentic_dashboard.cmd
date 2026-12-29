@echo off
cd /d "C:\xampp\htdocs\apsdreamhome"
"C:\xampp\php\php.exe" "C:\xampp\htdocs\apsdreamhome\scripts\agentic_status_report.php" >nul 2>&1
start "" "C:\xampp\htdocs\apsdreamhome\storage\app\tmp\agentic_dashboard.html"
