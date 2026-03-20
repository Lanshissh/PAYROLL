@echo off
cd /d C:\xampp\htdocs\JDN-PAYROLL\zkbridge
call .venv\Scripts\activate
uvicorn app:app --host 0.0.0.0 --port 5055