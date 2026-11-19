// FILE MAP — where this file lives and which classes it connects to
// Location : hardware/esp32_rfid_gate_exit/esp32_rfid_gate_exit.ino
// Header files included by this file:
//   rfid_gate_common.h
// RFID gate firmware calls POST /api/rfid/* (routes/api.php → class RfidGateController).
/**
 * Capstone Smart Campus VMS — ESP32 Exit Gate
 *
 * Flash THIS sketch to the SECOND ESP32 (Exit lane):
 *   - RC522 RFID reader only
 *   - Do NOT wire a servo here
 *
 * When Exit is granted, Laravel queues open on GATE-IN-1.
 * The Entry ESP32 (with the servo) opens the boom on its next heartbeat.
 *
 * Arduino IDE: open OneDrive\Documents\Arduino\Exit\Exit.ino after sync-arduino.bat
 */

#define GATE_ID "GATE-OUT-1"
#define DIRECTION "Exit"
// No local servo — shared boom is on the Entry board (ACTUATOR_NONE = 0).
#define ACTUATOR_MODE 0

#include "rfid_gate_common.h"

// setup — a function in this file, not a class method.
// Runs once at startup.

void setup() {
  Serial.begin(115200);
  delay(200);
  Serial.println();
  Serial.println("=== Capstone Exit gate (GATE-OUT-1) ===");
  setupGateHardware();
}

// loop — a function in this file, not a class method.
// Runs over and over while the board is on.

void loop() {
  loopGateClient();
}
