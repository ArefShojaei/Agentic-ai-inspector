// stub آردوینو — برای تست برنامه‌های سیمرغ روی PC (بدون سخت‌افزار)
// این فایل به‌صورت شرطی include می‌شود؛ روی سخت‌افزار واقعی Arduino.h خودش را دارد.
// استفاده: g++ -DSIMORGH_STUB -I stubs program.cpp stubs/arduino_stub.cpp -o prog

#pragma once
#ifndef SIMORGH_STUB_H
#define SIMORGH_STUB_H

#include <cstdio>
#include <cstdlib>
#include <cstdint>
#include <string>
#include <map>
#include <chrono>

// ---------- ثابت‌های آردوینو ----------
#define HIGH 1
#define LOW 0
#define INPUT 0
#define OUTPUT 1
#define INPUT_PULLUP 2
#define RISING 3
#define FALLING 4
#define CHANGE 5
#define A0 14
#define A1 15
#define A2 16

// ---------- API آردوینو (شبیه‌سازی‌شده) ----------
// مقادیر پین‌ها و خروجی سریال در حافظه شبیه‌سازی می‌شوند

inline std::map<int, int>& sim_pin_states() {
    static std::map<int, int> states;
    return states;
}

inline unsigned long millis() {
    using namespace std::chrono;
    static auto start = steady_clock::now();
    return (unsigned long)duration_cast<milliseconds>(steady_clock::now() - start).count();
}

inline unsigned long micros() {
    using namespace std::chrono;
    static auto start = steady_clock::now();
    return (unsigned long)duration_cast<microseconds>(steady_clock::now() - start).count();
}

inline void delay(unsigned long ms) {
    // در stub: فقط نمایش؛ واقعاً منتظر نمی‌مانیم تا تست سریع باشد
    (void)ms;
}

inline void delayMicroseconds(unsigned long us) { (void)us; }

inline void pinMode(int pin, int mode) {
    sim_pin_states()[pin * 10 + 0] = mode;  // حالت در slot 0
}

inline void digitalWrite(int pin, int value) {
    sim_pin_states()[pin * 10 + 1] = value;  // مقدار در slot 1
    // نمایش تغییر پین (مثل LED روی برد)
    printf("[PIN %d] = %s\n", pin, value ? "HIGH" : "LOW");
}

inline int digitalRead(int pin) {
    return sim_pin_states()[pin * 10 + 1];
}

inline int analogRead(int pin) {
    // مقدار شبیه‌سازی‌شده: با اسکریپت تست قابل تزریق است
    return sim_pin_states().count(pin * 10 + 2) ? sim_pin_states()[pin * 10 + 2] : 512;
}

inline void analogWrite(int pin, int value) {
    sim_pin_states()[pin * 10 + 2] = value;
}

inline long map(long x, long in_min, long in_max, long out_min, long out_max) {
    return (x - in_min) * (out_max - out_min) / (in_max - in_min) + out_min;
}

inline long random(long min, long max) {
    return min + std::rand() % (max - min);
}

inline long random(long max) { return random(0, max); }

inline void randomSeed(unsigned long seed) { std::srand((unsigned)seed); }

// ---------- سریال ----------
struct SerialStub {
    void begin(unsigned long baud) {
        printf("[Serial] begin %lu baud\n", baud);
    }
    void println(const char* s) { printf("%s\n", s); }
    void println(const std::string& s) { printf("%s\n", s.c_str()); }
    void println(int v) { printf("%d\n", v); }
    void println(long v) { printf("%ld\n", v); }
    void println(float v) { printf("%.6f\n", v); }
    void println(double v) { printf("%.6f\n", v); }
    void println() { printf("\n"); }
    void print(const char* s) { printf("%s", s); }
    void print(int v) { printf("%d", v); }
    void print(float v) { printf("%.6f", v); }
};
inline SerialStub Serial;

// stub نیاز به main دارد — setup/loop را اینجا forward declare می‌کنیم تا
// فایل برنامه (که بعد از include تعریفشان می‌کند) آن‌ها را تأمین کند.
#ifdef SIMORGH_STUB_MAIN
void setup();
void loop();
#endif

#endif  // SIMORGH_STUB_H
