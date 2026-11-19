# Code handover comment style (campus maintainers)

Main CCTV / parking / hardware modules use a shared documentation pattern so the next team can set up and debug without tribal knowledge.

## Module header (file top)

```text
MODULE: FileName.php
PURPOSE: One-line job description
LAST UPDATED: YYYY-MM-DD
MAINTAINER NOTES:
    Risks, “do not change X without reading Y”, config keys, debug curls
```

## Main function header

Use a **DEVELOPER HANDOVER & INSTRUCTION MANUAL** block on public entry points:

1. **WHAT THIS DOES**
2. **CRITICAL BUSINESS / SAFETY RULES** (do not remove)
3. **SIDE EFFECTS & DEPENDENCIES**
4. **GOTCHAS & TROUBLESHOOTING**

Keep helpers short (`HANDOVER: …` one-liners). Do not narrate every line of code.

## Where to look first

| Area | Start here |
|------|------------|
| Live Cameras / AI monitor | `app/Http/Controllers/LiveCameraController.php` |
| Stream URLs / online flags | `app/Services/AiParkingHealthService.php` |
| Camera list from `.env` | `app/Services/AiCameraRegistry.php` |
| WebRTC optional path | `app/Services/WebRtcStream.php` · `docs/LIVE_CAMERA_WEBRTC.md` |
| Parking grids / layout | `app/Http/Controllers/ParkingController.php` |
| Campus AI + uplink | `hardware/ai_parking/` · `hardware/README.md` |
| RFID boom | `hardware/arduino/Entry/` · `hardware/README.md` |

Operational symptoms: `docs/TROUBLESHOOTING.md`.
