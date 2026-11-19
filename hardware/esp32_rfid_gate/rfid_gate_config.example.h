// FILE MAP — where this file lives and which classes it connects to
// Location : hardware/esp32_rfid_gate/rfid_gate_config.example.h
// Mentioned by:
//   hardware/esp32_rfid_gate/rfid_gate_common.h
//   hardware/esp32_rfid_gate_exit/rfid_gate_common.h
//   hardware/esp32_rfid_gate_exit/rfid_gate_config.h
//   hardware/arduino/Entry/rfid_gate_common.h
//   hardware/arduino/Entry/rfid_gate_config.h
//   hardware/arduino/Exit/rfid_gate_common.h
//   hardware/arduino/Exit/rfid_gate_config.h
//   scripts/sync-arduino-sketches.ps1
//   … +1 more files (search the project for this class name)
// RFID gate firmware calls POST /api/rfid/* (routes/api.php → class RfidGateController).
/**
 * Copy to rfid_gate_config.h and edit before flashing.
 * rfid_gate_config.h is gitignored — never commit WiFi passwords or tokens.
 */
#pragma once

// ========== NETWORK ==========
#define WIFI_SSID     "YOUR_WIFI_SSID"
#define WIFI_PASSWORD "YOUR_WIFI_PASSWORD"
// PC/server IPv4 (ipconfig). Laravel LAN front: port 8000
#define API_HOST       "192.168.1.100"
#define API_PORT       8000
#define API_BASE       "http://192.168.1.100:8000"
#define RFID_API_TOKEN "CHANGE_ME_MATCH_DOTENV_RFID_API_TOKEN"

#define USE_WIFI_MANAGER 0

#define GATE_OPEN_MS         5000UL
#define GATE_COOLDOWN_MS      400UL
#define SAME_UID_COOLDOWN_MS  900UL
#define SCAN_BLOCK_MS        1000UL
#define HEARTBEAT_MS         1500UL
#define SERVO_TEST_ON_BOOT       0

// BTS7960 boom. 200 mm at 7 mm/s needs 30 s. Set ACTUATOR_SWAP_DIR to 1 if backwards.
#define ACTUATOR_TRAVEL_MS   30000UL
#define ACTUATOR_SWAP_DIR        0

#define SERVO_OPEN_ANGLE      90
#define SERVO_CLOSE_ANGLE      0
#define SERVO_CLOSE_DELAY_MS 800UL
