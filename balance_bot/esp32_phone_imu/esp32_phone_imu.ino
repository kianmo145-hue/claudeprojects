/*
 * Self-balancing robot - PHONE AS IMU over USB Type-C
 * Board : ESP32-S3 (Arduino core 3.x), "USB CDC On Boot: Enabled"
 * Phone : Android app (android_app/) sends gyro+accel ~200-400 Hz over USB.
 *
 * Phone mounting: PORTRAIT, standing upright when the robot is upright,
 * screen perpendicular to the driving direction (like in the video).
 *   angle = atan2(accZ, accY), rate = gyroX
 * Lean toward the screen side must give POSITIVE angle, else ANGLE_SIGN = -1.
 *
 * Ports:
 *   Serial  (native USB port, "USB")  -> phone (data + "#..." commands)
 *   Serial0 (UART port, "COM")        -> PC debug / tuning (optional)
 *
 * Commands (from PC on Serial0, or from the phone app as "#p60"):
 *   p<val> Kp   i<val> Ki   d<val> Kd   s<val> speed-loop gain
 *   o<val> angle offset   v telemetry   b balance   x stop   u stand up   w wander
 */

#define DBG Serial0

// ---------------- Pins ----------------
#define PIN_PWMA   4   // left motor
#define PIN_AIN1   5
#define PIN_AIN2   6
#define PIN_PWMB   7   // right motor
#define PIN_BIN1  15
#define PIN_BIN2  16
#define PIN_STBY  17
#define PIN_SERVO 18
#define PIN_TRIG  10
#define PIN_ECHO  11   // HC-SR04 echo is 5V -> divider (1k/2k) to 3.3V!
#define PIN_TOUCH 12

// ---------------- Settings ----------------
const float ANGLE_SIGN  = 1.0f;
const bool  MOTOR_L_REV = false;
const bool  MOTOR_R_REV = false;

const int PWM_FREQ = 20000;
const int PWM_BITS = 10;
const int PWM_MAX  = 1023;
const int MIN_PWM  = 70;

const int SERVO_REST = 15;
const int SERVO_PUSH = 165;

float Kp = 60.0f, Ki = 0.0f, Kd = 1.5f, Ks = 0.0f;
float angleOffset = 0.0f;

const float FALL_ANGLE  = 50.0f;
const float CATCH_ANGLE = 20.0f;
const bool  AUTO_STANDUP = true;

const int KICK_PWM = 1023, KICK_MS = 180, KICK_BRAKE_MS = 120;

const float WANDER_LEAN = 1.5f;
const float OBSTACLE_CM = 25.0f;
const int   TURN_PWM    = 180;

// Phone link safety
const uint32_t IMU_TIMEOUT_US = 60000;  // no data for 60 ms -> motors off
const uint32_t EXTRAP_MAX_US  = 30000;  // predict angle at most 30 ms ahead

// ---------------- State ----------------
enum State { IDLE, BALANCE, FALLEN, STANDUP, LOST };
State state = IDLE;
uint32_t stateStart = 0;

float angle = 0, gyroRate = 0;
bool imuValid = false;
uint32_t lastImuStamp = 0;     // phone timestamp (us)
uint32_t lastImuRx = 0;        // ESP micros() when packet arrived
uint32_t packets = 0, badPackets = 0;

float integ = 0, speedEst = 0;
bool telemetry = false, wander = false;
uint32_t turnUntil = 0;
int turnDir = 1;

volatile uint32_t echoStart = 0, echoDur = 0;
volatile bool echoNew = false;
float distanceCm = 999;

// ---------------- Phone IMU ----------------
void onImu(uint32_t stamp, float ax, float ay, float az, float gx, float gy, float gz) {
  float accAngle = ANGLE_SIGN * atan2f(az, ay) * RAD_TO_DEG;
  gyroRate = ANGLE_SIGN * gx * RAD_TO_DEG;
  float dt = (uint32_t)(stamp - lastImuStamp) * 1e-6f;   // phone clock: no USB jitter
  if (!imuValid || dt <= 0 || dt > 0.1f) angle = accAngle;
  else angle = 0.98f * (angle + gyroRate * dt) + 0.02f * accAngle;
  lastImuStamp = stamp;
  lastImuRx = micros();
  imuValid = true;
  packets++;
}

// Best estimate of the angle *now*: last angle + gyro * time since it arrived
float angleNow() {
  uint32_t age = micros() - lastImuRx;
  if (age > EXTRAP_MAX_US) age = EXTRAP_MAX_US;
  return angle + gyroRate * age * 1e-6f;
}
bool imuAlive() { return imuValid && (micros() - lastImuRx) < IMU_TIMEOUT_US; }

void handleCmd(String s);

// Packet: AA 55 | u32 stamp_us | f32 ax ay az gx gy gz | u8 xor(bytes 2..29)  = 31 bytes
// Text commands: '#' ... '\n'
void updateUsb() {
  static uint8_t buf[31];
  static int idx = 0;
  static bool inCmd = false;
  static String cmd;
  while (Serial.available()) {
    uint8_t c = Serial.read();
    if (inCmd) {
      if (c == '\n') { inCmd = false; handleCmd(cmd); cmd = ""; }
      else if (cmd.length() < 32) cmd += (char)c;
      continue;
    }
    if (idx == 0) {
      if (c == 0xAA) buf[idx++] = c;
      else if (c == '#') { inCmd = true; cmd = ""; }
    } else if (idx == 1) {
      if (c == 0x55) buf[idx++] = c; else idx = (c == 0xAA) ? 1 : 0;
    } else {
      buf[idx++] = c;
      if (idx == 31) {
        idx = 0;
        uint8_t x = 0;
        for (int i = 2; i < 30; i++) x ^= buf[i];
        if (x != buf[30]) { badPackets++; continue; }
        uint32_t stamp; float v[6];
        memcpy(&stamp, buf + 2, 4);
        memcpy(v, buf + 6, 24);
        onImu(stamp, v[0], v[1], v[2], v[3], v[4], v[5]);
      }
    }
  }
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

// ---------------- Ultrasonic ----------------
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

// ---------------- State ----------------
void setState(State s) {
  state = s; stateStart = millis();
  integ = 0; speedEst = 0;
  if (s != STANDUP) servoWrite(SERVO_REST);
  if (s == IDLE || s == FALLEN || s == LOST) motorsOff();
  DBG.printf("state -> %d\n", (int)s);
}

void startOrToggle() {
  if (!imuAlive()) { DBG.println("no phone data"); return; }
  if (state == BALANCE) setState(IDLE);
  else if (fabsf(angleNow() - angleOffset) < CATCH_ANGLE) setState(BALANCE);
  else setState(STANDUP);
}

void updateTouch() {
  static bool prev = false; static uint32_t downAt = 0;
  bool t = digitalRead(PIN_TOUCH);
  if (t && !prev) downAt = millis();
  if (!t && prev) {
    uint32_t held = millis() - downAt;
    if (held > 1000) { wander = !wander; DBG.printf("wander %d\n", wander); }
    else if (held > 30) startOrToggle();
  }
  prev = t;
}

void handleCmd(String s) {
  s.trim();
  if (!s.length()) return;
  char c = s[0]; float v = s.substring(1).toFloat();
  switch (c) {
    case 'p': Kp = v; break;
    case 'i': Ki = v; break;
    case 'd': Kd = v; break;
    case 's': Ks = v; break;
    case 'o': angleOffset = v; break;
    case 'v': telemetry = !telemetry; break;
    case 'b': if (imuAlive()) setState(BALANCE); break;
    case 'x': setState(IDLE); break;
    case 'u': if (imuAlive()) setState(STANDUP); break;
    case 'w': wander = !wander; break;
  }
  DBG.printf("Kp=%.2f Ki=%.2f Kd=%.2f Ks=%.2f off=%.2f wander=%d\n",
             Kp, Ki, Kd, Ks, angleOffset, wander);
}

void updateDebugSerial() {
  static String line;
  while (DBG.available()) {
    char c = DBG.read();
    if (c == '\n') { handleCmd(line); line = ""; }
    else if (line.length() < 32) line += c;
  }
}

// ---------------- Controllers ----------------
void balanceStep(float a, float dt) {
  float lean = 0, turn = 0;
  if (wander) {
    if (millis() < turnUntil) turn = TURN_PWM * turnDir;
    else if (distanceCm < OBSTACLE_CM) { turnUntil = millis() + 700; turnDir = random(2) ? 1 : -1; }
    else lean = WANDER_LEAN;
  }
  float target = angleOffset + lean - Ks * speedEst;
  float err = a - target;
  integ = constrain(integ + err * dt, -50.0f, 50.0f);
  float out = Kp * err + Ki * integ + Kd * gyroRate;
  out = constrain(out, -PWM_MAX, PWM_MAX);
  speedEst = 0.97f * speedEst + 0.03f * (out / PWM_MAX);
  drive(out + turn, out - turn);
}

void standupStep(float a) {
  uint32_t t = millis() - stateStart;
  int dir = a > 0 ? 1 : -1;
  if (t < 800) {                       // sweep arm out
    motorsOff();
    servoWrite(SERVO_REST + (SERVO_PUSH - SERVO_REST) * (t / 800.0f));
  } else if (t < 800 + KICK_MS) {      // wheel kick
    drive(dir * KICK_PWM, dir * KICK_PWM);
  } else if (t < 800 + KICK_MS + KICK_BRAKE_MS) {
    drive(-dir * KICK_PWM, -dir * KICK_PWM);
  } else if (t > 2500) {
    DBG.println("stand-up failed");
    setState(FALLEN);
    return;
  } else motorsOff();

  if (fabsf(a - angleOffset) < CATCH_ANGLE) { servoWrite(SERVO_REST); setState(BALANCE); }
}

// ---------------- Setup / loop ----------------
void setup() {
  Serial.begin(115200);            // USB CDC to phone (baud is ignored)
  Serial.setTxTimeoutMs(0);        // never block if the phone isn't reading
  DBG.begin(115200);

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

  DBG.println("Waiting for phone IMU over USB...");
  setState(IDLE);
}

void loop() {
  updateUsb();
  updateDebugSerial();
  updateTouch();
  updateDistance();

  static uint32_t last = micros();
  uint32_t now = micros();
  if (now - last < 5000) return;     // 200 Hz control loop
  float dt = (now - last) * 1e-6f;
  last = now;

  // Safety: phone stopped sending -> stop motors
  if (!imuAlive()) {
    if (state == BALANCE || state == STANDUP) setState(LOST);
    return;
  }
  float a = angleNow();

  switch (state) {
    case IDLE: break;
    case LOST:  // data is back
      setState(fabsf(a - angleOffset) > FALL_ANGLE ? FALLEN : IDLE);
      break;
    case BALANCE:
      if (fabsf(a - angleOffset) > FALL_ANGLE) setState(FALLEN);
      else balanceStep(a, dt);
      break;
    case FALLEN:
      if (AUTO_STANDUP && millis() - stateStart > 2000 && fabsf(gyroRate) < 5) setState(STANDUP);
      break;
    case STANDUP: standupStep(a); break;
  }

  static uint32_t lastPrint = 0, lastPk = 0;
  if (telemetry && millis() - lastPrint > 500) {
    lastPrint = millis();
    DBG.printf("ang=%.1f gyro=%.1f rate=%luHz bad=%lu dist=%.0f state=%d\n",
               a, gyroRate, (packets - lastPk) * 2, badPackets, distanceCm, (int)state);
    lastPk = packets;
  }
}
