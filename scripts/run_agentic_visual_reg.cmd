@echo off
cd /d "C:\xampp\htdocs\apsdreamhome"
"C:\xampp\php\php.exe" "C:\xampp\htdocs\apsdreamhome\scripts\agentic_visual_regression.php" --shots-dir="C:\xampp\htdocs\apsdreamhome\storage\app\tmp\agentic_browser_shots\" --threshold=2 > "C:\xampp\htdocs\apsdreamhome\storage\app\tmp\agentic_visual_reg_latest.txt" 2>&1

