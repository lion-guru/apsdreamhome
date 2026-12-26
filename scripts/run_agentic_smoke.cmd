@echo off
cd /d "C:\xampp\htdocs\apsdreamhome"
"C:\xampp\php\php.exe" "C:\xampp\htdocs\apsdreamhome\testing\production_smoke_runner.php" --no-color > "C:\xampp\htdocs\apsdreamhome\storage\app\tmp\agentic_smoke_latest.txt" 2>&1
