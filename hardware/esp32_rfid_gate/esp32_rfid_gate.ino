// FILE MAP — where this file lives and which classes it connects to
// Location : hardware/esp32_rfid_gate/esp32_rfid_gate.ino
// Header files included by this file:
//   rfid_gate_common.h
// RFID gate firmware calls POST /api/rfid/* (routes/api.php → class RfidGateController).
/**
 * Capstone Smart Campus VMS — ESP32 Entry Gate (canonical folder)
 *
 * Prefer flashing from Arduino IDE:
 *   OneDrive\Documents\Arduino\Entry\Entry.ino
 * after running sync-arduino.bat
 *
 * Flash THIS board with RC522 + BTS7960 (RPWM GPIO 33, LPWM GPIO 32).
 * Exit board uses hardware/arduino/Exit/Exit.ino (RFID only).
 */

#define GATE_ID "GATE-IN-1"
#define DIRECTION "Entry"
#define ACTUATOR_MODE 3

#include "rfid_gate_common.h"

// setup — a function in this file, not a class method.
// Runs once at startup.

void setup() {
  Serial.begin(115200);
  delay(200);
  Serial.println();
  Serial.println("=== Capstone Entry gate (GATE-IN-1) ===");
  setupGateHardware();
}

// loop — a function in this file, not a class method.
// Runs over and over while the board is on.

void loop() {
  loopGateClient();
}
