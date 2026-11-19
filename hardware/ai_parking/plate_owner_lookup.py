# FILE MAP — where this file lives and which classes it connects to
# Location : hardware/ai_parking/plate_owner_lookup.py
# Mentioned by:
#   hardware/ai_parking/ai_parking_service.py
#   hardware/ai_parking/plate_ocr.py
#   hardware/ai_parking/plate_text.py
# Connects to the Laravel API: routes/api.php (prefix /api) → classes in app/Http/Controllers/Api/.
"""Laravel plate → owner lookup for overlay cache (non-blocking).

Uses AI_LARAVEL_API_BASE + AI_PARKING_API_TOKEN (prefer https://iscvms.com, not www).
Failures are soft — overlay still shows plate text without owner name.
"""

from __future__ import annotations

import json
import os
import threading
from typing import TYPE_CHECKING, Callable, Optional
from urllib import request as urlrequest
from urllib.error import HTTPError, URLError

if TYPE_CHECKING:
    from parking_rules import TrackMemory

API_BASE = os.getenv("AI_LARAVEL_API_BASE", "http://127.0.0.1:8000").rstrip("/")
if API_BASE in {"https://www.iscvms.com", "http://www.iscvms.com"}:
    API_BASE = "https://iscvms.com"
AI_API_TOKEN = os.getenv("AI_PARKING_API_TOKEN", "").strip() or os.getenv(
    "AI_API_TOKEN", ""
).strip()
LOOKUP_TIMEOUT_SEC = float(os.getenv("AI_PARKING_LOOKUP_TIMEOUT_SEC", "2.0"))

_logged_fail = False
_fail_lock = threading.Lock()


# lookup_plate — Looks up the plate.

def lookup_plate(plate: str) -> Optional[dict]:
    """Synchronous POST /api/ai-parking/plate-lookup. Returns identity dict or None."""
    global _logged_fail
    plate = (plate or "").strip().upper()
    if not plate:
        return None

    body = json.dumps({"plate": plate}).encode("utf-8")
    req = urlrequest.Request(
        f"{API_BASE}/api/ai-parking/plate-lookup",
        data=body,
        headers={
            "Content-Type": "application/json",
            "X-AI-TOKEN": AI_API_TOKEN,
            "Accept": "application/json",
        },
        method="POST",
    )
    try:
        with urlrequest.urlopen(req, timeout=LOOKUP_TIMEOUT_SEC) as resp:
            payload = json.loads(resp.read().decode("utf-8"))
            data = payload.get("data") if isinstance(payload, dict) else None
            return data if isinstance(data, dict) else None
    except (HTTPError, URLError, TimeoutError, json.JSONDecodeError, OSError) as e:
        with _fail_lock:
            if not _logged_fail:
                print(f"Plate lookup failed (will retry quietly): {e}")
                _logged_fail = True
        return None


# lookup_plate_async — Looks up the plate async.

def lookup_plate_async(mem: "TrackMemory", on_done: Optional[Callable[[], None]] = None) -> None:
    """Fire-and-forget owner lookup once plate is locked on a track."""
    if not mem.needs_owner_lookup():
        return
    plate = mem.plate
    if not plate:
        return
    mem.lookup_pending = True

    # _run — Run.

    def _run():
        try:
            data = lookup_plate(plate)
            # Track may have changed plate while we waited.
            if mem.plate == plate and mem.plate_status == "ok":
                # `lookup_plate()` returns None ONLY on network/HTTP/parse failure —
                # Laravel's /plate-lookup endpoint always returns a data dict (with
                # registered=false) for a genuinely unregistered plate, never null.
                # So caching None as "Unknown" here would permanently freeze the
                # overlay on a transient network hiccup even though Laravel's own
                # server-side lookup (used for Latest Detections) succeeds fine.
                # Leave lookup_pending/lookup_done_at untouched so it retries later.
                if data is not None:
                    mem.apply_owner_lookup(data)
                else:
                    mem.lookup_pending = False
                    print(f"Plate lookup: no response for {plate!r} — will retry")
            else:
                mem.lookup_pending = False
        except Exception as e:
            mem.lookup_pending = False
            print(f"Plate lookup worker error: {e}")
        finally:
            if on_done:
                on_done()

    threading.Thread(target=_run, daemon=True, name="plate-owner-lookup").start()
