@echo off
cd /d "C:\xampp\htdocs\apsdreamhome"
"C:\xampp\php\php.exe" "C:\xampp\htdocs\apsdreamhome\testing\production_smoke_runner.php" > "C:\xampp\htdocs\apsdreamhome\storage\app\tmp\agentic_smoke_qa_latest.txt" 2>&1

