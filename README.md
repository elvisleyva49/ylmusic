# 🎵 YL Music

Convierte hasta 30 links de YouTube a MP3 y los entrega en un ZIP.

```
Frontend (ProFreeHost / PHP)  ←→  Backend API (Render.com / Python)
```

---

## 📁 Estructura del proyecto

```
ylmusic/
├── backend/          ← Sube esto a Render.com
│   ├── app.py            API Flask + yt-dlp
│   ├── requirements.txt
│   ├── Dockerfile        Para Render (Docker)
│   ├── render.yaml
│   ├── start_local.sh    Arranque local Linux/Mac
│   └── start_local.bat   Arranque local Windows
│
└── frontend/         ← Sube esto a ProFreeHost
    ├── config.php        ← EDITA LA URL DE LA API AQUÍ
    └── index.php
```

---

## 🖥️ PRUEBA LOCAL (primero haz esto)

### Requisitos previos
- Python 3.10 o superior
- **ffmpeg** instalado y en el PATH
  - Windows: `winget install ffmpeg` o descarga de https://ffmpeg.org
  - Mac: `brew install ffmpeg`
  - Ubuntu: `sudo apt install ffmpeg`

### Paso 1 — Arrancar la API

**Windows:**
```
cd backend
start_local.bat
```

**Linux / Mac:**
```bash
cd backend
chmod +x start_local.sh
./start_local.sh
```

La API queda en: **http://localhost:5000**

Verifica que funciona abriendo: http://localhost:5000/ping
Deberías ver: `{"service":"YL Music API","status":"ok"}`

### Paso 2 — Arrancar el frontend PHP

Necesitas un servidor PHP local. Las opciones más fáciles:

**Opción A — PHP built-in server (si tienes PHP instalado):**
```bash
cd frontend
php -S localhost:8080
```
Abre: http://localhost:8080

**Opción B — XAMPP / WAMP / Laragon:**
Copia la carpeta `frontend/` dentro de `htdocs/` (XAMPP) o `www/` (WAMP).
Abre: http://localhost/ylmusic-frontend/

**Opción C — Abrir index.php directo en el navegador:**
Funciona si tienes PHP. Pero el `config.php` debe estar en la misma carpeta.

### Paso 3 — Probar

1. Pega 2-3 links de YouTube en el textarea
2. Haz clic en "Convertir y descargar"
3. Espera el progreso (cada canción tarda ~20-40 segundos)
4. Descarga el ZIP

---

## ☁️ DESPLIEGUE EN PRODUCCIÓN

### Backend → Render.com

1. Crea una cuenta en https://render.com (gratis, sin tarjeta)
2. Sube la carpeta `backend/` a un repositorio de GitHub
3. En Render: **New → Web Service → Connect GitHub → elige el repo**
4. Configura:
   - **Runtime**: Docker
   - **Plan**: Free
   - **Health Check Path**: `/ping`
5. Haz clic en **Deploy**
6. Espera ~5 minutos. Al terminar tendrás una URL como:
   `https://ylmusic-api.onrender.com`

**Mantener despierto (importante):**
- Regístrate gratis en https://uptimerobot.com
- Crea un monitor HTTP apuntando a: `https://tu-url.onrender.com/ping`
- Intervalo: cada 5 minutos
- Así el servidor nunca duerme

### Frontend → ProFreeHost

1. Edita `frontend/config.php`:
   ```php
   define('API_URL', 'https://ylmusic-api.onrender.com');  // Tu URL real
   ```
2. Sube `config.php` e `index.php` a ProFreeHost via FTP o File Manager
3. ¡Listo!

---

## ⚙️ Configuración avanzada

En `backend/app.py` puedes cambiar:

```python
MAX_LINKS = 30    # Máximo links por cola
WORKERS   = 5     # Descargas simultáneas (no subas de 5 en free tier)
JOB_TTL   = 3600  # Segundos que se guarda el ZIP (1 hora)
```

En `backend/app.py` la calidad de MP3 está en:
```python
"preferredquality": "192",  # Puedes poner "128", "192" o "320"
```

---

## ❓ Troubleshooting

| Problema | Solución |
|---|---|
| `ffmpeg not found` | Instala ffmpeg y agrégalo al PATH |
| La API no responde | Verifica que `start_local.bat` esté corriendo |
| Error CORS | Normal en prueba local — usa el frontend PHP, no abras el HTML directo |
| Render demora 1 min | Es el cold start del free tier — usa UptimeRobot para evitarlo |
| Error 403 de YouTube | yt-dlp puede fallar con ciertos videos con restricciones |

---

## 📜 Notas legales

Este proyecto descarga contenido público de YouTube para uso personal.
Asegúrate de cumplir con los Términos de Servicio de YouTube y las leyes
de copyright de tu país. Solo descarga contenido del que tengas derechos
o que sea de libre distribución.
