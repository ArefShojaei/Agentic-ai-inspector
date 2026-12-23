# Makefile — project3: toycc (کامپایلر + VM زبان Toy)
CXX      := g++
CXXFLAGS := -Wall -Wextra -Wpedantic -std=c++20 -O2 -g
TARGET   := toycc
SRCS     := lexer.cpp ast.cpp parser.cpp resolver.cpp compiler.cpp object.cpp vm.cpp main.cpp
OBJS     := $(SRCS:.cpp=.o)
HDRS     := common.hpp lexer.hpp ast.hpp parser.hpp resolver.hpp compiler.hpp object.hpp vm.hpp

.PHONY: all clean test

all: $(TARGET)

$(TARGET): $(OBJS)
	$(CXX) $(CXXFLAGS) -o $@ $^

%.o: %.cpp $(HDRS)
	$(CXX) $(CXXFLAGS) -c $< -o $@

# اجرای همهٔ تست‌ها: هر فایل .toy باید خروجی expected مطابق داشته باشد
test: $(TARGET)
	@bash tests/run_tests.sh ./$(TARGET)

# نسخهٔ debug با sanitizer — برای شکار UB
asan:
	$(CXX) -Wall -Wextra -std=c++20 -g -fsanitize=address,undefined $(SRCS) -o toycc_asan

clean:
	rm -f $(TARGET) $(OBJS) toycc_asan
