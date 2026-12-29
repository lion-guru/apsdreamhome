@echo off
cd /d "C:\xampp\htdocs\apsdreamhome"
"C:\xampp\php\php.exe" "C:\xampp\htdocs\apsdreamhome\scripts\agentic_status_report.php" > "C:\xampp\htdocs\apsdreamhome\storage\app\tmp\agentic_status_report_latest.txt" 2>&1

