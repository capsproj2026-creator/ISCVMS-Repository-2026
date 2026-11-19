// FILE MAP — where this file lives and which classes it connects to
// Location : hardware/arduino/Exit/Exit.ino
// Header files included by this file:
//   rfid_gate_common.h
// Mentioned by:
//   hardware/esp32_rfid_gate/esp32_rfid_gate.ino
//   hardware/esp32_rfid_gate/rfid_gate_common.h
//   hardware/esp32_rfid_gate_exit/esp32_rfid_gate_exit.ino
//   hardware/esp32_rfid_gate_exit/rfid_gate_common.h
//   hardware/esp32_rfid_gate_exit/rfid_gate_config.h
//   hardware/arduino/Entry/Entry.ino
//   hardware/arduino/Entry/rfid_gate_common.h
//   hardware/arduino/Entry/rfid_gate_config.h
//   … +4 more files (search the project for this class name)
// RFID gate firmware calls POST /api/rfid/* (routes/api.php → class RfidGateController).
/**
 * Capstone Smart Campus VMS — ESP32 Exit Gate
 *
 * Flash THIS sketch to the SECOND ESP32 (Exit lane):
 *   - RC522 RFID reader only
 *   - Do NOT wire an actuator here
 *
 * Maintain: keep rfid_gate_config.h identical to Entry (Wi-Fi + API token).
 * When Exit is granted, Laravel queues open on GATE-IN-1; Entry heartbeat moves the boom.
 * If Exit taps work but boom stays closed → Entry offline or heartbeat failing (Serial on Entry).
 * Overview: hardware/README.md
 *
 * Arduino IDE: File → Open → OneDrive\Documents\Arduino\Exit\Exit.ino
 * (run sync-arduino.bat from the project if this folder looks old)
 */

#define GATE_ID "GATE-OUT-1"
#define DIRECTION "Exit"
// No local servo — shared boom is on the Entry board (ACTUATOR_NONE = 0).
#define ACTUATOR_MODE 0

#include "rfid_gate_common.h"

// setup — a function in this file, not a class method.
// Runs once when the exit board powers on. Starts the serial log and the RFID reader.

void setup() {
  Serial.begin(115200);
  delay(200);
  Serial.println();
  Serial.println("=== Capstone Exit gate (GATE-OUT-1) ===");
  setupGateHardware();
}

// loop — a function in this file, not a class method.
// Runs over and over. Reads a card and asks Laravel. This board does not move the barrier itself.

void loop() {
  loopGateClient();
}
