#!/bin/bash
# ============================================================
#  YL Music - Arranque local (sin Docker)
#  Requisitos: Python 3.10+, ffmpeg instalado en el sistema
# ============================================================

echo "======================================"
echo "  YL Music API - Prueba Local"
echo "======================================"

# Verificar Python
if ! command -v python3 &> /dev/null; then
    echo "[ERROR] Python3 no encontrado. Instálalo primero."
    exit 1
fi

# Verificar ffmpeg
if ! command -v ffmpeg &> /dev/null; then
    echo "[ADVERTENCIA] ffmpeg no encontrado."
    echo "  Instálalo: https://ffmpeg.org/download.html"
    echo "  En Windows: winget install ffmpeg"
    echo "  En Mac:     brew install ffmpeg"
    echo "  En Ubuntu:  sudo apt install ffmpeg"
    exit 1
fi

# Crear entorno virtual si no existe
if [ ! -d "venv" ]; then
    echo "[INFO] Creando entorno virtual..."
    python3 -m venv venv
fi

# Activar entorno virtual
source venv/bin/activate 2>/dev/null || source venv/Scripts/activate 2>/dev/null

# Instalar dependencias
echo "[INFO] Instalando dependencias..."
pip install -q -r requirements.txt

# Arrancar
echo ""
echo "[OK] API corriendo en: http://localhost:5000"
echo "[OK] Prueba de salud:   http://localhost:5000/ping"
echo ""
echo "  Presiona Ctrl+C para detener."
echo ""

export PORT=5000
python3 app.py
