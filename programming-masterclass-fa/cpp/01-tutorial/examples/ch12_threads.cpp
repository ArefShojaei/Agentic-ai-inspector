// ch12_threads.cpp — فصل ۱۲: thread، data race، mutex/lock_guard، atomic، async
// Compile: g++ -Wall -Wextra -std=c++20 -pthread ch12_threads.cpp -o ch12

#include <atomic>
#include <chrono>
#include <future>
#include <iostream>
#include <mutex>
#include <thread>
#include <vector>

int main() {
    // --- ۱. data race را با چشم ببینیم (خروجی معمولاً خراب است!) ---
    // ⚠️ این بخش عمداً «غیر امن» است تا مشکل را نشان بدهد؛ در کد واقعی نکنید.
    {
        int unsafe = 0;
        std::thread t1([&] { for (int i = 0; i < 500'000; ++i) ++unsafe; });
        std::thread t2([&] { for (int i = 0; i < 500'000; ++i) ++unsafe; });
        t1.join(); t2.join();
        std::cout << "بدون sync: " << unsafe << " ( انتظار: 1000000 — UB!)\n";
    }

    // --- ۲. با mutex + lock_guard (RAII) ---
    {
        std::mutex m;
        int safe = 0;
        auto worker = [&] {
            for (int i = 0; i < 500'000; ++i) {
                std::lock_guard<std::mutex> lk(m);   // قفلِ RAII — در dtor باز می‌شود
                ++safe;
            }
        };
        std::thread t1(worker), t2(worker);
        t1.join(); t2.join();
        std::cout << "با mutex: " << safe << " ✅\n";
    }

    // --- ۳. atomic: بدون قفل، برای شمارنده/فلگ ---
    {
        std::atomic<int> counter{0};
        std::thread t1([&] { for (int i = 0; i < 500'000; ++i) ++counter; });
        std::thread t2([&] { for (int i = 0; i < 500'000; ++i) ++counter; });
        t1.join(); t2.join();
        std::cout << "با atomic: " << counter << " ✅ (lock-free RMW)\n";
    }

    // --- ۴. async/future: «thread با نتیجه» ---
    {
        auto heavy = [](int n) {
            long long s = 0;
            for (int i = 1; i <= n; ++i) s += i;
            return s;
        };
        auto fut = std::async(std::launch::async, heavy, 1'000'000);
        std::cout << "در همین حین main کار دیگری می‌کند...\n";
        std::cout << "future result: " << fut.get() << '\n';   // منتظر نتیجه می‌ماند
    }

    // --- ۵. hardware concurrency ---
    std::cout << "threadهای سخت‌افزاری: " << std::thread::hardware_concurrency() << '\n';
    return 0;
}
