# Makefile — project1: bankpp
CXX      := g++
CXXFLAGS := -Wall -Wextra -Wpedantic -std=c++20 -O2 -g
TARGET   := bankpp
SRCS     := account.cpp savings_account.cpp checking_account.cpp bank.cpp main.cpp
OBJS     := $(SRCS:.cpp=.o)

.PHONY: all clean test

all: $(TARGET)

$(TARGET): $(OBJS)
	$(CXX) $(CXXFLAGS) -o $@ $^

%.o: %.cpp
	$(CXX) $(CXXFLAGS) -c $< -o $@

# تست دودی: چند دستور را به stdin برنامه می‌فرستیم
test: $(TARGET)
	@echo "--- smoke test ---"
	@printf 'open savings 1001 sara 5000\nopen checking 2001 nima 300\ndeposit 1001 1500 salary\nwithdraw 2001 800 rent\nwithdraw 2001 100000 too-much\nlist\nhistory 1001\nmonth\nreport\nsave /tmp/bankpp_test.txt\nquit\n' | ./$(TARGET)
	@echo "--- reload test ---"
	@printf 'list\nhistory 1001\nquit\n' | ./$(TARGET) /tmp/bankpp_test.txt

clean:
	rm -f $(TARGET) $(OBJS) /tmp/bankpp_test.txt
