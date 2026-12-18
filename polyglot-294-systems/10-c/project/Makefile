# Makefile پروژه‌ی minifw (C)
CC      = gcc
CFLAGS  = -Wall -Wextra -O2 -std=c11
SRC     = main.c core.c auth.c cms.c middleware.c
HDR     = core.h auth.h cms.h middleware.h
BIN     = minifw
DEMO    = demo-output.txt

.PHONY: all run clean demo

all: $(BIN)

$(BIN): $(SRC) $(HDR)
	$(CC) $(CFLAGS) -o $(BIN) $(SRC)

run: $(BIN)
	./$(BIN)

demo: $(BIN)
	./$(BIN) > $(DEMO)
	@echo "خروجی در $(DEMO) ذخیره شد"

clean:
	rm -f $(BIN) $(DEMO)
