# Makefile — پروژه مینی‌فریم‌ورک minifw (C++17, فقط stdlib)
# ============================================================
# targets:
#   make / make all  → کامپایل به bin/minifw
#   make run         → کامپایل + اجرا (خروجی روی صفحه)
#   make demo        → اجرا و ذخیره خروجی در demo-output.txt
#   make clean       → پاک‌سازی فایل‌های ساخته‌شده

CXX      := g++
CXXFLAGS := -std=c++17 -Wall -Wextra -O2
SRC_DIR  := src
BIN_DIR  := bin
TARGET   := $(BIN_DIR)/minifw

SRCS := $(SRC_DIR)/core.cpp
HDRS := $(wildcard $(SRC_DIR)/*.hpp)
MAIN := $(SRC_DIR)/main.cpp

.PHONY: all run demo clean

all: $(TARGET)

$(TARGET): $(MAIN) $(SRCS) $(HDRS)
	@mkdir -p $(BIN_DIR)
	$(CXX) $(CXXFLAGS) -o $@ $(MAIN) $(SRCS)

run: $(TARGET)
	./$(TARGET)

demo: $(TARGET)
	./$(TARGET) > demo-output.txt
	@echo "خروجی دمو در demo-output.txt ذخیره شد"

clean:
	rm -rf $(BIN_DIR)
