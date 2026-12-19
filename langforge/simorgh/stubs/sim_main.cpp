// main شبیه‌ساز سیمرغ روی PC — با g++ به برنامهٔ تولیدشده لینک می‌شود:
//   g++ -DSIMORGH_STUB_MAIN -I stubs program.cpp stubs/sim_main.cpp -o program
#include "arduino_stub.h"
#include <cstdio>

#ifdef SIMORGH_STUB_MAIN

int main() {
    printf("=== شبیه‌ساز سیمرغ (stub) — ۳ تکرار loop ===\n");
    setup();
    for (int i = 0; i < 3; i++) {
        loop();
    }
    printf("=== پایان شبیه‌سازی ===\n");
    return 0;
}

#endif
