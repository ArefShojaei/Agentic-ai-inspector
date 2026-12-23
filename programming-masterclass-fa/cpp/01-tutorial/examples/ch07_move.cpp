// ch07_move.cpp — فصل ۷: move semantics — lvalue/rvalue، std::move، noexcept
// Compile: g++ -Wall -Wextra -std=c++20 ch07_move.cpp -o ch07

#include <iostream>
#include <string>
#include <utility>
#include <vector>

// شمارشگر عملیات برای دیدن «کجا کپی شد، کجا move شد»
struct Song {
    std::string title;
    Song() = default;
    explicit Song(std::string t) : title(std::move(t)) {}
    Song(const Song& o) : title(o.title)             { std::puts("  [copy-ctor]"); }
    Song(Song&& o) noexcept : title(std::move(o.title)) { std::puts("  [move-ctor]"); }
    Song& operator=(const Song& o) { title = o.title; std::puts("  [copy-assign]"); return *this; }
    Song& operator=(Song&& o) noexcept { title = std::move(o.title); std::puts("  [move-assign]"); return *this; }
};

// پارامتر by-value + move در بدنه: هم برای lvalue و هم rvalue بهینه (یک عملیات)
class Playlist {
public:
    void add(Song s) { songs_.push_back(std::move(s)); }   // push_back خودش move می‌کند
    std::size_t size() const { return songs_.size(); }
private:
    std::vector<Song> songs_;
};

int main() {
    std::cout << "== push_back با lvalue (کپی) ==\n";
    std::vector<Song> v;
    Song hit{"Yeki Doosan Daram"};
    v.push_back(hit);                  // lvalue → copy-ctor

    std::cout << "== push_back با rvalue (move) ==\n";
    v.push_back(Song{"Bigharar"});     // rvalue → move-ctor

    std::cout << "== push_back با std::move(lvalue) ==\n";
    v.push_back(std::move(hit));       // صریح: دیگه hit را نمی‌خواهم → move
    std::cout << "hit.title بعد از move: \"" << hit.title << "\" (خالی/نامشخص)\n";

    std::cout << "== انتقال کل vector (O(1)) ==\n";
    std::cout << "v.size=" << v.size() << '\n';

    std::cout << "== add با by-value + move ==\n";
    Playlist pl;
    Song s{"Morgh-e Sahar"};
    pl.add(s);                         // ۱ کپی (از s به پارامتر) + ۱ move
    pl.add(Song{"Gole Yakh"});         // ۱ move فقط
    std::cout << "playlist size = " << pl.size() << '\n';

    // std::move هیچ‌چیز جابه‌جا نمی‌کند؛ فقط cast است.
    // جابه‌جایی واقعی در move-ctor/assign نوع مربوطه انجام می‌شود.
    return 0;
}
