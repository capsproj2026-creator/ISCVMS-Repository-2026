# Hardware — campus setup & maintenance

Physical devices for Smart Campus VMS. The website (iscvms.com) never talks to cameras or RFID readers directly; **this PC / these ESP32 boards** do.

| Subsystem | Folder | Role |
|-----------|--------|------|
| Entry / Exit boom + RFID | `arduino/Entry`, `arduino/Exit` | Flash these in Arduino IDE (preferred) |
| Gate firmware (shared) | `esp32_rfid_gate/rfid_gate_common.h` | Source of truth; synced into Arduino folders |
| Desk RFID enroll | `esp32_rfid_enroll/` | Assign card UIDs in admin (not the live gate) |
| CCTV + AI parking | `ai_parking/` | Dahua RTSP → MJPEG/YOLO → site `/cctv` |

---

## 1. RFID boom gate (ESP32)

### What to flash
1. Run `sync-arduino.bat` from the project root.
2. Open `%USERPROFILE%\OneDrive\Documents\Arduino\Entry\Entry.ino` → flash to **Entry** ESP32 (RC522 + BTS7960).
3. Open `...\Arduino\Exit\Exit.ino` → flash to **Exit** ESP32 (RC522 only).

### What to edit before flash
File: `rfid_gate_config.h` (both Entry and Exit — keep them identical for Wi‑Fi/API):

| Define | Meaning |
|--------|---------|
| `WIFI_SSID` / `WIFI_PASSWORD` | Campus or lab Wi‑Fi |
| `API_HOST` / `API_BASE` / `API_PORT` | Usually `iscvms.com` + `443` (HTTPS) |
| `RFID_API_TOKEN` | Must match Laravel `.env` `RFID_API_TOKEN` |
| `ACTUATOR_TRAVEL_MS` | How long the linear actuator runs (default 30 s) |
| `ACTUATOR_SWAP_DIR` | Set `1` if open/close are reversed |
| `USE_WIFI_MANAGER` | `0` = use defines above; `1` = phone portal `Gate-Setup` |

`GATE_ID` / `DIRECTION` / `ACTUATOR_MODE` live in the `.ino` only — do not put them in config.

### Wiring (Entry)
See `docs/Entry-Gate-Wiring.docx`. Summary:
- RC522 → ESP32 SPI (SDA 5, SCK 18, MOSI 23, MISO 19, RST 22, 3.3V)
- BTS7960 → RPWM **GPIO 33**, LPWM **GPIO 32**, 12 V through emergency stop
- Exit board: RFID only; boom opens via Laravel heartbeat to Entry

### Debug (Serial 115200)
| Symptom | Check |
|---------|--------|
| Wi‑Fi fail | SSID/password; same 2.4 GHz LAN; Serial prints |
| API deny / timeout | `API_HOST`, token, `ping`/`curl` from PC to site |
| RFID no UID | Wiring 3.3V only (not 5V), SPI pins, `RFID OK` in Serial |
| Boom wrong way | `ACTUATOR_SWAP_DIR 1`, re-flash Entry |
| Exit tap OK but boom still | Entry online + heartbeat; Laravel reachable |

More: `esp32_rfid_gate/README.md`, `arduino/README.md`.

---

## 2. CCTV + AI parking (campus PC)

### Daily start (CCTV → iscvms.com)
```powershell
# One command: AI on AI_STREAM_PORT + SSH tunnel + HTTPS uplink
.\scripts\start-cctv.ps1

# Full website stack (optional):
.\scripts\start-system.ps1

# Status:
.\scripts\status-system.ps1
```
Leave the AI / tunnel / uplink windows open. Do **not** hand-type SSH `-R …:8090` when `AI_STREAM_PORT=8091`.

**Survive reboot** (this Windows user, at logon):
```powershell
.\scripts\install-cctv-autostart.ps1
# Test: Start-ScheduledTask -TaskName 'ISCVMS-CCTV-Autostart'
# Remove: .\scripts\uninstall-cctv-autostart.ps1
```
Sign in on this campus PC after boot (task runs in your session). Log: `storage\logs\cctv-autostart.log`.

### What to edit
Project root `.env` — `AI_CAMERA_1/2/3_*`, `AI_STREAM_PORT`, `AI_PARKING_API_TOKEN`, `AI_LARAVEL_API_BASE`.

| Change | Action |
|--------|--------|
| Camera IP | Update `AI_CAMERA_N_IP`, restart AI process |
| New parking slots | `python calibrate_zones.py --live --camera N` then restart AI |
| YOLO sensitivity | `AI_PARKING_CONF` in `.env` |
| OCR on/off | `AI_PARKING_OCR_ENABLED=1` |

### Debug
```text
curl http://127.0.0.1:8091/health
curl https://www.iscvms.com/cctv/stream.mjpg
```
Live page: https://www.iscvms.com/guard/live-cameras

Details: `ai_parking/README.md`, comments in `ai_parking_service.py` / `camera_uplink.py`.

---

## 3. RFID enroll desk reader

Flash `esp32_rfid_enroll/esp32_rfid_enroll.ino` on a **third** ESP32.  
Edit `rfid_enroll_config.h` (Wi‑Fi + API token). Posts to `/api/rfid/enroll` only — does not open the boom.

---

## 4. After hardware changes
1. Re-flash affected ESP32(s) or restart AI/uplink/tunnel.
2. On VPS after camera display name/IP edits: `php artisan config:clear`.
3. Confirm with `.\scripts\status-system.ps1` and a live RFID tap / Live Cameras refresh.

See also: `docs/TROUBLESHOOTING.md`, `docs/Entry-Gate-Wiring.docx`, `docs/CODE_HANDOVER_COMMENTS.md` (how main functions are documented in code).
