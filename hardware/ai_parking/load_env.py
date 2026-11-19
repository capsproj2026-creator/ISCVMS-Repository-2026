# FILE MAP — where this file lives and which classes it connects to
# Location : hardware/ai_parking/load_env.py
# Mentioned by:
#   hardware/ai_parking/ai_parking_service.py
#   hardware/ai_parking/calibrate_zones.py
#   hardware/ai_parking/download_model.py
#   hardware/ai_parking/download_plate_model.py
#   hardware/ai_parking/probe_plate_cam.py
#   hardware/ai_parking/test_rtsp.py
#   hardware/ai_parking/test_yolo.py
#   scripts/write_mediamtx_config.py
"""Load project-root .env into os.environ for AI parking / CCTV Python tools.

Campus maintainers: edit the Laravel `.env` at the repo root — not a separate
Python env file. Keys used here include AI_CAMERA_*, AI_STREAM_PORT,
AI_PARKING_*, AI_LARAVEL_API_BASE.

Does not import APP_URL (ngrok hosts break occupancy POSTs).
Call load_project_env() before importing modules that read tunables at import time.
"""

from __future__ import annotations

import os
from pathlib import Path


# _strip_quotes — Strip quotes.

def _strip_quotes(value: str) -> str:
    value = value.strip()
    if len(value) >= 2 and value[0] == value[-1] and value[0] in ('"', "'"):
        return value[1:-1]
    return value


# load_project_env — Loads the project env.

def load_project_env() -> Path | None:
    """
    Load repo-root .env into os.environ for AI/CCTV Python tools.

    ===========================================================================
    HANDOVER: Call before importing modules that read tunables at import time
    (parking_rules, plate_ocr). Overwrites AI_* keys from .env. Never copies
    APP_URL (ngrok breaks occupancy POSTs). Returns Path to .env or None.
    ===========================================================================
    """
    root = Path(__file__).resolve().parents[2]
    env_path = root / ".env"
    if not env_path.is_file():
        return None

    mapping = {
        "AI_CAMERA_IP": "AI_CAMERA_IP",
        "AI_CAMERA_USER": "AI_CAMERA_USER",
        "AI_CAMERA_PASS": "AI_CAMERA_PASS",
        "AI_CAMERA_PORT": "AI_CAMERA_PORT",
        "AI_CAMERA_RTSP_PATH": "AI_CAMERA_RTSP_PATH",
        "AI_CAMERA_ID": "AI_CAMERA_ID",
        "AI_PARKING_API_TOKEN": "AI_PARKING_API_TOKEN",
        "AI_PARKING_AREA_ID": "AI_PARKING_AREA_ID",
        "AI_PARKING_OVERTIME_MINUTES": "AI_PARKING_OVERTIME_MINUTES",
        "AI_PARKING_VIOLATION_DEBOUNCE_MINUTES": "AI_PARKING_VIOLATION_DEBOUNCE_MINUTES",
        "AI_PARKING_OCR_ENABLED": "AI_PARKING_OCR_ENABLED",
        "AI_PARKING_OCR_EVERY_SEC": "AI_PARKING_OCR_EVERY_SEC",
        "AI_STREAM_HOST": "AI_STREAM_HOST",
        "AI_STREAM_PORT": "AI_STREAM_PORT",
        "AI_USE_WEBCAM": "AI_USE_WEBCAM",
        # Never copy APP_URL here — it may be an ngrok host that Python cannot POST to.
        "AI_LARAVEL_API_BASE": "AI_LARAVEL_API_BASE",
    }

    prefixes = ("AI_CAMERA_", "AI_PARKING_", "AI_STREAM_", "AI_USE_", "AI_LARAVEL_")

    for line in env_path.read_text(encoding="utf-8", errors="replace").splitlines():
        line = line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, _, raw = line.partition("=")
        key = key.strip()
        value = _strip_quotes(raw)

        if key in mapping:
            target = mapping[key]
            # Prefer .env over any stale parent-process values for AI keys.
            os.environ[target] = value
            continue

        if key.startswith(prefixes):
            os.environ[key] = value

    return env_path
