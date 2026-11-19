// FILE MAP — where this file lives and which classes it connects to
// Location : hardware/arduino/Entry/Entry.ino
// Header files included by this file:
//   rfid_gate_common.h
// Mentioned by:
//   hardware/esp32_rfid_gate/esp32_rfid_gate.ino
//   hardware/esp32_rfid_gate/rfid_gate_common.h
//   hardware/esp32_rfid_gate_exit/rfid_gate_common.h
//   hardware/esp32_rfid_gate_exit/rfid_gate_config.h
//   hardware/arduino/Entry/rfid_gate_common.h
//   hardware/arduino/Entry/rfid_gate_config.h
//   hardware/arduino/Exit/rfid_gate_common.h
//   hardware/arduino/Exit/rfid_gate_config.h
//   … +5 more files (search the project for this class name)
// RFID gate firmware calls POST /api/rfid/* (routes/api.php → class RfidGateController).
/**
 * Capstone Smart Campus VMS — ESP32 Entry Gate
 *
 * Flash THIS sketch to the ESP32 that has:
 *   - RC522 RFID reader (Entry lane)
 *   - 12V linear actuator on BTS7960: RPWM GPIO 33, LPWM GPIO 32
 *
 * Maintain:
 *   1) Edit rfid_gate_config.h (Wi-Fi, API, actuator timing)
 * 2) sync-arduino.bat
 *   3) Upload this sketch (Serial 115200 for debug)
 * Overview: hardware/README.md · Wiring: docs/Entry-Gate-Wiring.docx
 *
 * The second ESP32 uses Exit.ino (RFID only, no actuator).
 * Exit grants still open THIS actuator via Laravel heartbeat.
 *
 * Arduino IDE: File → Open → OneDrive\Documents\Arduino\Entry\Entry.ino
 */

#define GATE_ID "GATE-IN-1"
#define DIRECTION "Entry"
#define ACTUATOR_MODE 3

#include "rfid_gate_common.h"

// setup — a function in this file, not a class method.
// Runs once when the board powers on. Starts the serial log and the gate hardware.

void setup() {
  Serial.begin(115200);
  delay(200);
  Serial.println();
  Serial.println("=== Capstone Entry gate (GATE-IN-1) ===");
  setupGateHardware();
}

// loop — a function in this file, not a class method.
// Runs over and over. Reads a card, asks Laravel, and moves the barrier.

void loop() {
  loopGateClient();
}
