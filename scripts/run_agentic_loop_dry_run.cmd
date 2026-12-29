@echo off
cd /d "C:\xampp\htdocs\apsdreamhome"
"C:\xampp\php\php.exe" "C:\xampp\htdocs\apsdreamhome\scripts\agentic_loop.php" --dry-run >> "C:\xampp\htdocs\apsdreamhome\storage\app\tmp\agentic_task.log" 2>&1
