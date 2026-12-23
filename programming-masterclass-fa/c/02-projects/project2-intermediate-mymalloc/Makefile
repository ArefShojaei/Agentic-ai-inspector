# project2: mymalloc — Makefile
CC      ?= gcc
CFLAGS   = -Wall -Wextra -g -O2 -std=c11
BIN_TEST = test
BIN_BENCH= bench

all: $(BIN_TEST) $(BIN_BENCH)

$(BIN_TEST): test.o mymalloc.o
	$(CC) $(CFLAGS) -o $@ test.o mymalloc.o

$(BIN_BENCH): bench.o mymalloc.o
	$(CC) $(CFLAGS) -o $@ bench.o mymalloc.o

mymalloc.o: mymalloc.c mymalloc.h
	$(CC) $(CFLAGS) -c $< -o $@

test.o: test.c mymalloc.h
	$(CC) $(CFLAGS) -c $< -o $@

bench.o: bench.c mymalloc.h
	$(CC) $(CFLAGS) -c $< -o $@

check: $(BIN_TEST)
	./$(BIN_TEST)

run-bench: $(BIN_BENCH)
	./$(BIN_BENCH)

# نسخهٔ sanitizer — برای allocator باید ASan روی «خود test/bench» اجرا شود
# (ASan نمی‌تواند my_* را بپایشد چون mmap بیرون از دیدش است، ولی باگ‌های
#  خود کد تست/کتابخانه مثل overflow داخلی را می‌گیرد.)
asan:
	gcc -Wall -Wextra -g -std=c11 -fsanitize=address,undefined \
	    test.c mymalloc.c -o test-asan && ./test-asan

clean:
	rm -f *.o $(BIN_TEST) $(BIN_BENCH) test-asan

.PHONY: all check run-bench asan clean
