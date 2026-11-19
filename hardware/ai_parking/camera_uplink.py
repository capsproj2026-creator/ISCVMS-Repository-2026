#!/usr/bin/env python3
# FILE MAP — where this file lives and which classes it connects to
# Location : hardware/ai_parking/camera_uplink.py
# Classes in this file: Pushers
# Mentioned by:
#   hardware/ai_parking/ai_parking_service.py
#   scripts/install-camera-uplink.sh
#   scripts/start-camera-uplink.ps1
#   scripts/status-system.ps1
#   scripts/stop-system.ps1
"""
MODULE: camera_uplink.py
PURPOSE: HTTPS backup path that pushes campus MJPEG to iscvms.com when SSH tunnel is down.
LAST UPDATED: 2026-11-17
MAINTAINER NOTES:
    Preferred path is SSH -R 127.0.0.1:18090:127.0.0.1:<AI_STREAM_PORT>.
    This process MUST stay idle while status.tunnel is true (do not double-send).
    AI_STREAM_PORT and AI_PARKING_API_TOKEN must match .env / VPS.
    Start: .\\scripts\\start-camera-uplink.ps1  |  VPS: scripts/install-camera-uplink.sh

Flow: ai_parking_service /health+MJPEG → POST /camera-uplink/* → nginx /cctv/

Debug:
    "unreachable" → AI down or token/status bad
    /cctv 501 with tunnel up → wrong -R port (use 8091 if AI_STREAM_PORT=8091)
"""

from __future__ import annotations

import json
import threading
import time
from http.client import HTTPSConnection
from pathlib import Path
from urllib.error import URLError
from urllib.request import Request, urlopen

ROOT = Path(__file__).resolve().parents[2]
# Use apex host — www.iscvms.com redirects and this client does not follow POST redirects.
SITE = "iscvms.com"


# _env_value — Env value.

def _env_value(key: str, default: str = "") -> str:
    """Read a single KEY=value from the project .env (no shell required)."""
    env = ROOT / ".env"
    if not env.is_file():
        return default
    for line in env.read_text(encoding="utf-8", errors="replace").splitlines():
        if line.startswith(key + "="):
            return line.split("=", 1)[1].strip().strip('"').strip("'")
    return default


# load_token — Loads the token.

def load_token() -> str:
    # Must match Laravel / nginx uplink auth on the VPS.
    return _env_value("AI_PARKING_API_TOKEN")


TOKEN = load_token()
# LOCAL MJPEG base — keep in sync with AI_STREAM_PORT in .env (8091 on this campus PC).
LOCAL = f"http://127.0.0.1:{_env_value('AI_STREAM_PORT', '8090') or '8090'}"


# log — Writes a value.

def log(message: str) -> None:
    print(time.strftime("%H:%M:%S"), message, flush=True)


# local_health — Local health.

def local_health() -> dict | None:
    """GET campus AI /health. None = AI down → uplink pauses."""
    try:
        with urlopen(LOCAL + "/health", timeout=4) as response:
            body = json.loads(response.read().decode("utf-8"))
    except (URLError, TimeoutError, OSError, ValueError):
        return None
    return body if isinstance(body, dict) else None


# site_status — Site status.

def site_status() -> dict | None:
    """Ask VPS whether SSH tunnel is up and which MJPEG paths viewers want."""
    request = Request(f"https://{SITE}/camera-uplink/status", headers={"X-AI-TOKEN": TOKEN})
    try:
        with urlopen(request, timeout=8) as response:
            body = json.loads(response.read().decode("utf-8"))
    except (URLError, TimeoutError, OSError, ValueError):
        return None
    if not isinstance(body, dict) or not body.get("ok"):
        return None
    return body


# post_health — Sends the health to the server.

def post_health(health: dict) -> None:
    """Publish campus /health JSON so the site can mark cameras online/offline."""
    raw = json.dumps(health).encode("utf-8")
    connection = HTTPSConnection(SITE, timeout=10)
    try:
        connection.request(
            "POST",
            "/camera-uplink/health",
            body=raw,
            headers={"X-AI-TOKEN": TOKEN, "Content-Type": "application/json"},
        )
        connection.getresponse().read()
    except OSError:
        pass
    finally:
        connection.close()


# push_once — Push once.

def push_once(path: str, stop: threading.Event) -> None:
    """Stream one MJPEG path (e.g. /stream.mjpg) to the VPS as chunked POST."""
    local = None
    connection = HTTPSConnection(SITE, timeout=30)
    try:
        local = urlopen(LOCAL + path, timeout=10)
        connection.putrequest("POST", "/camera-uplink/push")
        connection.putheader("X-AI-TOKEN", TOKEN)
        connection.putheader("X-Stream-Path", path)
        connection.putheader("Content-Type", "multipart/x-mixed-replace; boundary=frame")
        connection.putheader("Transfer-Encoding", "chunked")
        connection.endheaders()
        while not stop.is_set():
            chunk = local.read1(65536)
            if not chunk:
                break
            connection.send(f"{len(chunk):X}\r\n".encode("ascii") + chunk + b"\r\n")
        connection.send(b"0\r\n\r\n")
    except (URLError, TimeoutError, OSError, ValueError):
        pass
    finally:
        if local is not None:
            try:
                local.close()
            except OSError:
                pass
        connection.close()


# push_worker — Push worker.

def push_worker(path: str, stop: threading.Event) -> None:
    """Reconnect loop for a single viewer-requested path."""
    while not stop.is_set():
        push_once(path, stop)
        stop.wait(2)


# valid_path — Checks that the path is safe to use.

def valid_path(path: object) -> bool:
    # Only allow absolute .mjpg paths — blocks path traversal in "wanted" list.
    return isinstance(path, str) and path.startswith("/") and path.endswith(".mjpg") and ".." not in path


# Class Pushers in camera_uplink.py.
# The methods indented under this class belong to it.

class Pushers:
    """One background thread per MJPEG path currently watched on the site."""

    # Class: Pushers.
    # __init__ — Fills in a new object with the values it needs.

    def __init__(self) -> None:
        self._workers: dict[str, tuple[threading.Thread, threading.Event]] = {}

    # Class: Pushers.
    # sync — Starts or stops the camera push threads.

    def sync(self, wanted: list[str]) -> None:
        for path in list(self._workers):
            if path not in wanted:
                self._workers.pop(path)[1].set()
        for path in wanted:
            row = self._workers.get(path)
            if row and row[0].is_alive():
                continue
            stop = threading.Event()
            thread = threading.Thread(target=push_worker, args=(path, stop), daemon=True, name=f"uplink{path}")
            self._workers[path] = (thread, stop)
            thread.start()

    # Class: Pushers.
    # stop_all — Stops every camera push thread.

    def stop_all(self) -> None:
        self.sync([])


# main — Starts the program. Follow the lines below from top to bottom.

def main() -> None:
    """Sends the camera feed to the site only while the tunnel is down.

    It checks local /health and the site status. A push starts only when both
    answers are present and tunnel is explicitly false. The site host must be
    iscvms.com, and the local port must match AI_STREAM_PORT.
    """
    if not TOKEN:
        raise SystemExit("AI_PARKING_API_TOKEN is missing from .env")
    log("Camera uplink ready. The live feed uses the tunnel whenever the tunnel is up.")
    pushers = Pushers()
    sending = False
    while True:
        try:
            health = local_health()
            status = site_status() if health else None
            # Only push when tunnel is explicitly down; pause if AI or site unreachable.
            should_send = bool(health and status and status.get("tunnel") is False)
            if should_send:
                if not sending:
                    log("Tunnel is down. Sending the camera feed to iscvms.com over HTTPS.")
                post_health(health)
                wanted = [p for p in status.get("wanted") or [] if valid_path(p)]
                pushers.sync(wanted)
            else:
                if sending:
                    reason = "Tunnel is up again." if status and status.get("tunnel") else "Camera service or site unreachable."
                    log(f"{reason} Uplink paused.")
                pushers.stop_all()
            sending = should_send
            time.sleep(3 if should_send else 5)
        except KeyboardInterrupt:
            pushers.stop_all()
            return
        except Exception as error:
            log(f"Uplink error: {error}")
            time.sleep(5)


if __name__ == "__main__":
    main()
