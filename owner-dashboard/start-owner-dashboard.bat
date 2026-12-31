@echo off
title OnePMS - Owner Dashboard (Standalone)
cd /d "%~dp0"
echo Starting OnePMS Read-Only API Connector (port 5176)...
start "OnePMS Owner API" /min node server/api.js
echo Starting OnePMS Owner Dashboard UI (port 5175)...
npm.cmd run dev -- --port 5175
pause
