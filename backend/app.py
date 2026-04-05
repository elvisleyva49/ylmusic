import os
import uuid
import threading
import zipfile
import shutil
import time
import logging
from pathlib import Path
from flask import Flask, request, jsonify, send_file
from flask_cors import CORS
import yt_dlp

# ── Logging ──────────────────────────────────────────────────────────────────
logging.basicConfig(level=logging.INFO, format="%(asctime)s [%(levelname)s] %(message)s")
log = logging.getLogger(__name__)

app = Flask(__name__)
CORS(app)  # Permite peticiones desde ProFreeHost (o cualquier origen)

# ── Directorios ───────────────────────────────────────────────────────────────
BASE_DIR   = Path(__file__).parent
JOBS_DIR   = BASE_DIR / "jobs"      # carpeta donde se guardan los trabajos
JOBS_DIR.mkdir(exist_ok=True)

# ── Estado global de trabajos ─────────────────────────────────────────────────
# { job_id: { status, total, done, errors, zip_path, created_at } }
jobs: dict[str, dict] = {}
jobs_lock = threading.Lock()

MAX_LINKS = 30           # límite por cola
WORKERS   = 5            # descargas paralelas por trabajo
JOB_TTL   = 3600         # segundos que se conserva el ZIP (1 hora)


# ─────────────────────────────────────────────────────────────────────────────
# Limpieza automática de trabajos viejos
# ─────────────────────────────────────────────────────────────────────────────
def cleanup_old_jobs():
    while True:
        time.sleep(300)  # cada 5 minutos
        now = time.time()
        with jobs_lock:
            to_delete = [jid for jid, j in jobs.items()
                         if now - j["created_at"] > JOB_TTL]
        for jid in to_delete:
            job_dir = JOBS_DIR / jid
            if job_dir.exists():
                shutil.rmtree(job_dir, ignore_errors=True)
            with jobs_lock:
                jobs.pop(jid, None)
            log.info(f"Trabajo expirado eliminado: {jid}")

threading.Thread(target=cleanup_old_jobs, daemon=True).start()


# ─────────────────────────────────────────────────────────────────────────────
# Función de descarga de un solo link
# ─────────────────────────────────────────────────────────────────────────────
def download_one(url: str, out_dir: Path, job_id: str):
    ydl_opts = {
        "format": "bestaudio/best",
        "outtmpl": str(out_dir / "%(title)s.%(ext)s"),
        "postprocessors": [{
            "key": "FFmpegExtractAudio",
            "preferredcodec": "mp3",
            "preferredquality": "192",
        }],
        "quiet": True,
        "no_warnings": True,
        "ignoreerrors": True,
        # Evita ban de YouTube en servidores cloud
        "sleep_interval": 1,
        "max_sleep_interval": 3,
    }
    try:
        with yt_dlp.YoutubeDL(ydl_opts) as ydl:
            info = ydl.extract_info(url, download=True)
            title = info.get("title", url) if info else url
            log.info(f"[{job_id}] ✓ {title}")
            return True
    except Exception as e:
        log.warning(f"[{job_id}] ✗ Error en {url}: {e}")
        return False


# ─────────────────────────────────────────────────────────────────────────────
# Worker principal del trabajo (corre en hilo separado)
# ─────────────────────────────────────────────────────────────────────────────
def process_job(job_id: str, urls: list[str]):
    job_dir = JOBS_DIR / job_id
    mp3_dir = job_dir / "mp3s"
    mp3_dir.mkdir(parents=True, exist_ok=True)

    with jobs_lock:
        jobs[job_id]["status"] = "downloading"

    semaphore = threading.Semaphore(WORKERS)
    threads   = []
    results   = []
    lock      = threading.Lock()

    def worker(url):
        with semaphore:
            ok = download_one(url, mp3_dir, job_id)
            with lock:
                results.append(ok)
                with jobs_lock:
                    jobs[job_id]["done"]   = len(results)
                    jobs[job_id]["errors"] = results.count(False)

    for url in urls:
        t = threading.Thread(target=worker, args=(url,))
        threads.append(t)
        t.start()

    for t in threads:
        t.join()

    # Comprimir en ZIP
    with jobs_lock:
        jobs[job_id]["status"] = "zipping"

    zip_path = job_dir / "YLMusic.zip"
    mp3_files = list(mp3_dir.glob("*.mp3"))

    if not mp3_files:
        with jobs_lock:
            jobs[job_id]["status"] = "error"
            jobs[job_id]["message"] = "No se pudo descargar ningún archivo."
        return

    with zipfile.ZipFile(zip_path, "w", zipfile.ZIP_DEFLATED) as zf:
        for mp3 in mp3_files:
            zf.write(mp3, mp3.name)

    # Eliminar MP3s sueltos para ahorrar espacio
    shutil.rmtree(mp3_dir, ignore_errors=True)

    with jobs_lock:
        jobs[job_id]["status"]   = "done"
        jobs[job_id]["zip_path"] = str(zip_path)
        jobs[job_id]["count"]    = len(mp3_files)

    log.info(f"[{job_id}] ZIP listo: {zip_path} ({len(mp3_files)} MP3s)")


# ─────────────────────────────────────────────────────────────────────────────
# ENDPOINTS
# ─────────────────────────────────────────────────────────────────────────────

@app.route("/ping", methods=["GET"])
def ping():
    """UptimeRobot usará este endpoint para mantener el servicio despierto."""
    return jsonify({"status": "ok", "service": "YL Music API"})


@app.route("/submit", methods=["POST"])
def submit():
    """
    Recibe lista de URLs de YouTube y crea un trabajo de descarga.
    Body JSON: { "urls": ["https://youtube.com/...", ...] }
    Responde:  { "job_id": "...", "total": N }
    """
    data = request.get_json(force=True, silent=True) or {}
    urls = data.get("urls", [])

    if not urls:
        return jsonify({"error": "No se enviaron URLs."}), 400

    # Filtrar URLs vacías y limitar a MAX_LINKS
    urls = [u.strip() for u in urls if u.strip()][:MAX_LINKS]

    if not urls:
        return jsonify({"error": "URLs inválidas."}), 400

    job_id = str(uuid.uuid4())
    with jobs_lock:
        jobs[job_id] = {
            "status":     "queued",
            "total":      len(urls),
            "done":       0,
            "errors":     0,
            "zip_path":   None,
            "created_at": time.time(),
            "message":    "",
        }

    threading.Thread(target=process_job, args=(job_id, urls), daemon=True).start()
    log.info(f"[{job_id}] Trabajo creado con {len(urls)} URLs")

    return jsonify({"job_id": job_id, "total": len(urls)})


@app.route("/status/<job_id>", methods=["GET"])
def status(job_id):
    """
    Consulta el estado de un trabajo.
    Responde: { status, total, done, errors, message? }
    """
    with jobs_lock:
        job = jobs.get(job_id)

    if not job:
        return jsonify({"error": "Trabajo no encontrado."}), 404

    resp = {
        "status":  job["status"],
        "total":   job["total"],
        "done":    job["done"],
        "errors":  job["errors"],
        "message": job.get("message", ""),
    }
    if job["status"] == "done":
        resp["count"] = job.get("count", 0)

    return jsonify(resp)


@app.route("/download/<job_id>", methods=["GET"])
def download(job_id):
    """Descarga el ZIP generado."""
    with jobs_lock:
        job = jobs.get(job_id)

    if not job:
        return jsonify({"error": "Trabajo no encontrado."}), 404
    if job["status"] != "done":
        return jsonify({"error": "El trabajo aún no está listo."}), 400

    zip_path = job.get("zip_path")
    if not zip_path or not Path(zip_path).exists():
        return jsonify({"error": "Archivo ZIP no encontrado."}), 404

    return send_file(
        zip_path,
        as_attachment=True,
        download_name="YLMusic.zip",
        mimetype="application/zip",
    )


# ─────────────────────────────────────────────────────────────────────────────
if __name__ == "__main__":
    port = int(os.environ.get("PORT", 5000))
    app.run(host="0.0.0.0", port=port, debug=False)
