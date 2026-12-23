# Makefile — project2: jsonlite
CXX      := g++
CXXFLAGS := -Wall -Wextra -Wpedantic -std=c++20 -O2 -g
TARGET   := jsonlite
SRCS     := json.cpp cli.cpp
OBJS     := $(SRCS:.cpp=.o)

.PHONY: all clean test

all: $(TARGET)

$(TARGET): $(OBJS)
	$(CXX) $(CXXFLAGS) -o $@ $^

%.o: %.cpp json.hpp
	$(CXX) $(CXXFLAGS) -c $< -o $@

# تست کامل: فایل‌های tests/ که باید پاس/فیل شوند
test: $(TARGET)
	@bash tests/run_tests.sh ./$(TARGET)

clean:
	rm -f $(TARGET) $(OBJS)
