@echo off
cd /d "C:\xampp\htdocs\apsdreamhome"
"C:\xampp\php\php.exe" "C:\xampp\htdocs\apsdreamhome\scripts\agentic_doctor.php" > "C:\xampp\htdocs\apsdreamhome\storage\app\tmp\agentic_doctor_latest.txt" 2>&1
type "C:\xampp\htdocs\apsdreamhome\storage\app\tmp\agentic_doctor_latest.txt"
start "" "C:\xampp\htdocs\apsdreamhome\storage\app\tmp\agentic_dashboard.html"
