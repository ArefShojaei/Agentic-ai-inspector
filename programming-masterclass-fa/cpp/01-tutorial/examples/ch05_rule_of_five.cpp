// ch05_rule_of_five.cpp — فصل ۵: Rule of Five با منبع خام (برای آموزش!)
// Compile: g++ -Wall -Wextra -std=c++20 ch05_rule_of_five.cpp -o ch05b
//
// توجه: در کد واقعی اول RAII/unique_ptr را امتحان کنید (فصل ۶)؛ این فایل
// «اگر مجبور بودید» چطور باید درست نوشت را نشان می‌دهد.

#include <cstdio>
#include <cstring>
#include <iostream>
#include <utility>

class RawBuffer {
public:
    // ctor: منبع را می‌گیرد (acquisition)
    explicit RawBuffer(std::size_t n) : data_(new unsigned char[n]{}), size_(n) {
        std::printf("[ctor] %zu bytes allocated\n", n);
    }

    // dtor: منبع را تضمین‌شده آزاد می‌کند — در همهٔ مسیرها حتی exception
    ~RawBuffer() {
        std::printf("[dtor] freed %zu bytes\n", size_);
        delete[] data_;
    }

    // ۲) copy constructor — منبع جدید + کپی محتوا
    RawBuffer(const RawBuffer& other) : data_(new unsigned char[other.size_]), size_(other.size_) {
        std::memcpy(data_, other.data_, size_);
        std::printf("[copy-ctor] deep copy %zu bytes\n", size_);
    }

    // ۳) copy assignment — با copy-and-swap برای strong guarantee
    RawBuffer& operator=(const RawBuffer& other) {
        if (this != &other) {              // self-assignment check
            RawBuffer tmp(other);          // copy...
            swap(tmp);                     // ...and swap (exception-safe)
        }
        return *this;
    }

    // ۴) move constructor — noexcept حیاتی است (vector به آن اعتماد می‌کند)
    RawBuffer(RawBuffer&& other) noexcept
        : data_(std::exchange(other.data_, nullptr)),
          size_(std::exchange(other.size_, 0)) {
        std::printf("[move-ctor] stolen %zu bytes\n", size_);
    }

    // ۵) move assignment — noexcept + self-check
    RawBuffer& operator=(RawBuffer&& other) noexcept {
        if (this != &other) {
            delete[] data_;                                            // منبع قبلی خودمان
            data_ = std::exchange(other.data_, nullptr);
            size_ = std::exchange(other.size_, 0);
        }
        return *this;
    }

    void swap(RawBuffer& o) noexcept {
        std::swap(data_, o.data_);
        std::swap(size_, o.size_);
    }

    unsigned char& operator[](std::size_t i) { return data_[i]; }
    std::size_t size() const { return size_; }

private:
    unsigned char* data_;
    std::size_t size_;
};

int main() {
    RawBuffer a(16);
    a[0] = 'A';

    RawBuffer b = a;                 // copy ctor → deep copy
    std::cout << "a[0]=" << a[0] << " b[0]=" << b[0] << '\n';

    RawBuffer c = std::move(a);      // move ctor → انتقال مالکیت
    std::cout << "c.size=" << c.size() << " (a خالی شد)\n";

    b = c;                           // copy assignment
    RawBuffer d(4);
    d = std::move(b);                // move assignment

    std::cout << "همهٔ پنج عملیات اجرا شد. dtorها به‌ترتیب scope اجرا می‌شوند...\n";
    return 0;
}
