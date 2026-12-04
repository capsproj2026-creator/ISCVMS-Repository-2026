#!/usr/bin/env python3
# FILE MAP — where this file lives and which classes it connects to
# Location : scripts/camera_uplink_relay.py
# Classes in this file: Hub, Handler, Server
# Type: script outside the website (run in a terminal, not in the browser).
# The web app lives in app/ and routes/. Camera and RFID hardware live in hardware/.
"""Serve the campus cameras on 127.0.0.1:18091.

nginx sends every viewer here. This process forwards that request to the SSH
tunnel on port 18090 when the tunnel answers, and serves the HTTPS uplink
when the tunnel is closed or accepts the connection without sending video.
"""

from __future__ import annotations

import json
import shutil
import socket
import subprocess
import tempfile
import threading
import time
from collections import deque
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path

LISTEN = ("127.0.0.1", 18091)
ENV_CANDIDATES = (
    Path("/home/iscvms/htdocs/iscvms.com/.env"),
    Path("/var/www/smart-campus/.env"),
)
TUNNEL = ("127.0.0.1", 18090)
TUNNEL_PROBE_SECONDS = 2.0
FRAME_TTL = 8.0
HEALTH_TTL = 12.0
WANTED_TTL = 30.0
CLIP_SECONDS = 60.0
CLIP_DIR = Path("/home/iscvms/htdocs/iscvms-uploads/private/incident-clips")


# load_token — a function in this file, not a class method.
# Load token.

def load_token() -> str:
    for env_path in ENV_CANDIDATES:
        if not env_path.is_file():
            continue
        for line in env_path.read_text(encoding="utf-8", errors="replace").splitlines():
            if line.startswith("AI_PARKING_API_TOKEN="):
                return line.split("=", 1)[1].strip().strip('"').strip("'")
    return ""


TOKEN = load_token()


# stream_path_for — a function in this file, not a class method.
# Stream path for.

def stream_path_for(path: str) -> str | None:
    if path.endswith(".mjpg"):
        return path
    for name in ("/snapshot.jpg", "/frame.jpg"):
        if path.endswith(name):
            return path[: -len(name)] + "/stream.mjpg"
    return None


# Class Hub in camera_uplink_relay.py.
# The methods indented under this class belong to it.

class Hub:
    # Class: Hub.
    # __init__ — Sets up a new camera_uplink_relay object with the values passed in.

    def __init__(self) -> None:
        self._lock = threading.Lock()
        self._cond = threading.Condition(self._lock)
        self._frames: dict[str, tuple[int, bytes, float]] = {}
        self._seq = 0
        self._health: tuple[bytes, float] | None = None
        self._wanted: dict[str, float] = {}
        self._recent: dict[str, deque[tuple[float, bytes]]] = {}

    # Class: Hub.
    # store_frame — Store frame.

    def store_frame(self, path: str, jpeg: bytes) -> None:
        with self._cond:
            now = time.monotonic()
            self._seq += 1
            self._frames[path] = (self._seq, jpeg, now)
            recent = self._recent.setdefault(path, deque())
            if not recent or now - recent[-1][0] >= 0.5:
                recent.append((now, jpeg))
            cutoff = now - CLIP_SECONDS
            while recent and recent[0][0] < cutoff:
                recent.popleft()
            self._cond.notify_all()

    # Class: Hub.
    # recent_jpegs — Frames kept for an incident clip.

    def recent_jpegs(self, path: str) -> list[bytes]:
        with self._lock:
            recent = self._recent.get(path)
            if not recent:
                return []
            return [jpeg for _stamp, jpeg in recent]

    # Class: Hub.
    # store_health — Store health.

    def store_health(self, body: bytes) -> None:
        with self._lock:
            self._health = (body, time.monotonic())

    # Class: Hub.
    # health_body — Health body.

    def health_body(self) -> bytes | None:
        with self._lock:
            if self._health and (time.monotonic() - self._health[1]) <= HEALTH_TTL:
                return self._health[0]
        return None

    # Class: Hub.
    # want — Want.

    def want(self, path: str) -> None:
        with self._lock:
            self._wanted[path] = time.monotonic()

    # Class: Hub.
    # wanted — Wanted.

    def wanted(self) -> list[str]:
        now = time.monotonic()
        with self._lock:
            for path in [p for p, at in self._wanted.items() if now - at > WANTED_TTL]:
                del self._wanted[path]
            return sorted(self._wanted)

    # Class: Hub.
    # latest — Latest.

    def latest(self, path: str) -> bytes | None:
        with self._lock:
            row = self._frames.get(path)
            if row and (time.monotonic() - row[2]) <= FRAME_TTL:
                return row[1]
        return None

    # Class: Hub.
    # wait_frame — Wait frame.

    def wait_frame(self, path: str, last_seq: int, timeout: float) -> tuple[int, bytes] | None:
        deadline = time.monotonic() + timeout
        with self._cond:
            while True:
                row = self._frames.get(path)
                if row and row[0] != last_seq and (time.monotonic() - row[2]) <= FRAME_TTL:
                    return row[0], row[1]
                remaining = deadline - time.monotonic()
                if remaining <= 0:
                    return None
                self._cond.wait(remaining)


HUB = Hub()


# open_tunnel — a function in this file, not a class method.
# Open tunnel.

def open_tunnel(path: str, timeout: float = TUNNEL_PROBE_SECONDS) -> tuple[socket.socket, bytes] | None:
    """Connect to the SSH tunnel and return the socket only after HTTP 200.

    A dead forward often still accepts the TCP connection and then sends
    nothing. That must not count as the tunnel being up.
    """
    if not path.startswith("/") or ".." in path or "\r" in path or "\n" in path:
        return None
    sock: socket.socket | None = None
    try:
        sock = socket.create_connection(TUNNEL, timeout=timeout)
        sock.settimeout(timeout)
        sock.sendall(
            f"GET {path} HTTP/1.1\r\nHost: 127.0.0.1\r\nConnection: close\r\nAccept: */*\r\n\r\n".encode("ascii")
        )
        buf = b""
        while b"\r\n" not in buf:
            chunk = sock.recv(128)
            if not chunk:
                sock.close()
                return None
            buf += chunk
            if len(buf) > 512:
                sock.close()
                return None
        parts = buf.split(b"\r\n", 1)[0].split()
        code = int(parts[1]) if len(parts) >= 2 and parts[1].isdigit() else 0
        if code != 200:
            sock.close()
            return None
        return sock, buf
    except (OSError, ValueError):
        if sock is not None:
            try:
                sock.close()
            except OSError:
                pass
        return None


# read_response_headers — a function in this file, not a class method.
# Read response headers.

def read_response_headers(sock: socket.socket, buf: bytes) -> tuple[dict[str, str], bytes] | None:
    try:
        while b"\r\n\r\n" not in buf:
            chunk = sock.recv(4096)
            if not chunk:
                return None
            buf += chunk
            if len(buf) > 65536:
                return None
    except OSError:
        return None
    raw, rest = buf.split(b"\r\n\r\n", 1)
    headers: dict[str, str] = {}
    for line in raw.split(b"\r\n")[1:]:
        if b":" not in line:
            continue
        name, value = line.decode("latin1", "replace").split(":", 1)
        headers[name.strip().lower()] = value.strip()
    return headers, rest


# tunnel_is_up — a function in this file, not a class method.
# Tunnel is up.

def tunnel_is_up() -> bool:
    opened = open_tunnel("/health")
    if opened is None:
        return False
    sock, _buf = opened
    try:
        sock.close()
    except OSError:
        pass
    return True


# proxy_tunnel — a function in this file, not a class method.
# Proxy tunnel.

def proxy_tunnel(handler: BaseHTTPRequestHandler, path: str) -> bool:
    """Send the tunnel's response to the viewer. False when the tunnel is not usable."""
    opened = open_tunnel(path)
    if opened is None:
        return False
    sock, buf = opened
    sent = False
    try:
        parsed = read_response_headers(sock, buf)
        if parsed is None:
            return False
        headers, rest = parsed
        handler.send_response(200)
        handler.send_header("Content-Type", headers.get("content-type", "application/octet-stream"))
        handler.send_header("Cache-Control", "no-store, private")
        handler.send_header("Connection", "close")
        if "content-length" in headers and not path.endswith(".mjpg"):
            handler.send_header("Content-Length", headers["content-length"])
        handler.end_headers()
        handler.close_connection = True
        sent = True
        if rest:
            handler.wfile.write(rest)
            handler.wfile.flush()
        sock.settimeout(15)
        while True:
            try:
                chunk = sock.recv(65536)
            except TimeoutError:
                if path.endswith(".mjpg"):
                    continue
                break
            if not chunk:
                break
            handler.wfile.write(chunk)
            handler.wfile.flush()
        return True
    except (BrokenPipeError, ConnectionResetError, TimeoutError, OSError):
        return sent
    finally:
        try:
            sock.close()
        except OSError:
            pass


# authorized — a function in this file, not a class method.
# Authorized.

def env_map() -> dict[str, str]:
    values: dict[str, str] = {}
    for env_path in ENV_CANDIDATES:
        if not env_path.is_file():
            continue
        for line in env_path.read_text(encoding="utf-8", errors="replace").splitlines():
            if not line or line.startswith("#") or "=" not in line:
                continue
            key, value = line.split("=", 1)
            values[key.strip()] = value.strip().strip('"').strip("'")
        break
    return values


def camera_stream_paths(camera_id: str) -> list[str]:
    """MJPEG paths that belong to one camera id, including the new Acad 1 camera."""
    want = (camera_id or "").strip().upper()
    env = env_map()
    paths: list[str] = []
    for index in range(1, 9):
        cid = env.get(f"AI_CAMERA_{index}_ID", "").upper()
        if want and cid != want:
            continue
        stream = env.get(f"AI_CAMERA_{index}_STREAM_PATH", "")
        if stream:
            paths.append(stream if stream.startswith("/") else "/" + stream)
        if cid:
            paths.append(f"/{cid}/stream.mjpg")
            paths.append(f"/{cid}/ai/stream.mjpg")
        if not want:
            break
    if want and want not in {part.strip("/") .split("/")[0].upper() for part in paths}:
        paths.append(f"/{want}/stream.mjpg")
        paths.append(f"/{want}/ai/stream.mjpg")
    if want in {"CAM-1", "CAM-AI-1"}:
        paths.insert(0, "/stream.mjpg")
    seen: list[str] = []
    for path in paths:
        if path not in seen:
            seen.append(path)
    return seen


def exchange_tunnel(method: str, path: str, body: bytes = b"", headers: dict[str, str] | None = None, timeout: float = 50.0):
    """Send one request to the campus AI service through the SSH tunnel."""
    if not path.startswith("/") or ".." in path:
        return None
    sock: socket.socket | None = None
    try:
        sock = socket.create_connection(TUNNEL, timeout=3)
        sock.settimeout(timeout)
        lines = [
            f"{method} {path} HTTP/1.1",
            "Host: 127.0.0.1",
            "Connection: close",
            "Accept: */*",
        ]
        if body:
            lines.append("Content-Type: application/json")
            lines.append(f"Content-Length: {len(body)}")
        for name, value in (headers or {}).items():
            if name.lower() in {"host", "content-length", "connection", "content-type", "accept"}:
                continue
            if "\r" in value or "\n" in value:
                continue
            lines.append(f"{name}: {value}")
        sock.sendall(("\r\n".join(lines) + "\r\n\r\n").encode("ascii") + body)
        buf = b""
        while b"\r\n\r\n" not in buf:
            chunk = sock.recv(4096)
            if not chunk:
                break
            buf += chunk
            if len(buf) > 2_000_000:
                break
        if b"\r\n\r\n" not in buf:
            return None
        head, rest = buf.split(b"\r\n\r\n", 1)
        status_line = head.split(b"\r\n", 1)[0].split()
        status = int(status_line[1]) if len(status_line) >= 2 and status_line[1].isdigit() else 0
        header_map: dict[str, str] = {}
        for line in head.split(b"\r\n")[1:]:
            if b":" not in line:
                continue
            name, value = line.decode("latin1", "replace").split(":", 1)
            header_map[name.strip().lower()] = value.strip()
        remaining = int(header_map.get("content-length") or "0")
        while remaining and len(rest) < remaining:
            chunk = sock.recv(min(65536, remaining - len(rest)))
            if not chunk:
                break
            rest += chunk
        if remaining:
            rest = rest[:remaining]
        return status, header_map.get("content-type", "application/octet-stream"), rest
    except (OSError, ValueError):
        return None
    finally:
        if sock is not None:
            try:
                sock.close()
            except OSError:
                pass


def write_clip(frames: list[bytes], target: Path) -> bool:
    """Turn stored JPEG frames into an MP4 the browser can play."""
    ffmpeg = shutil.which("ffmpeg")
    if ffmpeg is None or len(frames) < 1:
        return False
    target.parent.mkdir(parents=True, exist_ok=True)
    with tempfile.TemporaryDirectory(prefix="iscvms-clip-") as folder:
        folder_path = Path(folder)
        for index, jpeg in enumerate(frames):
            (folder_path / f"{index:04d}.jpg").write_bytes(jpeg)
        try:
            proc = subprocess.run(
                [
                    ffmpeg,
                    "-y",
                    "-framerate",
                    "2",
                    "-i",
                    str(folder_path / "%04d.jpg"),
                    "-vf",
                    "scale=1280:-2",
                    "-c:v",
                    "libx264",
                    "-pix_fmt",
                    "yuv420p",
                    "-movflags",
                    "+faststart",
                    str(target),
                ],
                capture_output=True,
                timeout=90,
            )
        except (OSError, subprocess.TimeoutExpired):
            return False
    return proc.returncode == 0 and target.is_file() and target.stat().st_size >= 32


def save_clip_from_buffer(camera_id: str, filename: str) -> dict:
    frames: list[bytes] = []
    used = ""
    for path in camera_stream_paths(camera_id):
        got = HUB.recent_jpegs(path)
        if len(got) > len(frames):
            frames = got
            used = path
    if not frames:
        return {"ok": False, "message": "No recent frames to save. The camera needs a live picture from the last minute."}
    safe = Path(filename).name.strip() or f"clip-{int(time.time())}.mp4"
    if not safe.lower().endswith(".mp4"):
        safe += ".mp4"
    if ".." in safe:
        return {"ok": False, "message": "Invalid clip filename."}
    target = CLIP_DIR / safe
    if not write_clip(frames, target):
        return {"ok": False, "message": "Could not encode the incident clip."}
    return {
        "ok": True,
        "filename": safe,
        "frames": len(frames),
        "camera_id": camera_id or used,
        "path": str(target),
    }


def authorized(handler: BaseHTTPRequestHandler) -> bool:
    if not TOKEN:
        return False
    got = (handler.headers.get("X-AI-TOKEN") or "").strip()
    if len(got) != len(TOKEN):
        return False
    diff = 0
    for a, b in zip(got, TOKEN):
        diff |= ord(a) ^ ord(b)
    return diff == 0


# read_body — a function in this file, not a class method.
# Read body.

def read_body(handler: BaseHTTPRequestHandler):
    encoding = (handler.headers.get("Transfer-Encoding") or "").lower()
    if "chunked" in encoding:
        while True:
            line = handler.rfile.readline()
            if not line:
                return
            size = int(line.strip().split(b";", 1)[0] or b"0", 16)
            if size == 0:
                handler.rfile.readline()
                return
            chunk = handler.rfile.read(size)
            handler.rfile.read(2)
            if chunk:
                yield chunk
        return
    length = int(handler.headers.get("Content-Length") or 0)
    remaining = length
    while remaining > 0:
        chunk = handler.rfile.read(min(65536, remaining))
        if not chunk:
            return
        remaining -= len(chunk)
        yield chunk


# parse_jpegs — a function in this file, not a class method.
# Parse jpegs.

def parse_jpegs(chunks, on_jpeg) -> None:
    buf = b""
    marker = b"\r\n\r\n"
    for chunk in chunks:
        buf += chunk
        while True:
            header_at = buf.find(b"Content-Length:")
            if header_at < 0:
                if len(buf) > 2_000_000:
                    buf = buf[-4096:]
                break
            split = buf.find(marker, header_at)
            if split < 0:
                break
            header = buf[header_at:split].decode("latin1", "replace")
            length = 0
            for line in header.split("\r\n"):
                if line.lower().startswith("content-length:"):
                    length = int(line.split(":", 1)[1].strip() or 0)
            start = split + len(marker)
            end = start + length
            if len(buf) < end:
                break
            jpeg = buf[start:end]
            buf = buf[end:]
            if jpeg.startswith(b"\xff\xd8"):
                on_jpeg(jpeg)


# Class Handler in camera_uplink_relay.py.
# The methods indented under this class belong to it.

class Handler(BaseHTTPRequestHandler):
    protocol_version = "HTTP/1.1"

    # Class: Handler.
    # log_message — Log message.

    def log_message(self, fmt: str, *args) -> None:
        return

    # Class: Handler.
    # _json — Json.

    def _json(self, code: int, payload: dict) -> None:
        body = json.dumps(payload).encode("utf-8")
        self.send_response(code)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(body)))
        self.send_header("Cache-Control", "no-store")
        self.end_headers()
        self.wfile.write(body)

    # Class: Handler.
    # _bytes — Bytes.

    def _bytes(self, content_type: str, body: bytes) -> None:
        self.send_response(200)
        self.send_header("Content-Type", content_type)
        self.send_header("Content-Length", str(len(body)))
        self.send_header("Cache-Control", "no-store, private")
        self.end_headers()
        self.wfile.write(body)

    # Class: Handler.
    # do_GET — Do GET.

    def do_GET(self) -> None:
        path = self.path.split("?", 1)[0]
        if path == "/status":
            if not authorized(self):
                self._json(401, {"ok": False})
                return
            self._json(200, {"ok": True, "tunnel": tunnel_is_up(), "wanted": HUB.wanted()})
            return
        if path == "/health":
            if proxy_tunnel(self, "/health"):
                return
            body = HUB.health_body()
            if body is None:
                self._json(503, {"ok": False})
                return
            self._bytes("application/json", body)
            return

        if path.startswith("/incident-clip/"):
            name = Path(path[len("/incident-clip/"):]).name
            if not name.lower().endswith(".mp4") or ".." in name:
                self.send_error(404)
                return
            local = CLIP_DIR / name
            if local.is_file() and local.stat().st_size >= 32:
                self._bytes("video/mp4", local.read_bytes())
                return
            forwarded = exchange_tunnel(
                "GET",
                "/incident-clip/" + name,
                headers={"X-AI-TOKEN": self.headers.get("X-AI-TOKEN") or ""},
            )
            if forwarded is None or forwarded[0] != 200 or len(forwarded[2]) < 32:
                self.send_error(404)
                return
            self._bytes("video/mp4", forwarded[2])
            return

        stream_path = stream_path_for(path)
        if stream_path is None:
            self.send_error(404)
            return
        if proxy_tunnel(self, path):
            return
        HUB.want(stream_path)

        if not path.endswith(".mjpg"):
            jpeg = HUB.latest(stream_path)
            if jpeg is None:
                self.send_error(503)
                return
            self._bytes("image/jpeg", jpeg)
            return

        self.send_response(200)
        self.send_header("Cache-Control", "no-cache, no-store, private")
        self.send_header("Content-Type", "multipart/x-mixed-replace; boundary=frame")
        self.send_header("Connection", "close")
        self.end_headers()
        self.close_connection = True
        last = 0
        try:
            while True:
                HUB.want(stream_path)
                row = HUB.wait_frame(stream_path, last, 3)
                if row is None:
                    # Keep the picture up while the camera PC is still posting.
                    # A new viewer tries the tunnel again on the next request.
                    if HUB.health_body() is None:
                        break
                    continue
                last, jpeg = row
                self.wfile.write(b"--frame\r\n")
                self.wfile.write(b"Content-Type: image/jpeg\r\n")
                self.wfile.write(f"Content-Length: {len(jpeg)}\r\n\r\n".encode("ascii"))
                self.wfile.write(jpeg)
                self.wfile.write(b"\r\n")
                self.wfile.flush()
        except (BrokenPipeError, ConnectionResetError, OSError):
            return

    # Class: Handler.
    # do_POST — Do POST.

    def do_POST(self) -> None:
        path = self.path.split("?", 1)[0]
        if not authorized(self):
            self._json(401, {"ok": False})
            return
        if path == "/health":
            raw = b"".join(read_body(self))
            if len(raw) > 65536:
                self._json(413, {"ok": False})
                return
            HUB.store_health(raw)
            self._json(200, {"ok": True})
            return
        if path == "/save-clip":
            raw = b"".join(read_body(self))
            if len(raw) > 32768:
                self._json(413, {"ok": False, "message": "Clip request is too large."})
                return
            forwarded = exchange_tunnel(
                "POST",
                "/save-clip",
                raw,
                headers={"X-AI-TOKEN": self.headers.get("X-AI-TOKEN") or ""},
            )
            if forwarded is not None and forwarded[0] == 200:
                try:
                    parsed = json.loads(forwarded[2].decode("utf-8"))
                except ValueError:
                    parsed = None
                if isinstance(parsed, dict) and parsed.get("ok"):
                    self._bytes("application/json", forwarded[2])
                    return
            try:
                payload = json.loads(raw.decode("utf-8") or "{}")
            except ValueError:
                payload = {}
            if not isinstance(payload, dict):
                payload = {}
            result = save_clip_from_buffer(
                str(payload.get("camera_id") or ""),
                str(payload.get("filename") or ""),
            )
            self._json(200 if result.get("ok") else 422, result)
            return
        if path != "/push":
            self.send_error(404)
            return
        stream_path = (self.headers.get("X-Stream-Path") or "").split("?", 1)[0]
        if not stream_path.startswith("/") or ".." in stream_path or not stream_path.endswith(".mjpg"):
            self._json(422, {"ok": False})
            return

        # Class: Handler.
        # on_jpeg — On jpeg.

        def on_jpeg(jpeg: bytes) -> None:
            HUB.store_frame(stream_path, jpeg)

        self.close_connection = True
        try:
            parse_jpegs(read_body(self), on_jpeg)
            self._json(200, {"ok": True})
        except (ValueError, OSError):
            pass


# Class Server in camera_uplink_relay.py.
# The methods indented under this class belong to it.

class Server(ThreadingHTTPServer):
    daemon_threads = True


# main — a function in this file, not a class method.
# Starts the program. Follow the lines below from top to bottom.

def main() -> None:
    if not TOKEN:
        raise SystemExit("AI_PARKING_API_TOKEN is missing")
    server = Server(LISTEN, Handler)
    print("camera uplink relay on 127.0.0.1:18091", flush=True)
    server.serve_forever()


if __name__ == "__main__":
    main()
