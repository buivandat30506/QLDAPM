#include <DHT.h>
#include <Wire.h>
#include <Adafruit_BMP085.h>
#include <LiquidCrystal_I2C.h>
#include "policy.h"

// Wiring retained from Wokwi project 476414805204018177.
// This local profile replaces its historical thresholds; no backend bridge.
DHT dht(4, DHT22);
Adafruit_BMP085 bmp;
LiquidCrystal_I2C lcd(0x27, 16, 2);
bool bmpReady = false;
const int ledDht = 23, ledBmp = 19, ledDistance = 2, ledWet = 15;
const int trigPin = 5, echoPin = 18, wetPin = 34;

void jsonNumber(float value, int digits) {
  if (isfinite(value)) Serial.print(value, digits);
  else Serial.print("null");
}

void setup() {
  Serial.begin(115200);
  Wire.begin(21, 22);
  analogReadResolution(12);
  pinMode(ledDht, OUTPUT); pinMode(ledBmp, OUTPUT);
  pinMode(ledDistance, OUTPUT); pinMode(ledWet, OUTPUT);
  pinMode(trigPin, OUTPUT); pinMode(echoPin, INPUT);
  lcd.init(); lcd.backlight();
  dht.begin(); bmpReady = bmp.begin();
  delay(IOT_SAMPLE_MS);
}

void loop() {
  float temperature = dht.readTemperature();
  float humidity = dht.readHumidity();
  // Retry initialization after a disconnected sensor; never treat it as normal.
  if (!bmpReady) bmpReady = bmp.begin();
  float pressure = bmpReady ? bmp.readPressure() / 100.0f : NAN;
  int wetAdc = analogRead(wetPin);
  digitalWrite(trigPin, LOW); delayMicroseconds(2);
  digitalWrite(trigPin, HIGH); delayMicroseconds(10);
  digitalWrite(trigPin, LOW);
  unsigned long duration = pulseIn(echoPin, HIGH, 30000UL);
  float distance = duration ? duration * 0.034f / 2.0f : NAN;
  IotState s = iot_evaluate(temperature, humidity, pressure, distance, wetAdc, bmpReady);
  digitalWrite(ledDht, s.environment_alert || s.dht_error);
  digitalWrite(ledBmp, s.bmp_error);
  digitalWrite(ledDistance, s.obstacle_alert || s.distance_error);
  digitalWrite(ledWet, s.wet_alert || s.wet_error);
  lcd.setCursor(0, 0); lcd.print("IOT ENV DEMO    ");
  lcd.setCursor(0, 1); lcd.print("                ");
  lcd.setCursor(0, 1); lcd.print(iot_status(s));

  // JSON Lines, one sample per line; elapsed time is not an absolute UTC time.
  Serial.print("{\"profile\":\"IOT-ENV-2026-11-28\",\"device_id\":\"ENV-01\",\"uptime_ms\":");
  Serial.print(millis());
  Serial.print(",\"temperature_c\":"); jsonNumber(s.dht_error ? NAN : temperature, 2);
  Serial.print(",\"humidity_rh\":"); jsonNumber(s.dht_error ? NAN : humidity, 2);
  Serial.print(",\"pressure_hpa\":"); jsonNumber(s.bmp_error ? NAN : pressure, 2);
  Serial.print(",\"distance_cm\":"); jsonNumber(s.distance_error ? NAN : distance, 2);
  Serial.print(",\"wet_adc\":"); Serial.print(wetAdc);
  Serial.print(",\"wet_percent\":"); jsonNumber(wetAdc * 100.0f / IOT_ADC_MAX, 2);
  Serial.print(",\"environment_alert\":"); Serial.print(s.environment_alert ? "true" : "false");
  Serial.print(",\"obstacle_alert\":"); Serial.print(s.obstacle_alert ? "true" : "false");
  Serial.print(",\"wet_alert\":"); Serial.print(s.wet_alert ? "true" : "false");
  Serial.print(",\"sensor_error\":"); Serial.print(s.sensor_error ? "true" : "false");
  Serial.print(",\"status\":\""); Serial.print(iot_status(s)); Serial.println("\"}");
  delay(IOT_SAMPLE_MS);
}
