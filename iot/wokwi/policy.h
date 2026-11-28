#ifndef AIRLINE_IOT_POLICY_H
#define AIRLINE_IOT_POLICY_H
#include <math.h>

/* Project simulation profile IOT-ENV-2026-11-28.
 * RH: EPA indoor moisture guidance. 35 C, 20 cm and 50% are project choices.
 * Pressure limits describe the BMP180 measurement domain, not weather safety.
 */
#define IOT_TEMP_HIGH_C 35.0f
#define IOT_HUMIDITY_HIGH_RH 60.0f
#define IOT_PRESSURE_MIN_HPA 300.0f
#define IOT_PRESSURE_MAX_HPA 1100.0f
#define IOT_OBSTACLE_CM 20.0f
#define IOT_ADC_MAX 4095
#define IOT_WET_ADC 2048
#define IOT_SAMPLE_MS 2000

typedef struct {
  int dht_error, bmp_error, distance_error, wet_error;
  int environment_alert, obstacle_alert, wet_alert;
  int sensor_error, alert;
} IotState;

static inline IotState iot_evaluate(float temp_c, float humidity_rh,
    float pressure_hpa, float distance_cm, int wet_adc, int bmp_ready) {
  IotState s = {0};
  s.dht_error = !isfinite(temp_c) || !isfinite(humidity_rh)
    || temp_c < -40.0f || temp_c > 80.0f
    || humidity_rh < 0.0f || humidity_rh > 100.0f;
  s.bmp_error = !bmp_ready || !isfinite(pressure_hpa)
    || pressure_hpa < IOT_PRESSURE_MIN_HPA
    || pressure_hpa > IOT_PRESSURE_MAX_HPA;
  s.distance_error = !isfinite(distance_cm)
    || distance_cm < 2.0f || distance_cm > 400.0f;
  s.wet_error = wet_adc < 0 || wet_adc > IOT_ADC_MAX;
  s.environment_alert = !s.dht_error
    && (temp_c > IOT_TEMP_HIGH_C || humidity_rh >= IOT_HUMIDITY_HIGH_RH);
  s.obstacle_alert = !s.distance_error && distance_cm < IOT_OBSTACLE_CM;
  s.wet_alert = !s.wet_error && wet_adc >= IOT_WET_ADC;
  s.sensor_error = s.dht_error || s.bmp_error || s.distance_error || s.wet_error;
  s.alert = s.environment_alert || s.obstacle_alert || s.wet_alert;
  return s;
}

static inline const char *iot_status(IotState s) {
  return s.sensor_error ? "SENSOR_ERROR" : s.alert ? "ALERT" : "NORMAL";
}
#endif
