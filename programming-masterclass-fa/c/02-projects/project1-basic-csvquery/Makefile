# project1: csvquery — Makefile
CC      ?= gcc
CFLAGS   = -Wall -Wextra -g -O2 -std=c11
LDFLAGS  =

OBJS     = csvquery.o csv.o
BIN      = csvquery

all: $(BIN)

$(BIN): $(OBJS)
	$(CC) $(CFLAGS) -o $@ $(OBJS) $(LDFLAGS)

csvquery.o: csvquery.c csv.h
	$(CC) $(CFLAGS) -c $< -o $@

csv.o: csv.c csv.h
	$(CC) $(CFLAGS) -c $< -o $@

# چند smoke-test سریع — بعد از هر تغییر make test را اجرا کنید
test: $(BIN)
	@echo "== full table ==" && ./$(BIN) data.csv
	@echo "== where age>30 ==" && ./$(BIN) data.csv --where "age>30"
	@echo "== where + select ==" && ./$(BIN) data.csv --where "age>30" --select name,age
	@echo "== sort by age ==" && ./$(BIN) data.csv --sort age --select name,age
	@echo "== sort by name ==" && ./$(BIN) data.csv --sort name --select name,age
	@echo "== stats ==" && ./$(BIN) data.csv --stats
	@echo "== error case ==" && ./$(BIN) data.csv --where "age>3x" ; echo "(rc=$$?)"

# نسخهٔ sanitizer برای شکار باگ حافظه
asan:
	gcc -Wall -Wextra -g -std=c11 -fsanitize=address,undefined \
	    csvquery.c csv.c -o csvquery-asan
	./csvquery-asan data.csv --where "age>30" --sort age --select name,age

clean:
	rm -f $(OBJS) $(BIN) csvquery-asan

.PHONY: all test asan clean
