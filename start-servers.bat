@echo off
title NEO MOTORS - Fullstack Launcher
echo ========================================================
echo  NEO / MOTORS - 1:64 AUTOMOTIVE VAULT
echo  Starting PHP MySQL Backend & Next.js Storefront
echo ========================================================
echo.
echo [1/2] Starting PHP Backend and Admin Panel on port 8000...
start "NEO MOTORS - PHP Backend (Port 8000)" php -S localhost:8000
echo   - PHP Admin Panel: http://localhost:8000/admin
echo   - REST APIs:       http://localhost:8000/backend/api/collections.php
echo.
echo [2/2] Starting Next.js Development Server on port 3000...
echo   - Website URL:     http://localhost:3000
echo   - Admin Portal:    http://localhost:3000/admin
echo.
echo Press Ctrl+C in this window to stop Next.js.
npm run dev

