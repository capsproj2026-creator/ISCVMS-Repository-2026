# FILE MAP — where this file lives and which classes it connects to
# Location : hardware/ai_parking/_rtsp_probe.py
# Type: test, probe, or helper script. This is not the always-running service.
# Live AI service: hardware/ai_parking/ai_parking_service.py
"""Grab one CAM-1 frame. Prints status only."""
import os
from pathlib import Path

import cv2

env_path = Path(__file__).resolve().parents[2] / ".env"
vals = {}
for line in env_path.read_text(encoding="utf-8").splitlines():
    line = line.strip()
    if not line or line.startswith("#") or "=" not in line:
        continue
    key, value = line.split("=", 1)
    vals[key.strip()] = value.strip().strip('"').strip("'")

ip = vals["AI_CAMERA_1_IP"]
user = vals["AI_CAMERA_1_USER"]
password = vals["AI_CAMERA_1_PASS"]
path = vals.get("AI_CAMERA_1_PREVIEW_RTSP_PATH") or "/cam/realmonitor?channel=1&subtype=1"
os.environ["OPENCV_FFMPEG_CAPTURE_OPTIONS"] = (
    "rtsp_transport;tcp|stimeout;8000000|fflags;nobuffer|flags;low_delay"
)
url = f"rtsp://{user}:{password}@{ip}:554{path}"
cap = cv2.VideoCapture(url, cv2.CAP_FFMPEG)
opened = cap.isOpened()
ok, frame = (False, None)
if opened:
    ok, frame = cap.read()
shape = None if frame is None else f"{frame.shape[1]}x{frame.shape[0]}"
print(f"opened={opened} frame={bool(ok)} shape={shape}", flush=True)
cap.release()
raise SystemExit(0 if ok else 1)
