@echo off
cd /d "C:\xampp\htdocs\apsdreamhome"
"C:\xampp\php\php.exe" "C:\xampp\htdocs\apsdreamhome\scripts\agentic_cleanup_runs.php" --days=14 > "C:\xampp\htdocs\apsdreamhome\storage\app\tmp\agentic_cleanup_latest.txt" 2>&1

