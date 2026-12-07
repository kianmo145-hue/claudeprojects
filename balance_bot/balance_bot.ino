/*
 * Self-balancing robot with self-righting arm
 * Board : ESP32-S3 (Arduino core 3.x)
 * Parts : MPU6050 (I2C), TB6612FNG motor driver, 2x DC gear motors,
 *         servo (stand-up arm), HC-SR04 ultrasonic, TTP223 touch.
 *
 * Serial commands (115200), e.g. "p60" sets Kp=60:
 *   p<val> Kp   i<val> Ki   d<val> Kd   s<val> speed-loop gain
 *   o<val> angle offset (deg)   v  toggle telemetry
 *   b  balance   x  stop   u  stand up   w  toggle wander (obstacle avoid)
 */
#include <Wire.h>

// ---------------- Pins ----------------
#define PIN_SDA    8
#define PIN_SCL    9
#define PIN_PWMA   4   // left motor
#define PIN_AIN1   5
#define PIN_AIN2   6
#define PIN_PWMB   7   // right motor
#define PIN_BIN1  15
#define PIN_BIN2  16
#define PIN_STBY  17
#define PIN_SERVO 18
#define PIN_TRIG  10
#define PIN_ECHO  11   // HC-SR04 echo is 5V -> use a divider (1k/2k) to 3.3V!
#define PIN_TOUCH 12

// ---------------- Mounting / hardware settings ----------------
// MPU6050 mounted flat on the chassis when robot is upright:
// X axis = forward, Z axis = up. Lean forward must give POSITIVE angle,
// otherwise flip ANGLE_SIGN.
const float ANGLE_SIGN  = 1.0f;
const bool  MOTOR_L_REV = false;   // flip if a wheel turns the wrong way
const bool  MOTOR_R_REV = false;

const int PWM_FREQ = 20000;
const int PWM_BITS = 10;
const int PWM_MAX  = 1023;
const int MIN_PWM  = 70;           // motor dead-band compensation

// Servo arm (pushes the body up when lying on the phone side)
const int SERVO_REST = 15;         // degrees, arm folded
const int SERVO_PUSH = 165;        // degrees, arm fully extended

// ---------------- Control gains (tune via Serial) ----------------
float Kp = 60.0f;      // PWM per degree
float Ki = 0.0f;       // PWM per degree*second
float Kd = 1.5f;       // PWM per deg/s
float Ks = 0.0f;       // speed loop: degrees of lean per unit speed estimate
float angleOffset = 0.0f;  // balance point (deg)

const float FALL_ANGLE  = 50.0f;   // beyond this -> fallen
const float CATCH_ANGLE = 20.0f;   // during stand-up, start balancing here
const bool  AUTO_STANDUP = true;

// Wheel "kick" (used if the arm alone did not get it up)
const int KICK_PWM    = 1023;
const int KICK_MS     = 180;
const int KICK_BRAKE_MS = 120;

// Wander / obstacle avoidance
const float WANDER_LEAN = 1.5f;    // deg of forward lean to drive
const float OBSTACLE_CM = 25.0f;
const int   TURN_PWM    = 180;

// ---------------- State ----------------
enum State { IDLE, BALANCE, FALLEN, STANDUP };
State state = IDLE;
uint32_t stateStart = 0;

float angle = 0, gyroRate = 0, gyroBias = 0;
float integ = 0, speedEst = 0;
bool telemetry = false, wander = false;
uint32_t turnUntil = 0;
int turnDir = 1;

volatile uint32_t echoStart = 0, echoDur = 0;
volatile bool echoNew = false;
float distanceCm = 999;

// ---------------- MPU6050 ----------------
const uint8_t MPU = 0x68;
void mpuWrite(uint8_t reg, uint8_t val) {
  Wire.beginTransmission(MPU); Wire.write(reg); Wire.write(val); Wire.endTransmission();
}
bool mpuRead(int16_t &ax, int16_t &az, int16_t &gy) {
  Wire.beginTransmission(MPU); Wire.write(0x3B);
  if (Wire.endTransmission(false) != 0) return false;
  if (Wire.requestFrom(MPU, (uint8_t)14) != 14) return false;
  uint8_t b[14];
  for (int i = 0; i < 14; i++) b[i] = Wire.read();
  ax = (b[0] << 8) | b[1];
  az = (b[4] << 8) | b[5];
  gy = (b[10] << 8) | b[11];
  return true;
}
void mpuInit() {
  mpuWrite(0x6B, 0x00);  // wake
  mpuWrite(0x1A, 0x03);  // DLPF ~44Hz
  mpuWrite(0x1B, 0x08);  // gyro +-500 dps (65.5 LSB/dps)
  mpuWrite(0x1C, 0x08);  // accel +-4g
  delay(100);
  // gyro calibration: keep robot still
  long sum = 0; int n = 0;
  for (int i = 0; i < 500; i++) {
    int16_t ax, az, gy;
    if (mpuRead(ax, az, gy)) { sum += gy; n++; }
    delay(2);
  }
  gyroBias = n ? (float)sum / n : 0;
  int16_t ax, az, gy;
  mpuRead(ax, az, gy);
  angle = ANGLE_SIGN * atan2f((float)ax, (float)az) * RAD_TO_DEG;
}
void updateIMU(float dt) {
  int16_t ax, az, gy;
  if (!mpuRead(ax, az, gy)) return;
  float accAngle = ANGLE_SIGN * atan2f((float)ax, (float)az) * RAD_TO_DEG;
  // gyro Y sign: with X forward/Z up, leaning forward is negative Y rotation
  gyroRate = -ANGLE_SIGN * ((float)gy - gyroBias) / 65.5f;
  angle = 0.985f * (angle + gyroRate * dt) + 0.015f * accAngle;
}

// ---------------- Motors / servo ----------------
void motorRaw(int pwmPin, int in1, int in2, int v, bool rev) {
  if (rev) v = -v;
  v = constrain(v, -PWM_MAX, PWM_MAX);
  if (v > 0)      { digitalWrite(in1, HIGH); digitalWrite(in2, LOW); }
  else if (v < 0) { digitalWrite(in1, LOW);  digitalWrite(in2, HIGH); }
  else            { digitalWrite(in1, LOW);  digitalWrite(in2, LOW); }
  ledcWrite(pwmPin, abs(v));
}
int deadband(float v) {
  if (fabsf(v) < 1.0f) return 0;
  int s = v > 0 ? 1 : -1;
  return s * (MIN_PWM + (int)(fabsf(v) * (PWM_MAX - MIN_PWM) / PWM_MAX));
}
void drive(float left, float right) {
  digitalWrite(PIN_STBY, HIGH);
  motorRaw(PIN_PWMA, PIN_AIN1, PIN_AIN2, deadband(left),  MOTOR_L_REV);
  motorRaw(PIN_PWMB, PIN_BIN1, PIN_BIN2, deadband(right), MOTOR_R_REV);
}
void motorsOff() {
  motorRaw(PIN_PWMA, PIN_AIN1, PIN_AIN2, 0, false);
  motorRaw(PIN_PWMB, PIN_BIN1, PIN_BIN2, 0, false);
  digitalWrite(PIN_STBY, LOW);
}
void servoWrite(float deg) {
  deg = constrain(deg, 0, 180);
  uint32_t us = 500 + (uint32_t)(deg * 2000.0f / 180.0f);
  ledcWrite(PIN_SERVO, us * 16383UL / 20000UL);
}

// ---------------- Ultrasonic (non-blocking) ----------------
void IRAM_ATTR echoISR() {
  if (digitalRead(PIN_ECHO)) echoStart = micros();
  else { echoDur = micros() - echoStart; echoNew = true; }
}
void updateDistance() {
  static uint32_t last = 0;
  if (echoNew) {
    echoNew = false;
    float d = echoDur / 58.0f;
    if (d > 2 && d < 400) distanceCm = d;
  }
  if (millis() - last >= 60) {
    last = millis();
    digitalWrite(PIN_TRIG, HIGH); delayMicroseconds(10); digitalWrite(PIN_TRIG, LOW);
  }
}

// ---------------- State helpers ----------------
void setState(State s) {
  state = s; stateStart = millis();
  integ = 0; speedEst = 0;
  if (s != STANDUP) servoWrite(SERVO_REST);
  if (s == IDLE || s == FALLEN) motorsOff();
  Serial.printf("state -> %d\n", (int)s);
}

// ---------------- Touch ----------------
void updateTouch() {
  static bool prev = false; static uint32_t downAt = 0;
  bool t = digitalRead(PIN_TOUCH);
  if (t && !prev) downAt = millis();
  if (!t && prev) {
    uint32_t held = millis() - downAt;
    if (held > 1000) { wander = !wander; Serial.printf("wander %d\n", wander); }
    else if (held > 30) {
      if (state == BALANCE) setState(IDLE);
      else if (fabsf(angle) < CATCH_ANGLE) setState(BALANCE);
      else setState(STANDUP);
    }
  }
  prev = t;
}

// ---------------- Serial tuning ----------------
void updateSerial() {
  if (!Serial.available()) return;
  String s = Serial.readStringUntil('\n'); s.trim();
  if (!s.length()) return;
  char c = s[0]; float v = s.substring(1).toFloat();
  switch (c) {
    case 'p': Kp = v; break;
    case 'i': Ki = v; break;
    case 'd': Kd = v; break;
    case 's': Ks = v; break;
    case 'o': angleOffset = v; break;
    case 'v': telemetry = !telemetry; break;
    case 'b': setState(BALANCE); break;
    case 'x': setState(IDLE); break;
    case 'u': setState(STANDUP); break;
    case 'w': wander = !wander; break;
  }
  Serial.printf("Kp=%.2f Ki=%.2f Kd=%.2f Ks=%.2f off=%.2f wander=%d\n",
                Kp, Ki, Kd, Ks, angleOffset, wander);
}

// ---------------- Balance controller ----------------
void balanceStep(float dt) {
  float lean = 0, turn = 0;
  if (wander) {
    if (millis() < turnUntil) turn = TURN_PWM * turnDir;
    else if (distanceCm < OBSTACLE_CM) {
      turnUntil = millis() + 700; turnDir = (random(2) ? 1 : -1);
    } else lean = WANDER_LEAN;
  }
  float target = angleOffset + lean - Ks * speedEst;
  float err = angle - target;
  integ = constrain(integ + err * dt, -50.0f, 50.0f);
  float out = Kp * err + Ki * integ + Kd * gyroRate;
  out = constrain(out, -PWM_MAX, PWM_MAX);
  speedEst = 0.97f * speedEst + 0.03f * (out / PWM_MAX);
  drive(out + turn, out - turn);
}

void standupStep() {
  uint32_t t = millis() - stateStart;
  // Phase 1 (0-800ms): sweep the arm out slowly
  if (t < 800) {
    motorsOff();
    servoWrite(SERVO_REST + (SERVO_PUSH - SERVO_REST) * (t / 800.0f));
  }
  // Phase 2: wheel kick to help the last part (drive toward the fall side, then brake)
  else if (t < 800 + KICK_MS) {
    int dir = angle > 0 ? 1 : -1;
    drive(dir * KICK_PWM, dir * KICK_PWM);
  } else if (t < 800 + KICK_MS + KICK_BRAKE_MS) {
    int dir = angle > 0 ? 1 : -1;
    drive(-dir * KICK_PWM, -dir * KICK_PWM);
  } else if (t > 2500) {
    Serial.println("stand-up failed");
    setState(FALLEN);
    return;
  } else {
    motorsOff();
  }
  if (fabsf(angle - angleOffset) < CATCH_ANGLE) {
    servoWrite(SERVO_REST);
    setState(BALANCE);
  }
}

// ---------------- Setup / loop ----------------
void setup() {
  Serial.begin(115200);
  pinMode(PIN_AIN1, OUTPUT); pinMode(PIN_AIN2, OUTPUT);
  pinMode(PIN_BIN1, OUTPUT); pinMode(PIN_BIN2, OUTPUT);
  pinMode(PIN_STBY, OUTPUT);
  pinMode(PIN_TRIG, OUTPUT); pinMode(PIN_ECHO, INPUT);
  pinMode(PIN_TOUCH, INPUT);
  ledcAttach(PIN_PWMA, PWM_FREQ, PWM_BITS);
  ledcAttach(PIN_PWMB, PWM_FREQ, PWM_BITS);
  ledcAttach(PIN_SERVO, 50, 14);
  servoWrite(SERVO_REST);
  motorsOff();
  attachInterrupt(digitalPinToInterrupt(PIN_ECHO), echoISR, CHANGE);

  Wire.begin(PIN_SDA, PIN_SCL, 400000);
  Serial.println("Calibrating gyro - keep the robot still...");
  mpuInit();
  Serial.println("Ready. Touch = balance/stand-up, long touch = wander.");
  setState(IDLE);
}

void loop() {
  static uint32_t last = micros();
  uint32_t now = micros();
  if (now - last < 5000) { updateSerial(); updateTouch(); updateDistance(); return; }
  float dt = (now - last) * 1e-6f;   // ~200 Hz control loop
  last = now;

  updateIMU(dt);

  switch (state) {
    case IDLE: break;
    case BALANCE:
      if (fabsf(angle - angleOffset) > FALL_ANGLE) setState(FALLEN);
      else balanceStep(dt);
      break;
    case FALLEN:
      if (AUTO_STANDUP && millis() - stateStart > 2000 && fabsf(gyroRate) < 5)
        setState(STANDUP);
      break;
    case STANDUP: standupStep(); break;
  }

  static uint32_t lastPrint = 0;
  if (telemetry && millis() - lastPrint > 100) {
    lastPrint = millis();
    Serial.printf("ang=%.1f gyro=%.1f dist=%.0f state=%d\n", angle, gyroRate, distanceCm, (int)state);
  }
}
