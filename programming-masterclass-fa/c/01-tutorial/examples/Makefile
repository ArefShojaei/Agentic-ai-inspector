# Makefile برای کامپایل همهٔ مثال‌های آموزشی
# استفاده:
#   make            → کامپایل همه
#   make run-ch06   → اجرای یک مثال مشخص
#   make clean
CC     ?= gcc
CFLAGS  = -Wall -Wextra -g -O2 -std=c11
BINS    = ch01_hello ch01_compile_pipeline ch02_types ch02_cast_promotion \
          ch03_control ch03_switch_goto ch04_functions ch04_headers_demo \
          ch05_arrays ch05_strings ch06_pointers ch06_pointer_arithmetic \
          ch07_heap ch08_structs ch08_function_pointers ch09_files \
          ch09_argv_env ch10_preprocessor ch11_fork ch11_signals \
          ch11_errno ch12_patterns ch12_defensive
SRCS    = $(BINS:=.c)

all: $(BINS)

%: %.c
	$(CC) $(CFLAGS) $< -o $@

# مثال ch04_headers_demo به -lm نیاز دارد (sqrt)
ch04_headers_demo: ch04_headers_demo.c
	$(CC) $(CFLAGS) $< -o $@ -lm

run-%: %
	./$<

debug-%: %.c
	$(CC) $(CFLAGS) -DDEBUG=1 $< -o $@-debug && ./$@-debug

asan: $(SRCS)
	@for s in $(SRCS); do \
		$(CC) $(CFLAGS) -fsanitize=address,undefined $$s -o $${s%.c}-asan || exit 1; \
	done
	@echo "ASan binaries built (suffix -asan)"

clean:
	rm -f $(BINS) *-debug *-asan

.PHONY: all clean asan
