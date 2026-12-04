// FILE MAP — where this file lives and which classes it connects to
// Location : hardware/esp32_rfid_gate/rfid_gate_common.h
// Classes in this file: ScanResult
// Header files included by this file:
//   rfid_gate_config.h
// Mentioned by:
//   hardware/esp32_rfid_gate/esp32_rfid_gate.ino
//   hardware/esp32_rfid_gate_exit/esp32_rfid_gate_exit.ino
//   hardware/esp32_rfid_gate_exit/rfid_gate_common.h
//   hardware/esp32_rfid_gate_exit/rfid_gate_config.h
//   hardware/arduino/Entry/Entry.ino
//   hardware/arduino/Entry/rfid_gate_common.h
//   hardware/arduino/Entry/rfid_gate_config.h
//   hardware/arduino/Exit/Exit.ino
//   … +3 more files (search the project for this class name)
// RFID gate firmware calls POST /api/rfid/* (routes/api.php → class RfidGateController).
// DETAILED CONNECTION GUIDE (English). This is gate firmware (Arduino/ESP32), not a PHP class. The
// sketch reads an RFID card and posts JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or
// /api/rfid/enroll. Those routes live in routes/api.php and call
// App\Http\Controllers\Api\RfidGateController, which calls App\Services\RfidAccessService. The
// shared token is checked by VerifyRfidApiToken. Entry sketches also drive the barrier actuator.
// Exit sketches only read the card; the entry board opens the barrier when the Laravel heartbeat
// says so. Each function below names the class it belongs to and walks the lines in its body.

/**
 * Shared RFID gate client logic — included by Entry.ino and Exit.ino.
 *
 * Architecture:
 *   Tap RC522 → POST /api/rfid/scan → Laravel grant/deny
 *   Entry (ACTUATOR_LINEAR): drives BTS7960 boom locally
 *   Exit (ACTUATOR_NONE): RFID only; Laravel queues open → Entry heartbeat opens boom
 *
 * Maintain / edit:
 *   Network & timing → rfid_gate_config.h (then re-flash)
 *   Pins / actuator driver → this file (SS_PIN, RPWM, LPWM) — change carefully
 *   Role (Entry vs Exit) → GATE_ID / DIRECTION / ACTUATOR_MODE in the .ino
 *
 * Debug (Serial 115200):
 *   Wi-Fi / API / RFID status lines on boot and on each tap
 *   Boom reverse → ACTUATOR_SWAP_DIR in config; travel time → ACTUATOR_TRAVEL_MS
 *
 * Source of truth for sync: hardware/esp32_rfid_gate/rfid_gate_common.h
 * Campus overview: hardware/README.md · wiring: docs/Entry-Gate-Wiring.docx
 */
#pragma once

#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <SPI.h>
#include <MFRC522.h>
#include <Preferences.h>

// Config first so USE_WIFI_MANAGER is known before the WiFiManager include check.
#if __has_include("rfid_gate_config.h")
#include "rfid_gate_config.h"
#else
#error "Copy rfid_gate_config.example.h to rfid_gate_config.h and configure defaults/token."
#endif

#ifndef USE_WIFI_MANAGER
#define USE_WIFI_MANAGER 0
#endif

#if USE_WIFI_MANAGER
// Include directly so Arduino's library scanner adds WiFiManager to the path.
// __has_include(<WiFiManager.h>) is false until that happens, which caused a
// false "WiFiManager required" error even when the library was installed.
#include <WiFiManager.h>
#define GATE_HAS_WIFI_MANAGER 1
#else
#define GATE_HAS_WIFI_MANAGER 0
#endif

#ifndef ACTUATOR_NONE
#define ACTUATOR_NONE 0
#endif
#ifndef ACTUATOR_RELAY
#define ACTUATOR_RELAY 1
#endif
#ifndef ACTUATOR_SERVO
#define ACTUATOR_SERVO 2
#endif
#ifndef ACTUATOR_LINEAR
#define ACTUATOR_LINEAR 3
#endif
#ifndef ACTUATOR_MODE
#define ACTUATOR_MODE ACTUATOR_LINEAR
#endif
// BTS7960 on the Entry boom. RPWM = GPIO 33, LPWM = GPIO 32.
// 200 mm at 7 mm/s is about 28.6 s. 25 s stops short of the end switch
// so the rod is not driven hard into the stop.
#ifndef ACTUATOR_TRAVEL_MS
#define ACTUATOR_TRAVEL_MS 25000UL
#endif
// Set to 1 if extend and retract run the wrong way.
#ifndef ACTUATOR_SWAP_DIR
#define ACTUATOR_SWAP_DIR 0
#endif

#if ACTUATOR_MODE == ACTUATOR_SERVO
// GPIO 14 is driven with the ESP32 core LEDC driver (50 Hz servo pulses).
// ESP32Servo 3.x on Arduino-ESP32 3.3 marks the servo attached on LEDC channel 0
// while the pin stays silent, so the boom never moves.
#endif

#ifndef GATE_ENTRY_OPEN_MS
#define GATE_ENTRY_OPEN_MS 10000UL
#endif
#ifndef GATE_EXIT_OPEN_MS
#define GATE_EXIT_OPEN_MS 15000UL
#endif
#ifndef GATE_OPEN_MS
#define GATE_OPEN_MS GATE_ENTRY_OPEN_MS
#endif
#ifndef GATE_COOLDOWN_MS
// Short gap so a *different* card can be tapped quickly after the previous one.
#define GATE_COOLDOWN_MS 250UL
#endif
#ifndef SAME_UID_COOLDOWN_MS
// Same physical card left on the reader after a completed scan — ignore repeats.
// Measured from AFTER the HTTP round-trip (see lastScanMs refresh below), not before.
#define SAME_UID_COOLDOWN_MS 1800UL
#endif
#ifndef SCAN_BLOCK_MS
// Prevents duplicate boom opens during one grant cycle (not a general "wait to scan").
#define SCAN_BLOCK_MS 800UL
#endif
#ifndef HEARTBEAT_MS
#define HEARTBEAT_MS 1500UL
#endif
#ifndef SERVO_TEST_ON_BOOT
#define SERVO_TEST_ON_BOOT 0
#endif
#ifndef WIFI_CONNECT_TIMEOUT_MS
#define WIFI_CONNECT_TIMEOUT_MS 25000UL
#endif
#ifndef WIFI_RETRY_MAX_MS
#define WIFI_RETRY_MAX_MS 30000UL
#endif
#ifndef HEARTBEAT_FAIL_MAX_MS
#define HEARTBEAT_FAIL_MAX_MS 30000UL
#endif

// Compile-time defaults (overridden by phone portal / NVS when WiFiManager is available).
#ifndef API_HOST
#define API_HOST "127.0.0.1"
#endif
#ifndef API_PORT
#define API_PORT 8000
#endif
#ifndef WIFI_SSID
#define WIFI_SSID ""
#endif
#ifndef WIFI_PASSWORD
#define WIFI_PASSWORD ""
#endif
#ifndef RFID_API_TOKEN
#define RFID_API_TOKEN "capstone-rfid-dev-token-change-me"
#endif
#ifndef WIFI_PORTAL_AP_NAME
#define WIFI_PORTAL_AP_NAME "Gate-Setup"
#endif
#ifndef WIFI_PORTAL_AP_PASS
#define WIFI_PORTAL_AP_PASS "capstone123"
#endif
#ifndef FORCE_CONFIG_PIN
#define FORCE_CONFIG_PIN 0
#endif

// ========== PIN MAP (match docs/Entry-Gate-Wiring.docx) ==========
// RC522 must be 3.3V — 5V will damage the reader.
#define SS_PIN    5    // RC522 SDA / SS
#define RST_PIN   22   // RC522 RST
#define SCK_PIN   18
#define MISO_PIN  19
#define MOSI_PIN  23
#define PIN_GREEN 25   // grant LED
#define PIN_RED   26   // deny LED
#define PIN_BUZZER 27
#define PIN_GATE  14   // legacy servo PWM (unused when ACTUATOR_LINEAR)
#define PIN_RPWM  33   // BTS7960 open / extend
#define PIN_LPWM  32   // BTS7960 close / retract
// E-stop sense: red switch block closes to GND when cap pressed (D13).
#ifndef PIN_ESTOP
#define PIN_ESTOP 13
#endif

// Tight timeouts so a dead API fails fast; healthy LAN replies well under these.
const uint16_t HTTP_CONNECT_MS = 4000;
const uint16_t HTTP_READ_MS    = 15000;
const uint16_t HTTP_HB_CONNECT_MS = 5000;
const uint16_t HTTP_HB_READ_MS    = 15000;

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: this firmware file (no C++ class).
// Function declaration: MFRC522 mfrc522(SS_PIN, RST_PIN).
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

MFRC522 mfrc522(SS_PIN, RST_PIN);
Preferences gatePrefs;

#if ACTUATOR_MODE == ACTUATOR_SERVO
static const uint8_t SERVO_LEDC_BITS = 14;
static const uint32_t SERVO_FRAME_US = 20000UL;
bool gateServoReady = false;

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: this firmware file (no C++ class).
// Function definition: int servoPulseUs(int angle).
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. If this condition is true, the indented block runs: if (angle < 0) {
// 2. Runs: angle = 0
// 3. Runs: } else if (angle > 180) {
// 4. Runs: angle = 180
// 5. Returns map(angle, 0, 180, 500, 2400).

static int servoPulseUs(int angle) {
  if (angle < 0) {
    angle = 0;
  } else if (angle > 180) {
    angle = 180;
  }
  // Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
  // Nearest C++ type in this file: this firmware file (no C++ class).
  // Function declaration: return map(angle, 0, 180, 500, 2400).
  // This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
  // JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
  // routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
  // App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry
  // sketches also drive the barrier actuator. Exit sketches only read the card; the entry board
  // opens the barrier when the Laravel heartbeat says so.
  // This line only declares the function. The body is later in this file or in the sketch that
  // includes this header. The declaration must match that body.

  return map(angle, 0, 180, 500, 2400);
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: this firmware file (no C++ class).
// Function definition: void writeGateServoAngle(int angle).
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. If this condition is true, the indented block runs: if (!gateServoReady) {
// 2. Returns to the caller with no value.
// 3. Runs: uint32_t us = (uint32_t) servoPulseUs(angle)
// 4. Runs: uint32_t dutyMax = (1UL << SERVO_LEDC_BITS) - 1UL
// 5. Runs: uint32_t duty = (us * dutyMax) / SERVO_FRAME_US
// 6. Runs: ledcWrite(PIN_GATE, duty)

static void writeGateServoAngle(int angle) {
  if (!gateServoReady) {
    return;
  }
  uint32_t us = (uint32_t) servoPulseUs(angle);
  uint32_t dutyMax = (1UL << SERVO_LEDC_BITS) - 1UL;
  uint32_t duty = (us * dutyMax) / SERVO_FRAME_US;
  ledcWrite(PIN_GATE, duty);
}
#endif

// Runtime network target (NVS / portal). Prefer these over compile-time macros in HTTP calls.
String runtimeApiHost = API_HOST;
uint16_t runtimeApiPort = (uint16_t) API_PORT;
String runtimeApiToken = RFID_API_TOKEN;

struct ScanResult {
  bool granted;
  bool openSharedBoom;
  String status;
  String code;
  unsigned long holdMs;
};

unsigned long lastScanMs = 0;
String lastUidHex = "";
unsigned long lastHeartbeatMs = 0;
unsigned long lastWifiRetryMs = 0;
unsigned long wifiRetryDelayMs = 1000UL;
unsigned long heartbeatIntervalMs = HEARTBEAT_MS;
unsigned long gateCycleEndsMs = 0;
unsigned long gateCloseAtMs = 0;
String lastHandledOpenId = "";
unsigned long lastRfidRecoverMs = 0;
unsigned long rfidReviveA = 0;
unsigned long rfidReviveB = 0;
uint8_t rfidReviveExtra = 0;
unsigned long sameUidQuietUntil = 0;
bool sameUidAllowed = true;
unsigned long cardAbsentSince = 0;
unsigned long forceConfigHoldStartMs = 0;
bool gateIsOpen = false;
#if ACTUATOR_MODE == ACTUATOR_LINEAR
enum LinearPhase : uint8_t { LINEAR_STOP = 0, LINEAR_EXTEND, LINEAR_HOLD, LINEAR_RETRACT };
LinearPhase actuatorPhase = LINEAR_STOP;
unsigned long actuatorPhaseUntil = 0;
unsigned long linearHoldMs = 10000UL;
// Milliseconds of motor time. 0 is not the retract stop. The scale comes from
// the taped rod: the last program moved 70 mm in 11459 ms.
unsigned long actuatorPosMs = 0;
unsigned long actuatorMoveMs = 0;
// True while this boom movement was started by an Exit tap. Entry keeps reading cards.
bool entryReadsDuringCycle = false;
String pendingEntryUid = "";
#endif
bool apiOnline = false;
bool rfidOk = false;
bool portalBusy = false;
int apiFailStreak = 0;
unsigned long lastLanDiagMs = 0;

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: String uidToHex(MFRC522::Uid &uid).
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

String uidToHex(MFRC522::Uid &uid);
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: ScanResult postScan(const String &uid).
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

ScanResult postScan(const String &uid);
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: bool pollHeartbeat().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

bool pollHeartbeat();
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: void logLanDiagnostic().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

void logLanDiagnostic();
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: void handleResult(const ScanResult &result, bool forceOpen = false).
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

void handleResult(const ScanResult &result, bool forceOpen = false);
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: void grantAccess(unsigned long holdOverride = 0).
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

void grantAccess(unsigned long holdOverride = 0);
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: void denyAccess(const ScanResult &result).
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

void denyAccess(const ScanResult &result);
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: void openGateActuator().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

void openGateActuator();
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: void closeGateActuator().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

void closeGateActuator();
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: void updateGateCycle().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

void updateGateCycle();
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: void initGateActuator().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

void initGateActuator();
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: bool ensureWifiConnected().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

bool ensureWifiConnected();
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: void connectWifiStartup().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

void connectWifiStartup();
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: void printWifiFailureHelp().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

void printWifiFailureHelp();
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: bool initRfidReader().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

bool initRfidReader();
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: void recoverRfidIfNeeded().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

void recoverRfidIfNeeded();
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: void loadNetworkPrefs().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

void loadNetworkPrefs();
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: void saveNetworkPrefs().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

void saveNetworkPrefs();
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: String runtimeApiBase().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

String runtimeApiBase();
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: bool wifiManagerEnabled().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

bool wifiManagerEnabled();
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: bool forceConfigRequested().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

bool forceConfigRequested();
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: void startWifiConfigPortal(bool force = false).
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

void startWifiConfigPortal(bool force = false);
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function declaration: void pollForceConfigButton().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// This line only declares the function. The body is later in this file or in the sketch that
// includes this header. The declaration must match that body.

void pollForceConfigButton();

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: bool apiUsesTls().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Returns runtimeApiPort == 443.

bool apiUsesTls() {
  return runtimeApiPort == 443;
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: unsigned long steadyHeartbeatMs().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: // A full HTTPS handshake is slower than a LAN post. Stay inside the 12s online window.
// 2. If this condition is true, the indented block runs: if (apiUsesTls() && HEARTBEAT_MS < 5000UL)
// {
// 3. Returns 5000UL.
// 4. Returns (unsigned long) HEARTBEAT_MS.

unsigned long steadyHeartbeatMs() {
  // A full HTTPS handshake is slower than a LAN post. Stay inside the 12s online window.
  if (apiUsesTls() && HEARTBEAT_MS < 5000UL) {
    return 5000UL;
  }
  return (unsigned long) HEARTBEAT_MS;
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: String runtimeApiBase().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: const char *scheme = apiUsesTls() ? "https://" : "http://"
// 2. Returns String(scheme) + runtimeApiHost + ":" + String(runtimeApiPort).

String runtimeApiBase() {
  const char *scheme = apiUsesTls() ? "https://" : "http://";
  // Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
  // Nearest C++ type in this file: ScanResult.
  // Function declaration: return String(scheme) + runtimeApiHost + ":" + String(runtimeApiPort).
  // This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
  // JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
  // routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
  // App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry
  // sketches also drive the barrier actuator. Exit sketches only read the card; the entry board
  // opens the barrier when the Laravel heartbeat says so.
  // This line only declares the function. The body is later in this file or in the sketch that
  // includes this header. The declaration must match that body.

  return String(scheme) + runtimeApiHost + ":" + String(runtimeApiPort);
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: int apiPost(const char *path, const String &payload, String &response,
// uint16_t connectMs, uint16_t readMs).
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: HTTPClient http
// 2. Runs: http.setReuse(false)
// 3. Runs: bool started = false
// 4. If this condition is true, the indented block runs: if (apiUsesTls()) {
// 5. Runs: WiFiClientSecure client
// 6. Runs: // Identity check needs a correct clock. Campus Wi-Fi often blocks NTP, so
// 7. Runs: // encrypt the token without failing the gate when the clock is still 1970.
// 8. Runs: client.setInsecure()
// 9. Runs: client.setHandshakeTimeout(12)
// 10. Runs: started = http.begin(client, runtimeApiHost.c_str(), runtimeApiPort, path, true)

int apiPost(const char *path, const String &payload, String &response, uint16_t connectMs, uint16_t readMs) {
  HTTPClient http;
  http.setReuse(false);
  bool started = false;

  if (apiUsesTls()) {
    WiFiClientSecure client;
    // Identity check needs a correct clock. Campus Wi-Fi often blocks NTP, so
    // encrypt the token without failing the gate when the clock is still 1970.
    client.setInsecure();
    client.setHandshakeTimeout(12);
    started = http.begin(client, runtimeApiHost.c_str(), runtimeApiPort, path, true);
    if (!started) {
      Serial.printf("HTTPS begin failed %s\n", path);
      return -1;
    }
    http.setFollowRedirects(HTTPC_FORCE_FOLLOW_REDIRECTS);
    http.addHeader("Content-Type", "application/json");
    http.addHeader("Connection", "close");
    http.addHeader("X-RFID-TOKEN", runtimeApiToken.c_str());
    http.setConnectTimeout(connectMs);
    http.setTimeout(readMs);
    int code = http.POST(payload);
    if (code > 0) {
      response = http.getString();
    }
    http.end();
    return code;
  }

  WiFiClient client;
  started = http.begin(client, runtimeApiHost.c_str(), runtimeApiPort, path, false);
  if (!started) {
    Serial.printf("HTTP begin failed %s\n", path);
    return -1;
  }
  http.setFollowRedirects(HTTPC_FORCE_FOLLOW_REDIRECTS);
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Connection", "close");
  http.addHeader("X-RFID-TOKEN", runtimeApiToken.c_str());
  http.setConnectTimeout(connectMs);
  http.setTimeout(readMs);
  int code = http.POST(payload);
  if (code > 0) {
    response = http.getString();
  }
  http.end();
  return code;
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: bool wifiManagerEnabled().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: #if GATE_HAS_WIFI_MANAGER && USE_WIFI_MANAGER
// 2. Returns true.
// 3. Runs: #else
// 4. Returns false.
// 5. Runs: #endif

bool wifiManagerEnabled() {
#if GATE_HAS_WIFI_MANAGER && USE_WIFI_MANAGER
  return true;
#else
  return false;
#endif
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void loadNetworkPrefs().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: // Always start from rfid_gate_config.h.
// 2. Runs: runtimeApiHost = API_HOST
// 3. Runs: runtimeApiPort = (uint16_t) API_PORT
// 4. Runs: runtimeApiToken = RFID_API_TOKEN
// 5. Runs: // When WiFiManager is off, ignore stale NVS from old portal saves
// 6. Runs: // (that is why boards kept calling 192.168.1.74 after reflash).
// 7. If this condition is true, the indented block runs: if (!wifiManagerEnabled()) {
// 8. Runs: // Clear old portal values so a later enable does not resurrect them.
// 9. If this condition is true, the indented block runs: if (gatePrefs.begin("gate", false)) {
// 10. Runs: gatePrefs.clear()

void loadNetworkPrefs() {
  // Always start from rfid_gate_config.h.
  runtimeApiHost = API_HOST;
  runtimeApiPort = (uint16_t) API_PORT;
  runtimeApiToken = RFID_API_TOKEN;

  // When WiFiManager is off, ignore stale NVS from old portal saves
  // (that is why boards kept calling 192.168.1.74 after reflash).
  if (!wifiManagerEnabled()) {
    // Clear old portal values so a later enable does not resurrect them.
    if (gatePrefs.begin("gate", false)) {
      gatePrefs.clear();
      gatePrefs.end();
    }
    heartbeatIntervalMs = steadyHeartbeatMs();
    Serial.printf("API from config: %s\n", runtimeApiBase().c_str());
    return;
  }

  if (!gatePrefs.begin("gate", true)) {
    return;
  }
  String host = gatePrefs.getString("api_host", "");
  uint16_t port = (uint16_t) gatePrefs.getUShort("api_port", 0);
  String token = gatePrefs.getString("api_token", "");
  gatePrefs.end();

  if (host.length() > 0) {
    runtimeApiHost = host;
  }
  if (port > 0) {
    runtimeApiPort = port;
  }
  if (token.length() > 0) {
    runtimeApiToken = token;
  }
  heartbeatIntervalMs = steadyHeartbeatMs();
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void saveNetworkPrefs().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. If this condition is true, the indented block runs: if (!gatePrefs.begin("gate", false)) {
// 2. Runs: Serial.println("NVS: failed to open gate prefs for write")
// 3. Returns to the caller with no value.
// 4. Runs: gatePrefs.putString("api_host", runtimeApiHost)
// 5. Runs: gatePrefs.putUShort("api_port", runtimeApiPort)
// 6. Runs: gatePrefs.putString("api_token", runtimeApiToken)
// 7. Runs: gatePrefs.end()
// 8. Runs: Serial.printf("NVS saved API %s:%u\n", runtimeApiHost.c_str(), runtimeApiPort)

void saveNetworkPrefs() {
  if (!gatePrefs.begin("gate", false)) {
    Serial.println("NVS: failed to open gate prefs for write");
    return;
  }
  gatePrefs.putString("api_host", runtimeApiHost);
  gatePrefs.putUShort("api_port", runtimeApiPort);
  gatePrefs.putString("api_token", runtimeApiToken);
  gatePrefs.end();
  Serial.printf("NVS saved API %s:%u\n", runtimeApiHost.c_str(), runtimeApiPort);
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: bool forceConfigRequested().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: pinMode(FORCE_CONFIG_PIN, INPUT_PULLUP)
// 2. Runs: delay(20)
// 3. If this condition is true, the indented block runs: if (digitalRead(FORCE_CONFIG_PIN) != LOW)
// {
// 4. Returns false.
// 5. Runs: Serial.println("BOOT held — wait 2s to open Wi-Fi / API setup portal...")
// 6. Runs: unsigned long start = millis()
// 7. Loops: while (digitalRead(FORCE_CONFIG_PIN) == LOW) {
// 8. If this condition is true, the indented block runs: if (millis() - start >= 2000UL) {
// 9. Returns true.
// 10. Runs: delay(20)

bool forceConfigRequested() {
  pinMode(FORCE_CONFIG_PIN, INPUT_PULLUP);
  delay(20);
  if (digitalRead(FORCE_CONFIG_PIN) != LOW) {
    return false;
  }
  Serial.println("BOOT held — wait 2s to open Wi-Fi / API setup portal...");
  unsigned long start = millis();
  while (digitalRead(FORCE_CONFIG_PIN) == LOW) {
    if (millis() - start >= 2000UL) {
      return true;
    }
    delay(20);
  }
  return false;
}

#if GATE_HAS_WIFI_MANAGER && USE_WIFI_MANAGER
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void startWifiConfigPortal(bool force).
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: portalBusy = true
// 2. Runs: WiFiManager wm
// 3. Runs: wm.setConfigPortalTimeout(180)
// 4. Runs: wm.setConnectTimeout(25)
// 5. Runs: wm.setTitle("Capstone Gate Setup")
// 6. Runs: wm.setWiFiAutoReconnect(true)
// 7. Runs: // Open portal automatically if saved/preloaded Wi-Fi fails to connect.
// 8. Runs: wm.setEnableConfigPortal(true)
// 9. Runs: wm.setConfigPortalBlocking(true)
// 10. Runs: // Seed portal / first connect from rfid_gate_config.h (overridden when user saves in
// portal).

void startWifiConfigPortal(bool force) {
  portalBusy = true;
  WiFiManager wm;
  wm.setConfigPortalTimeout(180);
  wm.setConnectTimeout(25);
  wm.setTitle("Capstone Gate Setup");
  wm.setWiFiAutoReconnect(true);
  // Open portal automatically if saved/preloaded Wi-Fi fails to connect.
  wm.setEnableConfigPortal(true);
  wm.setConfigPortalBlocking(true);

  // Seed portal / first connect from rfid_gate_config.h (overridden when user saves in portal).
  if (String(WIFI_SSID).length() > 0) {
    wm.preloadWiFi(String(WIFI_SSID), String(WIFI_PASSWORD));
  }

  char hostBuf[48];
  char portBuf[8];
  char tokenBuf[80];
  snprintf(hostBuf, sizeof(hostBuf), "%s", runtimeApiHost.c_str());
  snprintf(portBuf, sizeof(portBuf), "%u", runtimeApiPort);
  snprintf(tokenBuf, sizeof(tokenBuf), "%s", runtimeApiToken.c_str());

  // Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
  // Nearest C++ type in this file: ScanResult.
  // Function declaration: WiFiManagerParameter pHost("api_host", "Laravel PC IP (ipconfig)",
  // hostBuf, 47).
  // This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
  // JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
  // routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
  // App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry
  // sketches also drive the barrier actuator. Exit sketches only read the card; the entry board
  // opens the barrier when the Laravel heartbeat says so.
  // This line only declares the function. The body is later in this file or in the sketch that
  // includes this header. The declaration must match that body.

  WiFiManagerParameter pHost("api_host", "Laravel PC IP (ipconfig)", hostBuf, 47);
  // Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
  // Nearest C++ type in this file: ScanResult.
  // Function declaration: WiFiManagerParameter pPort("api_port", "Laravel port", portBuf, 7).
  // This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
  // JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
  // routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
  // App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry
  // sketches also drive the barrier actuator. Exit sketches only read the card; the entry board
  // opens the barrier when the Laravel heartbeat says so.
  // This line only declares the function. The body is later in this file or in the sketch that
  // includes this header. The declaration must match that body.

  WiFiManagerParameter pPort("api_port", "Laravel port", portBuf, 7);
  // Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
  // Nearest C++ type in this file: ScanResult.
  // Function declaration: WiFiManagerParameter pToken("api_token", "RFID API token (same as .env)",
  // tokenBuf, 79).
  // This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
  // JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
  // routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
  // App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry
  // sketches also drive the barrier actuator. Exit sketches only read the card; the entry board
  // opens the barrier when the Laravel heartbeat says so.
  // This line only declares the function. The body is later in this file or in the sketch that
  // includes this header. The declaration must match that body.

  WiFiManagerParameter pToken("api_token", "RFID API token (same as .env)", tokenBuf, 79);
  wm.addParameter(&pHost);
  wm.addParameter(&pPort);
  wm.addParameter(&pToken);

  wm.setSaveParamsCallback([&]() {
    String host = String(pHost.getValue());
    host.trim();
    if (host.length() > 0) {
      runtimeApiHost = host;
    }
    int port = atoi(pPort.getValue());
    if (port > 0 && port < 65536) {
      runtimeApiPort = (uint16_t) port;
    }
    String token = String(pToken.getValue());
    token.trim();
    if (token.length() > 0) {
      runtimeApiToken = token;
    }
    saveNetworkPrefs();
  });

  Serial.println();
  Serial.println("=== Gate Wi-Fi / API portal (WiFiManager) ===");
  Serial.printf("1) On phone join Wi-Fi AP: %s  password: %s\n", WIFI_PORTAL_AP_NAME, WIFI_PORTAL_AP_PASS);
  Serial.println("2) Browser opens setup (or go to http://192.168.4.1)");
  Serial.println("3) Pick this location's 2.4 GHz Wi-Fi + Laravel PC IP + token");
  Serial.printf("   Default API target: %s\n", runtimeApiBase().c_str());
  if (String(WIFI_SSID).length() > 0) {
    Serial.printf("   Preloaded SSID from config: %s\n", WIFI_SSID);
  }
  Serial.println("==============================");

  bool ok = false;
  if (force) {
    ok = wm.startConfigPortal(WIFI_PORTAL_AP_NAME, WIFI_PORTAL_AP_PASS);
  } else {
    ok = wm.autoConnect(WIFI_PORTAL_AP_NAME, WIFI_PORTAL_AP_PASS);
  }

  // Always re-read custom params after portal closes (save callback may not fire on all paths).
  String host = String(pHost.getValue());
  host.trim();
  if (host.length() > 0) {
    runtimeApiHost = host;
  }
  int port = atoi(pPort.getValue());
  if (port > 0 && port < 65536) {
    runtimeApiPort = (uint16_t) port;
  }
  String token = String(pToken.getValue());
  token.trim();
  if (token.length() > 0) {
    runtimeApiToken = token;
  }
  saveNetworkPrefs();

  portalBusy = false;
  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  WiFi.setSleep(false);

  if (ok || WiFi.status() == WL_CONNECTED) {
    Serial.print("WiFi OK IP: ");
    Serial.println(WiFi.localIP());
    Serial.printf("API target: %s\n", runtimeApiBase().c_str());
  } else {
    Serial.println("Portal finished without Wi-Fi — will keep retrying.");
  }
}
#else
// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void startWifiConfigPortal(bool force).
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: (void) force
// 2. Runs: Serial.println("WiFiManager disabled (USE_WIFI_MANAGER 0). Using WIFI_SSID from
// rfid_gate_config.h only.")

void startWifiConfigPortal(bool force) {
  (void) force;
  Serial.println("WiFiManager disabled (USE_WIFI_MANAGER 0). Using WIFI_SSID from rfid_gate_config.h only.");
}
#endif

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void pollForceConfigButton().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. If this condition is true, the indented block runs: if (portalBusy || !wifiManagerEnabled()) {
// 2. Returns to the caller with no value.
// 3. If this condition is true, the indented block runs: if (digitalRead(FORCE_CONFIG_PIN) == LOW)
// {
// 4. If this condition is true, the indented block runs: if (forceConfigHoldStartMs == 0) {
// 5. Runs: forceConfigHoldStartMs = millis()
// 6. Runs: } else if (millis() - forceConfigHoldStartMs >= 3000UL) {
// 7. Runs: Serial.println("BOOT held 3s — opening setup portal...")
// 8. Runs: forceConfigHoldStartMs = 0
// 9. Runs: startWifiConfigPortal(true)
// 10. Runs: } else {

void pollForceConfigButton() {
  if (portalBusy || !wifiManagerEnabled()) {
    return;
  }
  if (digitalRead(FORCE_CONFIG_PIN) == LOW) {
    if (forceConfigHoldStartMs == 0) {
      forceConfigHoldStartMs = millis();
    } else if (millis() - forceConfigHoldStartMs >= 3000UL) {
      Serial.println("BOOT held 3s — opening setup portal...");
      forceConfigHoldStartMs = 0;
      startWifiConfigPortal(true);
    }
  } else {
    forceConfigHoldStartMs = 0;
  }
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void logLanDiagnostic().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. If this condition is true, the indented block runs: if (millis() - lastLanDiagMs < 15000UL) {
// 2. Returns to the caller with no value.
// 3. Runs: lastLanDiagMs = millis()
// 4. Runs: Serial.printf("LAN check: ESP32=%s -> %s:%u\n",
// 5. Runs: WiFi.localIP().toString().c_str(), runtimeApiHost.c_str(), runtimeApiPort)
// 6. Runs: WiFiClient probe
// 7. Runs: bool tcpOk = probe.connect(runtimeApiHost.c_str(), runtimeApiPort, 5000)
// 8. Runs: Serial.printf("TCP probe %s:%u = %s\n", runtimeApiHost.c_str(), runtimeApiPort, tcpOk ?
// "OK" : "FAIL")
// 9. If this condition is true, the indented block runs: if (tcpOk) {
// 10. Runs: probe.stop()

void logLanDiagnostic() {
  if (millis() - lastLanDiagMs < 15000UL) {
    return;
  }
  lastLanDiagMs = millis();

  Serial.printf("LAN check: ESP32=%s -> %s:%u\n",
                WiFi.localIP().toString().c_str(), runtimeApiHost.c_str(), runtimeApiPort);

  WiFiClient probe;
  bool tcpOk = probe.connect(runtimeApiHost.c_str(), runtimeApiPort, 5000);
  Serial.printf("TCP probe %s:%u = %s\n", runtimeApiHost.c_str(), runtimeApiPort, tcpOk ? "OK" : "FAIL");
  if (tcpOk) {
    probe.stop();
    if (apiUsesTls()) {
      Serial.printf("TCP to %s is OK. HTTPS heartbeat will retry.\n", runtimeApiHost.c_str());
    } else {
      Serial.println("TCP to PC is OK. Heartbeat HTTP will retry (keep Laravel/start.ps1 open).");
    }
  } else if (apiUsesTls()) {
    Serial.printf("Cannot reach %s:%u. ESP32 needs internet, not only the campus LAN.\n",
                  runtimeApiHost.c_str(), runtimeApiPort);
    Serial.println("Wrong network? Edit WIFI_SSID / API_HOST in rfid_gate_config.h and re-flash.");
  } else {
    Serial.println("PC unreachable from ESP32. On the PC run allow-laravel-firewall.bat (Admin).");
    Serial.printf("On phone (same Wi-Fi) open: http://%s:%u\n", runtimeApiHost.c_str(), runtimeApiPort);
    Serial.println("If phone fails too: disable router AP isolation / guest Wi-Fi.");
    Serial.println("Wrong network? Edit WIFI_SSID / API_HOST in rfid_gate_config.h and re-flash.");
  }
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void printWifiFailureHelp().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: wl_status_t st = WiFi.status()
// 2. Runs: Serial.print("WiFi status code: ")
// 3. Runs: Serial.println((int)st)
// 4. Runs: switch (st) {
// 5. Runs: case WL_NO_SSID_AVAIL:
// 6. Runs: Serial.println("WiFi: SSID not found — check WIFI_SSID in rfid_gate_config.h (2.4 GHz
// only).")
// 7. Runs: break
// 8. Runs: case WL_CONNECT_FAILED:
// 9. Runs: Serial.println("WiFi: password rejected — check WIFI_PASSWORD in rfid_gate_config.h.")
// 10. Runs: break

void printWifiFailureHelp() {
  wl_status_t st = WiFi.status();
  Serial.print("WiFi status code: ");
  Serial.println((int)st);
  switch (st) {
    case WL_NO_SSID_AVAIL:
      Serial.println("WiFi: SSID not found — check WIFI_SSID in rfid_gate_config.h (2.4 GHz only).");
      break;
    case WL_CONNECT_FAILED:
      Serial.println("WiFi: password rejected — check WIFI_PASSWORD in rfid_gate_config.h.");
      break;
    case WL_DISCONNECTED:
      Serial.println("WiFi: still disconnected — router may be off or out of range.");
      break;
    default:
      Serial.println("WiFi: not connected yet.");
      break;
  }

  // Fresh STA mode before scan (scan after a failed begin() often returns 0 otherwise).
  WiFi.persistent(false);
  WiFi.disconnect(true, true);
  delay(200);
  WiFi.mode(WIFI_STA);
  WiFi.setSleep(false);
  delay(100);

  Serial.println("Scanning nearby Wi-Fi (async, ~6s)...");
  WiFi.scanDelete();
  int found = WiFi.scanNetworks(/*async=*/false, /*show_hidden=*/true);
  if (found == WIFI_SCAN_FAILED) {
    Serial.println("  Scan failed — power-cycle ESP32 and check antenna connector.");
    return;
  }
  if (found <= 0) {
    Serial.println("  (no networks seen)");
    Serial.println("  Checklist:");
    Serial.println("   1) ESP32 is 2.4 GHz only — enable 2.4 GHz on the router (or use a mixed SSID).");
    Serial.println("   2) External antenna screwed onto the board (IPEX/u.FL) if your module needs one.");
    Serial.println("   3) Move closer to the router; avoid metal boxes.");
    Serial.println("   4) Edit WIFI_SSID / WIFI_PASSWORD in rfid_gate_config.h and re-flash.");
    return;
  }
  String want = String(WIFI_SSID);
  for (int i = 0; i < found && i < 12; i++) {
    String name = WiFi.SSID(i);
    Serial.printf("  [%d] %s (%d dBm)", i + 1, name.c_str(), WiFi.RSSI(i));
    if (want.length() > 0 && name == want) {
      Serial.print("  <-- matches WIFI_SSID default");
    }
    Serial.println();
  }
  WiFi.scanDelete();
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void connectWifiStartup().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: loadNetworkPrefs()
// 2. Runs: pinMode(FORCE_CONFIG_PIN, INPUT_PULLUP)
// 3. Runs: WiFi.mode(WIFI_STA)
// 4. Runs: WiFi.setAutoReconnect(true)
// 5. Runs: WiFi.persistent(true)
// 6. Runs: WiFi.setSleep(false)
// 7. Runs: bool forcePortal = forceConfigRequested()
// 8. If this condition is true, the indented block runs: if (wifiManagerEnabled()) {
// 9. If this condition is true, the indented block runs: if (forcePortal) {
// 10. Runs: Serial.println("Forced setup portal (BOOT held at power-on).")

void connectWifiStartup() {
  loadNetworkPrefs();
  pinMode(FORCE_CONFIG_PIN, INPUT_PULLUP);

  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  WiFi.persistent(true);
  WiFi.setSleep(false);

  bool forcePortal = forceConfigRequested();

  if (wifiManagerEnabled()) {
    if (forcePortal) {
      Serial.println("Forced setup portal (BOOT held at power-on).");
      startWifiConfigPortal(true);
    } else {
      Serial.println("WiFiManager: connecting with saved credentials (or opening Gate-Setup portal)...");
      startWifiConfigPortal(false);
    }
    return;
  }

  Serial.println("Using WIFI_SSID / WIFI_PASSWORD from rfid_gate_config.h (no portal).");

  // Compile-time Wi-Fi from rfid_gate_config.h.
  if (String(WIFI_SSID).length() == 0) {
    Serial.println("ERROR: WIFI_SSID empty. Set it in rfid_gate_config.h and re-flash.");
    return;
  }

  WiFi.disconnect(true, true);
  delay(300);
  WiFi.mode(WIFI_STA);
  WiFi.setSleep(false);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

  Serial.printf("Connecting WiFi SSID=\"%s\" ...", WIFI_SSID);
  unsigned long start = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - start < WIFI_CONNECT_TIMEOUT_MS) {
    delay(400);
    Serial.print(".");
  }
  Serial.println();

  if (WiFi.status() == WL_CONNECTED) {
    Serial.print("WiFi OK IP: ");
    Serial.println(WiFi.localIP());
    Serial.printf("API target: %s\n", runtimeApiBase().c_str());
  } else {
    Serial.println("WiFi not ready yet — will keep retrying in loop (no BOOT button needed).");
    printWifiFailureHelp();
    // Resume STA connect after diagnostic scan.
    WiFi.mode(WIFI_STA);
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  }
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: bool ensureWifiConnected().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. If this condition is true, the indented block runs: if (portalBusy) {
// 2. Returns false.
// 3. If this condition is true, the indented block runs: if (WiFi.status() == WL_CONNECTED) {
// 4. Runs: wifiRetryDelayMs = 1000UL
// 5. Returns true.
// 6. If this condition is true, the indented block runs: if (millis() - lastWifiRetryMs <
// wifiRetryDelayMs) {
// 7. Returns false.
// 8. Runs: lastWifiRetryMs = millis()
// 9. Runs: Serial.println("WiFi lost — reconnecting...")
// 10. If this condition is true, the indented block runs: if (wifiManagerEnabled()) {

bool ensureWifiConnected() {
  if (portalBusy) {
    return false;
  }

  if (WiFi.status() == WL_CONNECTED) {
    wifiRetryDelayMs = 1000UL;
    return true;
  }

  if (millis() - lastWifiRetryMs < wifiRetryDelayMs) {
    return false;
  }

  lastWifiRetryMs = millis();
  Serial.println("WiFi lost — reconnecting...");

  if (wifiManagerEnabled()) {
    WiFi.reconnect();
  } else {
    WiFi.disconnect();
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  }

  if (wifiRetryDelayMs < WIFI_RETRY_MAX_MS) {
    wifiRetryDelayMs = min(wifiRetryDelayMs * 2UL, WIFI_RETRY_MAX_MS);
  }

  // After several failures, open portal so user can switch to home/hotspot/campus.
  static int wifiFailStreak = 0;
  wifiFailStreak++;
  if (wifiManagerEnabled() && wifiFailStreak >= 6) {
    wifiFailStreak = 0;
    Serial.println("WiFi still down — opening Gate-Setup portal.");
    startWifiConfigPortal(true);
  }
  if (WiFi.status() == WL_CONNECTED) {
    wifiFailStreak = 0;
  }
  return false;
}

static void queueRfidRevive(unsigned long atMs) {
  rfidReviveExtra = 1;
  if (rfidReviveA == 0) {
    rfidReviveA = atMs;
    return;
  }
  if (rfidReviveB == 0 || (long)(atMs - rfidReviveB) > 0) {
    rfidReviveB = atMs;
  }
}

#if ACTUATOR_MODE == ACTUATOR_LINEAR
// 20 kHz, 8-bit, duty 255 is 100% — the motor's rated 7 mm/s at 12 V.
static const uint32_t LINEAR_PWM_HZ = 20000;
static const uint8_t LINEAR_PWM_BITS = 8;
static const uint32_t LINEAR_PWM_FULL = 255;
static bool estopWasActive = false;
static unsigned long estopRemainMs = 0;

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: bool estopActive().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Returns digitalRead(PIN_ESTOP) == LOW.

static bool estopActive() {
  return digitalRead(PIN_ESTOP) == LOW;
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void linearCoast().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: ledcWrite(PIN_RPWM, 0)
// 2. Runs: ledcWrite(PIN_LPWM, 0)

static void linearCoast() {
  ledcWrite(PIN_RPWM, 0);
  ledcWrite(PIN_LPWM, 0);
}

// The running program always stopped at 180 mm showing when open and 110 mm
// showing when closed. That move was 70 mm and took 11459 ms.
static const unsigned long ACTUATOR_CAL_TRAVEL_MM = 70UL;
static const unsigned long ACTUATOR_CAL_TRAVEL_MS = 11459UL;

static unsigned long msFromShowingMm(unsigned long showingMm) {
  return (showingMm * ACTUATOR_CAL_TRAVEL_MS) / ACTUATOR_CAL_TRAVEL_MM;
}

// Close with 30 mm (3 cm) still showing. Open with 150 mm (15 cm) showing.
static unsigned long actuatorEndGapMs() {
  return msFromShowingMm(30);
}

static unsigned long actuatorOpenTargetMs() {
  return msFromShowingMm(150);
}

// Apply only the part of the current stroke that has already run.
static void noteLinearProgress() {
  if (actuatorMoveMs == 0) {
    return;
  }
  if (actuatorPhase != LINEAR_EXTEND && actuatorPhase != LINEAR_RETRACT) {
    actuatorMoveMs = 0;
    return;
  }
  unsigned long left = (millis() < actuatorPhaseUntil) ? (actuatorPhaseUntil - millis()) : 0;
  unsigned long done = (actuatorMoveMs > left) ? (actuatorMoveMs - left) : 0;
  if (actuatorPhase == LINEAR_EXTEND) {
    unsigned long room = (actuatorPosMs < actuatorOpenTargetMs()) ? (actuatorOpenTargetMs() - actuatorPosMs) : 0;
    if (done > room) done = room;
    actuatorPosMs += done;
  } else if (done >= actuatorPosMs) {
    actuatorPosMs = 0;
  } else {
    actuatorPosMs -= done;
  }
  actuatorMoveMs = 0;
  Preferences prefs;
  if (prefs.begin("gateact", false)) {
    prefs.putULong("pos5", actuatorPosMs);
    prefs.end();
  }
}

static void loadActuatorPos() {
  // The arm is resting closed, with 110 mm still showing. pos5 is the only
  // saved position on this scale, so the old value cannot pull it back to 18 cm.
  unsigned long restMs = msFromShowingMm(110);
  actuatorPosMs = restMs;
  Preferences prefs;
  if (!prefs.begin("gateact", true)) {
    return;
  }
  actuatorPosMs = prefs.getULong("pos5", restMs);
  prefs.end();
  if (actuatorPosMs > actuatorOpenTargetMs()) {
    actuatorPosMs = restMs;
  }
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void linearHaltForStop().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: linearCoast()
// 2. Runs: actuatorPhase = LINEAR_STOP
// 3. Runs: gateIsOpen = false
// 4. Runs: gateCloseAtMs = 0

static void linearHaltForStop() {
  linearCoast();
  actuatorPhase = LINEAR_STOP;
  gateIsOpen = false;
  gateCloseAtMs = 0;
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void linearDrive(bool extend).
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. If this condition is true, the indented block runs: if (estopActive()) {
// 2. Runs: linearHaltForStop()
// 3. Returns to the caller with no value.
// 4. Runs: #if ACTUATOR_SWAP_DIR
// 5. Runs: extend = !extend
// 6. Runs: #endif
// 7. Runs: // Drop the outgoing direction first so RPWM and LPWM are never both driven.
// 8. If this condition is true, the indented block runs: if (extend) {
// 9. Runs: ledcWrite(PIN_LPWM, 0)
// 10. Runs: ledcWrite(PIN_RPWM, LINEAR_PWM_FULL)

static void linearDrive(bool extend) {
  if (estopActive()) {
    linearCoast();
    return;
  }
#if ACTUATOR_SWAP_DIR
  extend = !extend;
#endif
  // Drop the outgoing direction first so RPWM and LPWM are never both driven.
  if (extend) {
    ledcWrite(PIN_LPWM, 0);
    ledcWrite(PIN_RPWM, LINEAR_PWM_FULL);
  } else {
    ledcWrite(PIN_RPWM, 0);
    ledcWrite(PIN_LPWM, LINEAR_PWM_FULL);
  }
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void serviceLinearActuator().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. If this condition is true, the indented block runs: if (estopActive()) {
// 2. If this condition is true, the indented block runs: if (!estopWasActive) {
// 3. Runs: Serial.println("STOP pressed — extend and retract cancelled.")
// 4. Runs: estopWasActive = true
// 5. Runs: linearHaltForStop()
// 6. Returns to the caller with no value.
// 7. If this condition is true, the indented block runs: if (estopWasActive) {
// 8. Runs: Serial.println("STOP released — arm stays still until the next open.")
// 9. Runs: estopWasActive = false
// 10. Runs: linearCoast()

static void serviceLinearActuator() {
  if (estopActive()) {
    if (!estopWasActive) {
      if (actuatorPhase == LINEAR_EXTEND || actuatorPhase == LINEAR_RETRACT) {
        estopRemainMs = (actuatorPhaseUntil > millis()) ? (actuatorPhaseUntil - millis()) : 0;
      } else if (actuatorPhase == LINEAR_HOLD && gateCloseAtMs > millis()) {
        estopRemainMs = gateCloseAtMs - millis();
      }
      estopWasActive = true;
      Serial.println("STOP pressed — motion paused.");
    }
    linearCoast();
    return;
  }
  if (estopWasActive) {
    estopWasActive = false;
    if (actuatorPhase == LINEAR_EXTEND || actuatorPhase == LINEAR_RETRACT) {
      actuatorPhaseUntil = millis() + estopRemainMs;
      linearDrive(actuatorPhase == LINEAR_EXTEND);
      Serial.println("STOP released — continuing the same stroke.");
    } else if (actuatorPhase == LINEAR_HOLD) {
      gateIsOpen = true;
      gateCloseAtMs = millis() + estopRemainMs;
      Serial.println("STOP released — hold continuing.");
    }
    return;
  }
  if (actuatorPhase == LINEAR_EXTEND && millis() >= actuatorPhaseUntil) {
    linearCoast();
    noteLinearProgress();
    actuatorPhase = LINEAR_HOLD;
    gateIsOpen = true;
    gateCloseAtMs = millis() + linearHoldMs;
    Serial.printf("Actuator open — 150 mm showing, holding %lu ms\n", linearHoldMs);
  } else if (actuatorPhase == LINEAR_RETRACT && millis() >= actuatorPhaseUntil) {
    linearCoast();
    noteLinearProgress();
    actuatorPhase = LINEAR_STOP;
    gateIsOpen = false;
    entryReadsDuringCycle = false;
    sameUidQuietUntil = millis();
    sameUidAllowed = false;
    cardAbsentSince = 0;
    Serial.println("Actuator closed — 30 mm showing. Lift the card, then tap again.");
  }
}
#endif

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void initGateActuator().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: #if ACTUATOR_MODE == ACTUATOR_SERVO
// 2. Runs: pinMode(PIN_GATE, OUTPUT)
// 3. Runs: gateServoReady = ledcAttach(PIN_GATE, 50, SERVO_LEDC_BITS)
// 4. Runs: Serial.printf("Actuator: SERVO on GPIO %d (ledc=%d) — shared boom for Entry+Exit\n",
// PIN_GATE, gateServoReady ? 1 : 0)
// 5. If this condition is true, the indented block runs: if (!gateServoReady) {
// 6. Runs: Serial.println("WARNING: Servo PWM failed on GPIO 14. Check signal wire + external 5V +
// common GND.")
// 7. Runs: } else {
// 8. Runs: writeGateServoAngle(SERVO_CLOSE_ANGLE)
// 9. Runs: Serial.printf("Servo -> close angle %d (%d us)\n", SERVO_CLOSE_ANGLE,
// servoPulseUs(SERVO_CLOSE_ANGLE))
// 10. Runs: delay(300)

void initGateActuator() {
#if ACTUATOR_MODE == ACTUATOR_SERVO
  pinMode(PIN_GATE, OUTPUT);
  gateServoReady = ledcAttach(PIN_GATE, 50, SERVO_LEDC_BITS);
  Serial.printf("Actuator: SERVO on GPIO %d (ledc=%d) — shared boom for Entry+Exit\n", PIN_GATE, gateServoReady ? 1 : 0);
  if (!gateServoReady) {
    Serial.println("WARNING: Servo PWM failed on GPIO 14. Check signal wire + external 5V + common GND.");
  } else {
    writeGateServoAngle(SERVO_CLOSE_ANGLE);
    Serial.printf("Servo -> close angle %d (%d us)\n", SERVO_CLOSE_ANGLE, servoPulseUs(SERVO_CLOSE_ANGLE));
  }
  delay(300);

#if SERVO_TEST_ON_BOOT
  if (gateServoReady) {
    Serial.println("Servo boot test: open...");
    writeGateServoAngle(SERVO_OPEN_ANGLE);
    delay(1200);
    Serial.println("Servo boot test: close...");
    writeGateServoAngle(SERVO_CLOSE_ANGLE);
    delay(800);
    Serial.println("Servo boot test done. If arm did not move, power the servo from 5V (not 3.3V) and share GND with the ESP32. Signal stays on GPIO 14.");
  }
#endif
#elif ACTUATOR_MODE == ACTUATOR_RELAY
  pinMode(PIN_GATE, OUTPUT);
  digitalWrite(PIN_GATE, LOW);
  Serial.println("Actuator: RELAY");
#elif ACTUATOR_MODE == ACTUATOR_LINEAR
  pinMode(PIN_ESTOP, INPUT_PULLUP);
  ledcAttach(PIN_RPWM, LINEAR_PWM_HZ, LINEAR_PWM_BITS);
  ledcAttach(PIN_LPWM, LINEAR_PWM_HZ, LINEAR_PWM_BITS);
  linearCoast();
  actuatorPhase = LINEAR_STOP;
  loadActuatorPos();
  Serial.printf("Actuator: BTS7960 full speed, RPWM GPIO %d, LPWM GPIO %d. Open stops at 150 mm showing, close stops at 30 mm showing. Saved position %lu ms.\n",
                PIN_RPWM, PIN_LPWM, actuatorPosMs);
  Serial.printf("STOP button sense: GPIO %d to the contact that closes when pressed, other side to GND.\n", PIN_ESTOP);
  Serial.println("R_EN and L_EN stay tied to 3.3V. Set ACTUATOR_SWAP_DIR 1 if the arm runs backwards.");
#if SERVO_TEST_ON_BOOT
  if (!estopActive()) {
    Serial.println("Actuator boot test: extend 1.5 s, then retract 1.5 s.");
    linearDrive(true);
    delay(1500);
    linearDrive(false);
    delay(1500);
    linearCoast();
    actuatorPhase = LINEAR_STOP;
    Serial.println("Actuator boot test done.");
  }
#endif
#else
  Serial.println("Actuator: NONE (RFID only — shared boom is on Entry ESP32)");
#endif
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: bool initRfidReader().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: // Hard reset pulse on RST — fixes many "online but no UID" boards after bad power-up.
// 2. Runs: pinMode(RST_PIN, OUTPUT)
// 3. Runs: pinMode(SS_PIN, OUTPUT)
// 4. Runs: digitalWrite(SS_PIN, HIGH)
// 5. Runs: digitalWrite(RST_PIN, LOW)
// 6. Runs: delay(50)
// 7. Runs: digitalWrite(RST_PIN, HIGH)
// 8. Runs: delay(50)
// 9. Runs: SPI.begin(SCK_PIN, MISO_PIN, MOSI_PIN, SS_PIN)
// 10. Runs: mfrc522.PCD_Init()

bool initRfidReader() {
  // Hard reset pulse on RST — fixes many "online but no UID" boards after bad power-up.
  pinMode(RST_PIN, OUTPUT);
  pinMode(SS_PIN, OUTPUT);
  digitalWrite(SS_PIN, HIGH);
  digitalWrite(RST_PIN, LOW);
  delay(50);
  digitalWrite(RST_PIN, HIGH);
  delay(50);

  SPI.begin(SCK_PIN, MISO_PIN, MOSI_PIN, SS_PIN);
  mfrc522.PCD_Init();
  delay(50);
  mfrc522.PCD_AntennaOn();
  mfrc522.PCD_SetAntennaGain(mfrc522.RxGain_max);

  byte v = mfrc522.PCD_ReadRegister(mfrc522.VersionReg);
  Serial.printf("RC522 VersionReg=0x%02X ", v);
  if (v == 0x00 || v == 0xFF) {
    Serial.println("- NOT DETECTED. Wiring checklist:");
    Serial.println("  3.3V->3.3V (NOT 5V)  GND->GND");
    Serial.println("  SDA/SS->GPIO5  SCK->18  MOSI->23  MISO->19  RST->22");
    rfidOk = false;
    return false;
  }

  Serial.println("- OK (reader found). Hold card ~1-2 cm over the antenna coil.");
#if ACTUATOR_MODE == ACTUATOR_LINEAR
  Serial.println("Wiring map: SS=5 RST=22 SCK=18 MOSI=23 MISO=19 | RPWM=33 LPWM=32 | R_EN and L_EN on 3.3V");
#else
  Serial.println("Wiring map: SS=5 RST=22 SCK=18 MOSI=23 MISO=19 | LED G=25 R=26 Buzzer=27 | Servo=14(Entry only)");
#endif
  rfidOk = true;
  return true;
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void recoverRfidIfNeeded().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. If this condition is true, the indented block runs: if (rfidOk) {
// 2. Returns to the caller with no value.
// 3. If this condition is true, the indented block runs: if (millis() - lastRfidRecoverMs < 8000UL)
// {
// 4. Returns to the caller with no value.
// 5. Runs: lastRfidRecoverMs = millis()
// 6. Runs: Serial.println("RC522 retry init...")
// 7. Runs: initRfidReader()

void recoverRfidIfNeeded() {
  if (rfidOk) {
    return;
  }
  if (millis() - lastRfidRecoverMs < 8000UL) {
    return;
  }
  lastRfidRecoverMs = millis();
  Serial.println("RC522 retry init...");
  initRfidReader();
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void setupGateHardware().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: pinMode(PIN_GREEN, OUTPUT)
// 2. Runs: pinMode(PIN_RED, OUTPUT)
// 3. Runs: pinMode(PIN_BUZZER, OUTPUT)
// 4. Runs: digitalWrite(PIN_GREEN, LOW)
// 5. Runs: digitalWrite(PIN_RED, LOW)
// 6. Runs: digitalWrite(PIN_BUZZER, LOW)
// 7. Runs: initGateActuator()
// 8. Runs: initRfidReader()
// 9. Runs: connectWifiStartup()
// 10. Runs: lastHeartbeatMs = millis()

void setupGateHardware() {
  pinMode(PIN_GREEN, OUTPUT);
  pinMode(PIN_RED, OUTPUT);
  pinMode(PIN_BUZZER, OUTPUT);
  digitalWrite(PIN_GREEN, LOW);
  digitalWrite(PIN_RED, LOW);
  digitalWrite(PIN_BUZZER, LOW);

  initGateActuator();
  initRfidReader();
  connectWifiStartup();

  lastHeartbeatMs = millis();
  Serial.printf("Gate %s (%s) ready — power-on auto-start enabled.\n", GATE_ID, DIRECTION);
  Serial.printf("API target: %s\n", runtimeApiBase().c_str());
#if defined(GATE_ID) && defined(DIRECTION)
  if (String(GATE_ID) == "GATE-IN-1") {
    Serial.println("ROLE: ENTRY — RC522 + BTS7960 RPWM GPIO 33 / LPWM GPIO 32.");
  } else if (String(GATE_ID) == "GATE-OUT-1") {
    Serial.println("ROLE: EXIT — RC522 only. No servo. Laravel tells Entry ESP32 to open the boom.");
  }
#endif
  Serial.println("Normal use: power only. Wi-Fi/API come from rfid_gate_config.h.");
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void loopGateClient().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: pollForceConfigButton()
// 2. Runs: updateGateCycle()
// 3. Runs: recoverRfidIfNeeded()
// 4. Runs: // Keep heartbeats only when Wi-Fi is up — still poll RFID even if Wi-Fi drops
// 5. Runs: // so Serial shows UID for wiring tests.
// 6. Runs: bool wifiOk = ensureWifiConnected()
// 7. If this condition is true, the indented block runs: if (wifiOk && millis() - lastHeartbeatMs
// >= heartbeatIntervalMs) {
// 8. Runs: lastHeartbeatMs = millis()
// 9. If this condition is true, the indented block runs: if (pollHeartbeat()) {
// 10. Runs: heartbeatIntervalMs = steadyHeartbeatMs()

// Let go of the card that was just read. Do not touch the antenna while idle —
// cycling it with no card present leaves the RC522 unable to read anything.
static void releaseCard(bool refreshAntenna) {
  mfrc522.PICC_HaltA();
  mfrc522.PCD_StopCrypto1();
  if (!refreshAntenna) {
    return;
  }
  delay(20);
  mfrc522.PCD_AntennaOff();
  delay(20);
  mfrc522.PCD_AntennaOn();
}

static void reviveRfidReader() {
  // Do not call SPI.end() here. Ending the bus left both readers unable to
  // see the next card. A working reader stays up; only re-init if it is dead.
  if (rfidOk) {
    return;
  }
  Serial.println("RC522 re-init");
  mfrc522.PCD_Init();
  delay(50);
  mfrc522.PCD_AntennaOn();
  mfrc522.PCD_SetAntennaGain(mfrc522.RxGain_max);
  byte v = mfrc522.PCD_ReadRegister(mfrc522.VersionReg);
  rfidOk = !(v == 0x00 || v == 0xFF);
  Serial.printf("RC522 re-init VersionReg=0x%02X %s\n", v, rfidOk ? "OK" : "NOT DETECTED");
}

static void serviceRfidRevive() {
#if ACTUATOR_MODE == ACTUATOR_LINEAR
  if (actuatorPhase == LINEAR_EXTEND || actuatorPhase == LINEAR_RETRACT) {
    unsigned long later = millis() + 1200UL;
    if (rfidReviveA != 0 && (long)(millis() - rfidReviveA) >= 0) rfidReviveA = later;
    if (rfidReviveB != 0 && (long)(millis() - rfidReviveB) >= 0) rfidReviveB = later;
    return;
  }
#endif
  unsigned long now = millis();
  bool due = false;
  if (rfidReviveA != 0 && (long)(now - rfidReviveA) >= 0) {
    rfidReviveA = 0;
    due = true;
  }
  if (rfidReviveB != 0 && (long)(now - rfidReviveB) >= 0) {
    rfidReviveB = 0;
    due = true;
  }
  if (!due) {
    return;
  }
  reviveRfidReader();
  if (rfidReviveExtra > 0 && rfidReviveA == 0 && rfidReviveB == 0) {
    rfidReviveExtra = 0;
    rfidReviveA = millis() + 2000UL;
  }
}

#if ACTUATOR_MODE == ACTUATOR_LINEAR
// Remember a card while the motor is moving. The website post waits until the
// arm is stopped, so the 3 cm gap is not lost inside a long HTTP call.
static void capturePendingEntryCard() {
  if (!rfidOk || pendingEntryUid.length() > 0) {
    return;
  }
  if (!mfrc522.PICC_IsNewCardPresent()) {
    if (cardAbsentSince == 0) {
      cardAbsentSince = millis();
    } else if (!sameUidAllowed && (long)(millis() - sameUidQuietUntil) >= 0
               && millis() - cardAbsentSince >= 400UL) {
      sameUidAllowed = true;
      cardAbsentSince = 0;
    }
    return;
  }
  if (!mfrc522.PICC_ReadCardSerial()) {
    return;
  }
  cardAbsentSince = 0;
  String uid = uidToHex(mfrc522.uid);
  const bool sameCard = lastUidHex.length() > 0 && uid.equalsIgnoreCase(lastUidHex);
  if (sameCard && ((long)(millis() - sameUidQuietUntil) < 0 || !sameUidAllowed)) {
    releaseCard(false);
    return;
  }
  sameUidAllowed = false;
  lastUidHex = uid;
  sameUidQuietUntil = millis() + 800UL;
  releaseCard(false);
  pendingEntryUid = uid;
  Serial.printf("Entry tag seen during exit boom move: %s\n", uid.c_str());
}
#endif

void loopGateClient() {
  pollForceConfigButton();
  updateGateCycle();
#if ACTUATOR_MODE == ACTUATOR_LINEAR
  // The motor coasts only when this loop reaches updateGateCycle. A heartbeat
  // to iscvms.com can block for many seconds, which would run the arm past
  // the end gap and into the end stop. Service the motor, then return.
  // An Exit tap still lets Entry remember a new card and send it once the arm stops.
  if (actuatorPhase == LINEAR_EXTEND || actuatorPhase == LINEAR_RETRACT) {
    if (entryReadsDuringCycle) {
      capturePendingEntryCard();
    }
    return;
  }
#endif
  recoverRfidIfNeeded();
  serviceRfidRevive();

  // Keep heartbeats only when Wi-Fi is up — still poll RFID even if Wi-Fi drops
  // so Serial shows UID for wiring tests.
  bool wifiOk = ensureWifiConnected();
  if (wifiOk && millis() - lastHeartbeatMs >= heartbeatIntervalMs) {
    lastHeartbeatMs = millis();
    if (pollHeartbeat()) {
      heartbeatIntervalMs = steadyHeartbeatMs();
      if (!apiOnline) {
        apiOnline = true;
        Serial.println("API online — heartbeats OK");
      }
    } else {
      apiOnline = false;
      heartbeatIntervalMs = min(heartbeatIntervalMs + 2000UL, HEARTBEAT_FAIL_MAX_MS);
    }
  }

  if (!rfidOk) {
    return;
  }

#if ACTUATOR_MODE == ACTUATOR_LINEAR
  // A local Entry tap waits until its own cycle finishes. An Exit tap does not
  // lock this reader: a new Entry tag is accepted while that boom is open.
  if (actuatorPhase != LINEAR_STOP && !entryReadsDuringCycle) {
    return;
  }
  if (pendingEntryUid.length() > 0) {
    String uid = pendingEntryUid;
    pendingEntryUid = "";
    Serial.print("UID: ");
    Serial.println(uid);
    if (wifiOk) {
      ScanResult result = postScan(uid);
      lastScanMs = millis();
      Serial.printf("Decision: granted=%d shared_boom=%d status=%s code=%s\n",
                    result.granted, result.openSharedBoom, result.status.c_str(), result.code.c_str());
      handleResult(result);
    } else {
      Serial.println("WiFi down — UID seen but not sent. Check WIFI_SSID in rfid_gate_config.h.");
    }
  }
#endif

  if (!mfrc522.PICC_IsNewCardPresent()) {
    if (cardAbsentSince == 0) {
      cardAbsentSince = millis();
    } else if (!sameUidAllowed && (long)(millis() - sameUidQuietUntil) >= 0
               && millis() - cardAbsentSince >= 400UL) {
      // Quiet window is over and the card has left. The same UID can be tapped again.
      sameUidAllowed = true;
      cardAbsentSince = 0;
    }
    return;
  }
  if (!mfrc522.PICC_ReadCardSerial()) {
    return;
  }

  cardAbsentSince = 0;
  String uid = uidToHex(mfrc522.uid);
  const bool sameCard = lastUidHex.length() > 0 && uid.equalsIgnoreCase(lastUidHex);
  if (sameCard && (long)(millis() - sameUidQuietUntil) < 0) {
    releaseCard(false);
    return;
  }
  if (sameCard && !sameUidAllowed) {
    releaseCard(false);
    return;
  }

  sameUidAllowed = false;
  lastScanMs = millis();
  lastUidHex = uid;
  sameUidQuietUntil = millis() + 2500UL;
  releaseCard(false);

  Serial.print("UID: ");
  Serial.println(uid);

  digitalWrite(PIN_GREEN, HIGH);
  delay(20);
  digitalWrite(PIN_GREEN, LOW);

  if (!wifiOk) {
    Serial.println("WiFi down — UID seen but not sent. Check WIFI_SSID in rfid_gate_config.h.");
    return;
  }

  ScanResult result = postScan(uid);
  lastScanMs = millis();
  Serial.printf("Decision: granted=%d shared_boom=%d status=%s code=%s\n",
                result.granted, result.openSharedBoom, result.status.c_str(), result.code.c_str());
  handleResult(result);
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: String uidToHex(MFRC522::Uid &uid).
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: String out = ""
// 2. Loops: for (byte i = 0; i < uid.size; i++) {
// 3. If this condition is true, the indented block runs: if (uid.uidByte[i] < 0x10) out += "0"
// 4. Runs: out += String(uid.uidByte[i], HEX)
// 5. Runs: out.toUpperCase()
// 6. Returns out.

String uidToHex(MFRC522::Uid &uid) {
  String out = "";
  for (byte i = 0; i < uid.size; i++) {
    if (uid.uidByte[i] < 0x10) out += "0";
    out += String(uid.uidByte[i], HEX);
  }
  out.toUpperCase();
  return out;
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: ScanResult postScan(const String &uid).
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: ScanResult fail = {false, false, "Access Denied", "network_error"}
// 2. If this condition is true, the indented block runs: if (WiFi.status() != WL_CONNECTED) {
// 3. Runs: Serial.println("HTTP skipped: WiFi disconnected")
// 4. Returns fail.
// 5. Runs: Serial.printf("POST %s/api/rfid/scan\n", runtimeApiBase().c_str())
// 6. Runs: StaticJsonDocument<256> body
// 7. Runs: body["uid"] = uid
// 8. Runs: body["gate_id"] = GATE_ID
// 9. Runs: body["direction"] = DIRECTION
// 10. Runs: String payload

ScanResult postScan(const String &uid) {
  ScanResult fail = {false, false, "Access Denied", "network_error"};

  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("HTTP skipped: WiFi disconnected");
    return fail;
  }

  Serial.printf("POST %s/api/rfid/scan\n", runtimeApiBase().c_str());

  StaticJsonDocument<256> body;
  body["uid"] = uid;
  body["gate_id"] = GATE_ID;
  body["direction"] = DIRECTION;

  String payload;
  serializeJson(body, payload);

  String response;
  uint16_t connectMs = apiUsesTls() ? 12000 : HTTP_CONNECT_MS;
  int code = apiPost("/api/rfid/scan", payload, response, connectMs, HTTP_READ_MS);

  if (code <= 0) {
    Serial.printf("HTTP failed (%d): %s\n", code, HTTPClient::errorToString(code).c_str());
    return fail;
  }

  Serial.printf("HTTP %d: %s\n", code, response.c_str());

  StaticJsonDocument<2048> doc;
  if (deserializeJson(doc, response)) {
    Serial.println("JSON parse error");
    return fail;
  }

  ScanResult result;
  result.granted = doc["granted"] | false;
  result.openSharedBoom = doc["open_shared_boom"] | false;
  result.status = String((const char*)(doc["status"] | "Access Denied"));
  result.code = String((const char*)(doc["code"] | "access_denied"));
  result.holdMs = doc["hold_ms"] | 0;
  return result;
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: bool pollHeartbeat().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: StaticJsonDocument<128> body
// 2. Runs: body["gate_id"] = GATE_ID
// 3. Runs: String payload
// 4. Runs: serializeJson(body, payload)
// 5. Runs: String response
// 6. Runs: uint16_t connectMs = apiUsesTls() ? 12000 : HTTP_HB_CONNECT_MS
// 7. Runs: int code = apiPost("/api/rfid/heartbeat", payload, response, connectMs, HTTP_HB_READ_MS)
// 8. If this condition is true, the indented block runs: if (code <= 0) {
// 9. Runs: apiFailStreak++
// 10. Runs: Serial.printf("Heartbeat: HTTP error %d (%s) — server %s:%d\n",

bool pollHeartbeat() {
  StaticJsonDocument<128> body;
  body["gate_id"] = GATE_ID;
  String payload;
  serializeJson(body, payload);

  String response;
  uint16_t connectMs = apiUsesTls() ? 12000 : HTTP_HB_CONNECT_MS;
  int code = apiPost("/api/rfid/heartbeat", payload, response, connectMs, HTTP_HB_READ_MS);
  if (code <= 0) {
    apiFailStreak++;
    Serial.printf("Heartbeat: HTTP error %d (%s) — server %s:%d\n",
                  code, HTTPClient::errorToString(code).c_str(), runtimeApiHost.c_str(), runtimeApiPort);
    if (apiFailStreak >= 2) {
      logLanDiagnostic();
    }
    return false;
  }

  apiFailStreak = 0;

  if (code != 200) {
    Serial.printf("Heartbeat: status %d body=%s\n", code, response.c_str());
    return false;
  }

  // Robust parse — ArduinoJson | operator + plain-text fallback.
  bool openCmd = false;
  StaticJsonDocument<384> doc;
  DeserializationError err = deserializeJson(doc, response);
  if (!err) {
    openCmd = doc["open"] | false;
    if (!openCmd && doc.containsKey("command")) {
      const char* cmd = doc["command"] | "";
      openCmd = (strcmp(cmd, "open") == 0);
    }
  } else {
    Serial.printf("Heartbeat: JSON parse fail (%s) body=%s\n", err.c_str(), response.c_str());
  }
  if (!openCmd) {
    openCmd = response.indexOf("\"open\":true") >= 0
      || response.indexOf("\"open\": true") >= 0
      || response.indexOf("\"command\":\"open\"") >= 0;
  }

  if (!openCmd) {
    return true;
  }

  unsigned long hold = (unsigned long) GATE_EXIT_OPEN_MS;
  if (!err) {
    unsigned long fromServer = doc["hold_ms"] | 0;
    if (fromServer >= 1000UL && fromServer <= 60000UL) {
      hold = fromServer;
    }
  }

  const char *openId = "";
  if (!err) {
    openId = doc["open_id"] | "";
  }
  // The site repeats the same exit command on later heartbeats. After the
  // 15s hold the boom is down, and a repeat would lift it a second time.
  if (openId[0] != '\0' && lastHandledOpenId == openId) {
    Serial.println("Repeat exit open ignored");
    return true;
  }

  Serial.printf("Heartbeat: OPEN command — %s\n", response.c_str());
#if ACTUATOR_MODE == ACTUATOR_LINEAR
  if (actuatorPhase == LINEAR_EXTEND || actuatorPhase == LINEAR_HOLD) {
    // Exit grant arrived while the shared boom is already moving. Keep this
    // stroke, but start the hold again so the arm does not close on that car.
    entryReadsDuringCycle = true;
    linearHoldMs = hold;
    if (actuatorPhase == LINEAR_HOLD) {
      gateCloseAtMs = millis() + hold;
    }
    Serial.printf("Actuator already moving — hold refreshed to %lu ms. Entry reader stays on.\n", hold);
#else
  if (gateIsOpen && gateCloseAtMs > millis()) {
    gateCloseAtMs = millis() + hold;
    Serial.printf("Servo already UP — hold refreshed to %lu ms\n", hold);
#endif
    if (openId[0] != '\0') {
      lastHandledOpenId = openId;
    }
    return true;
  }
  if (openId[0] != '\0') {
    lastHandledOpenId = openId;
  }
  digitalWrite(PIN_RED, LOW);
  digitalWrite(PIN_GREEN, HIGH);
#if ACTUATOR_MODE == ACTUATOR_LINEAR
  linearHoldMs = hold;
  entryReadsDuringCycle = true;
#endif
  openGateActuator();
  gateIsOpen = true;
#if ACTUATOR_MODE == ACTUATOR_LINEAR
  gateCloseAtMs = 0;
#else
  gateCloseAtMs = millis() + hold;
#endif
  gateCycleEndsMs = millis() + SCAN_BLOCK_MS;
#if ACTUATOR_MODE == ACTUATOR_LINEAR
  Serial.printf("Actuator EXTEND — holds open %lu ms after it reaches the top\n", hold);
#else
  Serial.printf("Servo UP — remote open; auto DOWN in %lu ms\n", hold);
#endif
  return true;
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void handleResult(const ScanResult &result, bool forceOpen).
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. If this condition is true, the indented block runs: if (result.granted) {
// 2. Runs: // RFID debounce only — emergency/shared-boom heartbeat must always move the servo.
// 3. Runs: bool emergency = result.code == "emergency_open"
// 4. If this condition is true, the indented block runs: if (!forceOpen && !emergency &&
// (gateIsOpen || millis() < gateCycleEndsMs)) {
// 5. Runs: Serial.println("Gate cycle active — ignoring duplicate RFID open")
// 6. Runs: digitalWrite(PIN_GREEN, HIGH)
// 7. Runs: delay(80)
// 8. Runs: digitalWrite(PIN_GREEN, LOW)
// 9. Returns to the caller with no value.
// 10. Runs: grantAccess(result.holdMs)

void handleResult(const ScanResult &result, bool forceOpen) {
  if (result.granted) {
    // RFID debounce only — emergency/shared-boom heartbeat must always move the servo.
    bool emergency = result.code == "emergency_open";
#if ACTUATOR_MODE == ACTUATOR_LINEAR
    if (!forceOpen && !emergency && !entryReadsDuringCycle && (gateIsOpen || millis() < gateCycleEndsMs)) {
#else
    if (!forceOpen && !emergency && (gateIsOpen || millis() < gateCycleEndsMs)) {
#endif
      Serial.println("Gate cycle active — ignoring duplicate RFID open");
      digitalWrite(PIN_GREEN, HIGH);
      delay(80);
      digitalWrite(PIN_GREEN, LOW);
      return;
    }
    grantAccess(result.holdMs);
    if (result.openSharedBoom) {
      Serial.println("Laravel queued OPEN on Entry ESP32 (GATE-IN-1). Servo moves there in ~1-2s.");
    }
    return;
  }
  denyAccess(result);
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void grantAccess(unsigned long holdOverride).
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: digitalWrite(PIN_RED, LOW)
// 2. Runs: digitalWrite(PIN_GREEN, HIGH)
// 3. Runs: unsigned long hold = (unsigned long) GATE_ENTRY_OPEN_MS
// 4. If this condition is true, the indented block runs: if (holdOverride >= 1000UL && holdOverride
// <= 60000UL) {
// 5. Runs: hold = holdOverride
// 6. Runs: #if ACTUATOR_MODE == ACTUATOR_LINEAR
// 7. Runs: linearHoldMs = hold
// 8. Runs: #endif
// 9. Runs: openGateActuator()
// 10. Runs: #if ACTUATOR_MODE == ACTUATOR_LINEAR

void grantAccess(unsigned long holdOverride) {
  digitalWrite(PIN_RED, LOW);
  digitalWrite(PIN_GREEN, HIGH);
  unsigned long hold = (unsigned long) GATE_ENTRY_OPEN_MS;
  if (holdOverride >= 1000UL && holdOverride <= 60000UL) {
    hold = holdOverride;
  }
#if ACTUATOR_MODE == ACTUATOR_LINEAR
  linearHoldMs = hold;
  if (entryReadsDuringCycle && actuatorPhase != LINEAR_STOP) {
    if (actuatorPhase == LINEAR_RETRACT) {
      Serial.println("Entry tag while the exit boom is closing — opening again.");
      openGateActuator();
      gateIsOpen = true;
      gateCloseAtMs = 0;
      return;
    }
    if (actuatorPhase == LINEAR_HOLD) {
      gateCloseAtMs = millis() + hold;
    }
    gateIsOpen = true;
    Serial.printf("Entry tag accepted during exit open — hold %lu ms\n", hold);
    return;
  }
  entryReadsDuringCycle = false;
#endif
  openGateActuator();
  gateIsOpen = true;
  // Short debounce only. Entry accepts the next card when the arm has
  // finished retracting. Exit accepts the next card once this one is lifted.
  sameUidQuietUntil = millis() + 800UL;
#if ACTUATOR_MODE == ACTUATOR_LINEAR
  gateCloseAtMs = 0;
#else
  gateCloseAtMs = millis() + hold;
#endif
  gateCycleEndsMs = millis() + SCAN_BLOCK_MS;
#if ACTUATOR_MODE == ACTUATOR_NONE
  Serial.printf("Access Granted (Exit) — Entry boom opens via Laravel for %lu ms. Reader stays ready for the next card.\n",
                (unsigned long) GATE_EXIT_OPEN_MS);
#else
#if ACTUATOR_MODE == ACTUATOR_LINEAR
  Serial.printf("Access Granted (Entry) — actuator EXTEND, hold %lu ms, then RETRACT\n", hold);
#else
  Serial.printf("Access Granted (Entry) — servo UP now, auto DOWN in %lu ms\n", hold);
#endif
#endif
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void denyAccess(const ScanResult &result).
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: digitalWrite(PIN_GREEN, LOW)
// 2. Runs: closeGateActuator()
// 3. Runs: gateCloseAtMs = 0
// 4. Runs: digitalWrite(PIN_RED, HIGH)
// 5. Runs: int pulses = 3
// 6. If this condition is true, the indented block runs: if (result.code == "already_inside" ||
// result.code == "already_outside") {
// 7. Runs: pulses = 2
// 8. Runs: } else if (result.code == "card_not_registered") {
// 9. Runs: pulses = 5
// 10. Loops: for (int i = 0; i < pulses; i++) {

void denyAccess(const ScanResult &result) {
  digitalWrite(PIN_GREEN, LOW);
#if ACTUATOR_MODE == ACTUATOR_LINEAR
  if (!(entryReadsDuringCycle && actuatorPhase != LINEAR_STOP)) {
    closeGateActuator();
    gateCloseAtMs = 0;
  }
#else
  closeGateActuator();
  gateCloseAtMs = 0;
#endif

  digitalWrite(PIN_RED, HIGH);

  int pulses = 3;
  if (result.code == "already_inside" || result.code == "already_outside") {
    pulses = 2;
  } else if (result.code == "card_not_registered") {
    pulses = 5;
  }

  for (int i = 0; i < pulses; i++) {
    digitalWrite(PIN_BUZZER, HIGH);
    delay(80);
    digitalWrite(PIN_BUZZER, LOW);
    delay(50);
  }
  delay(150);
  digitalWrite(PIN_RED, LOW);
  Serial.printf("Denied (%s)\n", result.code.c_str());
  if (result.code == "already_inside") {
    Serial.println("HINT: This card is already INSIDE. Tap it on the EXIT ESP32 (Exit.ino / GATE-OUT-1), not Entry.");
  } else if (result.code == "already_outside") {
    Serial.println("HINT: Tap this card on ENTRY first, then on EXIT. Exit is denied until there is an Entry log.");
  } else if (result.code == "card_not_registered") {
    Serial.println("HINT: Admin -> RFID Assignment -> set UID to this card.");
  } else if (result.code == "network_error") {
    Serial.println("HINT: Exit board must use the same WIFI_SSID + API_HOST as Entry in rfid_gate_config.h.");
  }
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void openGateActuator().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: #if ACTUATOR_MODE == ACTUATOR_SERVO
// 2. If this condition is true, the indented block runs: if (!gateServoReady) {
// 3. Runs: Serial.println("Servo OPEN skipped — PWM not started (see boot log ledc=0)")
// 4. Returns to the caller with no value.
// 5. Runs: Serial.printf("Servo OPEN -> %d deg (%d us)\n", SERVO_OPEN_ANGLE,
// servoPulseUs(SERVO_OPEN_ANGLE))
// 6. Runs: writeGateServoAngle(SERVO_OPEN_ANGLE)
// 7. Runs: #elif ACTUATOR_MODE == ACTUATOR_RELAY
// 8. Runs: digitalWrite(PIN_GATE, HIGH)
// 9. Runs: #elif ACTUATOR_MODE == ACTUATOR_LINEAR
// 10. If this condition is true, the indented block runs: if (estopActive()) {

void openGateActuator() {
#if ACTUATOR_MODE == ACTUATOR_SERVO
  if (!gateServoReady) {
    Serial.println("Servo OPEN skipped — PWM not started (see boot log ledc=0)");
    return;
  }
  Serial.printf("Servo OPEN -> %d deg (%d us)\n", SERVO_OPEN_ANGLE, servoPulseUs(SERVO_OPEN_ANGLE));
  writeGateServoAngle(SERVO_OPEN_ANGLE);
#elif ACTUATOR_MODE == ACTUATOR_RELAY
  digitalWrite(PIN_GATE, HIGH);
#elif ACTUATOR_MODE == ACTUATOR_LINEAR
  noteLinearProgress();
  {
    unsigned long target = actuatorOpenTargetMs();
    unsigned long travel = (target > actuatorPosMs) ? (target - actuatorPosMs) : 0;
    actuatorMoveMs = travel;
    actuatorPhase = LINEAR_EXTEND;
    actuatorPhaseUntil = millis() + travel;
    estopRemainMs = travel;
    if (travel == 0) {
      linearCoast();
      Serial.println("Actuator already at 150 mm showing.");
      return;
    }
    if (estopActive()) {
      estopWasActive = true;
      linearCoast();
      Serial.println("STOP held — open continues when the button is released.");
      return;
    }
    linearDrive(true);
    Serial.printf("Actuator EXTEND — RPWM GPIO %d for %lu ms, stops at 150 mm showing\n", PIN_RPWM, travel);
  }
#else
  Serial.println("No local servo (Exit board). Laravel will open the Entry ESP32 servo.");
#endif
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void closeGateActuator().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: #if ACTUATOR_MODE == ACTUATOR_SERVO
// 2. If this condition is true, the indented block runs: if (gateServoReady) {
// 3. Runs: Serial.printf("Servo CLOSE -> %d deg (%d us)\n", SERVO_CLOSE_ANGLE,
// servoPulseUs(SERVO_CLOSE_ANGLE))
// 4. Runs: writeGateServoAngle(SERVO_CLOSE_ANGLE)
// 5. Runs: #elif ACTUATOR_MODE == ACTUATOR_RELAY
// 6. Runs: digitalWrite(PIN_GATE, LOW)
// 7. Runs: #elif ACTUATOR_MODE == ACTUATOR_LINEAR
// 8. If this condition is true, the indented block runs: if (estopActive()) {
// 9. Runs: Serial.println("STOP is pressed — retract ignored.")
// 10. Runs: linearHaltForStop()

void closeGateActuator() {
#if ACTUATOR_MODE == ACTUATOR_SERVO
  if (gateServoReady) {
    Serial.printf("Servo CLOSE -> %d deg (%d us)\n", SERVO_CLOSE_ANGLE, servoPulseUs(SERVO_CLOSE_ANGLE));
    writeGateServoAngle(SERVO_CLOSE_ANGLE);
  }
#elif ACTUATOR_MODE == ACTUATOR_RELAY
  digitalWrite(PIN_GATE, LOW);
#elif ACTUATOR_MODE == ACTUATOR_LINEAR
  noteLinearProgress();
  {
    unsigned long target = actuatorEndGapMs();
    unsigned long travel = (actuatorPosMs > target) ? (actuatorPosMs - target) : 0;
    if (travel == 0) {
      linearCoast();
      actuatorPhase = LINEAR_STOP;
      entryReadsDuringCycle = false;
      sameUidQuietUntil = millis();
      sameUidAllowed = false;
      cardAbsentSince = 0;
      Serial.println("Actuator already at 30 mm showing. Lift the card, then tap again.");
    } else if (estopActive()) {
      actuatorMoveMs = travel;
      actuatorPhase = LINEAR_RETRACT;
      actuatorPhaseUntil = millis() + travel;
      estopRemainMs = travel;
      estopWasActive = true;
      linearCoast();
      Serial.println("STOP held — close continues when the button is released.");
    } else {
      actuatorMoveMs = travel;
      linearDrive(false);
      actuatorPhase = LINEAR_RETRACT;
      actuatorPhaseUntil = millis() + travel;
      estopRemainMs = travel;
      Serial.printf("Actuator RETRACT — LPWM GPIO %d for %lu ms, stops at 30 mm showing\n", PIN_LPWM, travel);
    }
  }
#endif
  gateIsOpen = false;
}

// Belongs to the firmware file hardware/esp32_rfid_gate/rfid_gate_common.h, not to a PHP class.
// Nearest C++ type in this file: ScanResult.
// Function definition: void updateGateCycle().
// This is gate firmware (Arduino/ESP32), not a PHP class. The sketch reads an RFID card and posts
// JSON to POST /api/rfid/scan, /api/rfid/heartbeat, or /api/rfid/enroll. Those routes live in
// routes/api.php and call App\Http\Controllers\Api\RfidGateController, which calls
// App\Services\RfidAccessService. The shared token is checked by VerifyRfidApiToken. Entry sketches
// also drive the barrier actuator. Exit sketches only read the card; the entry board opens the
// barrier when the Laravel heartbeat says so.
// What the following lines do:
// 1. Runs: #if ACTUATOR_MODE == ACTUATOR_LINEAR
// 2. Runs: serviceLinearActuator()
// 3. Runs: #endif
// 4. If this condition is true, the indented block runs: if (!gateIsOpen || gateCloseAtMs == 0) {
// 5. Returns to the caller with no value.
// 6. If this condition is true, the indented block runs: if (millis() >= gateCloseAtMs) {
// 7. Runs: closeGateActuator()
// 8. Runs: digitalWrite(PIN_GREEN, LOW)
// 9. Runs: gateCloseAtMs = 0
// 10. Runs: Serial.println("Gate close started — actuator retracting")

void updateGateCycle() {
#if ACTUATOR_MODE == ACTUATOR_LINEAR
  serviceLinearActuator();
  if (estopActive()) {
    return;
  }
#endif
  if (!gateIsOpen || gateCloseAtMs == 0) {
    return;
  }

  if (millis() >= gateCloseAtMs) {
    closeGateActuator();
    digitalWrite(PIN_GREEN, LOW);
    gateCloseAtMs = 0;
    Serial.println("Gate close started — actuator retracting");
  }
}
