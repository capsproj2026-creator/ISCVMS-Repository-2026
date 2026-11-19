/**
 * Desk UID reader for visitors and delivery riders.
 *
 * Upload this sketch to a separate ESP32 with an RC522. A tap is sent to
 * POST /api/rfid/enroll. It does not open the gate and it does not write a
 * gate log. On the website, open the visitor or delivery rider and choose
 * Assign RFID. The page fills in this card number. Press Assign to save it.
 *
 * Wires: RC522 SDA D5, SCK D18, MOSI D23, MISO D19, RST D22, 3.3V, GND.
 * Leave IRQ empty. Optional green LED D25, red LED D26, buzzer D27.
 *
 * Wi-Fi and the website token are in rfid_enroll_config.h.
 * Arduino IDE: File → Open → OneDrive\Documents\Arduino\UidRegister\UidRegister.ino
 */

#include <WiFi.h>
#include <HTTPClient.h>
#include <WiFiClientSecure.h>
#include <SPI.h>
#include <MFRC522.h>
#include <ArduinoJson.h>
#include "rfid_enroll_config.h"

#define SS_PIN 5
#define RST_PIN 22
#define SCK_PIN 18
#define MISO_PIN 19
#define MOSI_PIN 23
#define PIN_GREEN 25
#define PIN_RED 26
#define PIN_BUZZER 27

MFRC522 mfrc522(SS_PIN, RST_PIN);

String lastUid = "";
unsigned long lastPostMs = 0;

bool usesTls() {
  return API_PORT == 443;
}

void setLed(int pin, bool on) {
  digitalWrite(pin, on ? HIGH : LOW);
}

void beep(int times, int ms) {
  for (int i = 0; i < times; i++) {
    digitalWrite(PIN_BUZZER, HIGH);
    delay(ms);
    digitalWrite(PIN_BUZZER, LOW);
    if (i + 1 < times) delay(80);
  }
}

String uidToHex(MFRC522::Uid &uid) {
  String out = "";
  for (byte i = 0; i < uid.size; i++) {
    if (uid.uidByte[i] < 0x10) out += "0";
    out += String(uid.uidByte[i], HEX);
  }
  out.toUpperCase();
  return out;
}

void releaseCard() {
  mfrc522.PICC_HaltA();
  mfrc522.PCD_StopCrypto1();
}

void wakeReader() {
  mfrc522.PCD_Init();
  mfrc522.PCD_AntennaOn();
}

void connectWifi() {
  if (WiFi.status() == WL_CONNECTED) {
    return;
  }

  Serial.printf("WiFi connecting to %s\n", WIFI_SSID);
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

  unsigned long started = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - started < 20000UL) {
    delay(250);
    Serial.print(".");
  }
  Serial.println();

  if (WiFi.status() == WL_CONNECTED) {
    Serial.print("WiFi OK ");
    Serial.println(WiFi.localIP());
  } else {
    Serial.println("WiFi failed. Check WIFI_SSID in rfid_enroll_config.h.");
  }
}

void preparePost(HTTPClient &http) {
  http.setReuse(false);
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Connection", "close");
  http.addHeader("X-RFID-TOKEN", RFID_API_TOKEN);
  http.setConnectTimeout(12000);
  http.setTimeout(12000);
}

bool postEnrollment(const String &uid) {
  if (WiFi.status() != WL_CONNECTED) {
    return false;
  }

  StaticJsonDocument<96> body;
  body["uid"] = uid;
  String payload;
  serializeJson(body, payload);

  Serial.printf("POST %s://%s:%d/api/rfid/enroll uid=%s\n",
                usesTls() ? "https" : "http", API_HOST, API_PORT, uid.c_str());

  HTTPClient http;
  int code = -1;
  String response;

  if (usesTls()) {
    WiFiClientSecure client;
    client.setInsecure();
    client.setHandshakeTimeout(12);
    if (!http.begin(client, API_HOST, API_PORT, "/api/rfid/enroll", true)) {
      Serial.println("HTTPS begin failed");
      return false;
    }
    preparePost(http);
    code = http.POST(payload);
    if (code > 0) response = http.getString();
    http.end();
  } else {
    WiFiClient client;
    if (!http.begin(client, API_HOST, API_PORT, "/api/rfid/enroll", false)) {
      Serial.println("HTTP begin failed");
      return false;
    }
    preparePost(http);
    code = http.POST(payload);
    if (code > 0) response = http.getString();
    http.end();
  }

  Serial.printf("HTTP %d: %s\n", code, response.c_str());
  if (code != 200) return false;

  StaticJsonDocument<256> doc;
  if (deserializeJson(doc, response)) return false;
  return doc["ok"] | false;
}

void setup() {
  Serial.begin(115200);
  delay(200);
  Serial.println();
  Serial.println("=== UID register — visitors and delivery riders ===");
  Serial.println("Tap a card. Then press Assign on that person's page.");

  pinMode(PIN_GREEN, OUTPUT);
  pinMode(PIN_RED, OUTPUT);
  pinMode(PIN_BUZZER, OUTPUT);
  setLed(PIN_GREEN, false);
  setLed(PIN_RED, false);
  digitalWrite(PIN_BUZZER, LOW);

  SPI.begin(SCK_PIN, MISO_PIN, MOSI_PIN, SS_PIN);
  mfrc522.PCD_Init();
  mfrc522.PCD_AntennaOn();
  connectWifi();
}

void loop() {
  if (WiFi.status() != WL_CONNECTED) {
    if (millis() - lastPostMs > 8000UL) {
      lastPostMs = millis();
      connectWifi();
    }
    delay(50);
    return;
  }

  if (!mfrc522.PICC_IsNewCardPresent() || !mfrc522.PICC_ReadCardSerial()) {
    delay(40);
    return;
  }

  String uid = uidToHex(mfrc522.uid);
  releaseCard();
  wakeReader();

  if (uid.length() < 6) {
    Serial.println("Ignored short UID");
    return;
  }

  if (uid == lastUid && millis() - lastPostMs < SAME_UID_COOLDOWN_MS) {
    return;
  }

  Serial.print("UID: ");
  Serial.println(uid);

  bool saved = postEnrollment(uid);
  lastUid = uid;
  lastPostMs = millis();

  if (saved) {
    setLed(PIN_GREEN, true);
    beep(1, 60);
    delay(180);
    setLed(PIN_GREEN, false);
    Serial.println("UID saved. Assign it to the visitor or delivery rider on the website.");
  } else {
    setLed(PIN_RED, true);
    beep(2, 90);
    delay(200);
    setLed(PIN_RED, false);
    Serial.println("Card was read, but the website did not save the UID.");
  }
}
