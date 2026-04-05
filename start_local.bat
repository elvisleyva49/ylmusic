@echo off
echo ======================================
echo   YL Music API - Prueba Local
echo ======================================

where ffmpeg >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] ffmpeg no encontrado.
    echo Descargalo de: https://ffmpeg.org/download.html
    echo Luego agrega ffmpeg/bin a tu PATH.
    pause
    exit /b 1
)

if not exist venv (
    echo [INFO] Creando entorno virtual...
    python -m venv venv
)

call venv\Scripts\activate

echo [INFO] Instalando dependencias...
pip install -q -r requirements.txt

echo.
echo [OK] API corriendo en: http://localhost:5000
echo [OK] Prueba de salud:   http://localhost:5000/ping
echo.
echo   Presiona Ctrl+C para detener.
echo.

set PORT=5000
python app.py
pause
