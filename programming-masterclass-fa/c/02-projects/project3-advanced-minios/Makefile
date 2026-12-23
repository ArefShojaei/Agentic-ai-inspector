# project3: minios — Makefile
# ابزار لازم: gcc (با -m32 یا i686-elf-gcc)، nasm، qemu-system-i386
# مسیر جایگزین: CC = i686-elf-gcc

CC      ?= gcc
# اگر cross-compiler دارید، این‌طور عوض کنید:
# CC      = i686-elf-gcc
# CFLAGS بدون -m32 خواهد بود

CFLAGS   = -m32 -ffreestanding -fno-pic -fno-stack-protector \
           -fno-builtin -nostdlib -Wall -Wextra -O2 -std=c11
LDFLAGS  = -m32 -nostdlib -no-pie -T linker.ld

AS       = nasm
ASFLAGS  = -f bin

BOOT_BIN = boot/boot.bin
KERNEL   = kernel.bin
OS_IMAGE = os.img

OBJS     = kernel/vga.o kernel/interrupts.o kernel/shell.o kernel/kernel.o

all: $(OS_IMAGE)

# ---- bootloader: خروجی binary خام ----
$(BOOT_BIN): boot/boot.asm
	$(AS) $(ASFLAGS) $< -o $@

# ---- kernel: object files با فلگ‌های freestanding ----
kernel/%.o: kernel/%.c
	$(CC) $(CFLAGS) -c $< -o $@

# ---- لینک کرنل به 0x10000 ----
$(KERNEL): $(OBJS)
	$(CC) $(LDFLAGS) $(OBJS) -o kernel.elf
	objcopy -O binary kernel.elf $(KERNEL)
	@SIZE=$$(wc -c < $(KERNEL)); \
	echo "kernel size: $$SIZE bytes (max 16384)"; \
	if [ $$SIZE -gt 16384 ]; then \
		echo "ERROR: kernel too large for the 32-sector load window!"; \
		exit 1; \
	fi

# ---- ساخت image نهایی: boot (8KB) + kernel ----
$(OS_IMAGE): $(BOOT_BIN) $(KERNEL)
	cp $(BOOT_BIN) $(OS_IMAGE)
	dd if=$(KERNEL) of=$(OS_IMAGE) bs=512 seek=16 conv=notrunc status=none
	@echo "image ready: $(OS_IMAGE) — run with: make run"

# ---- اجرا در QEMU ----
run: $(OS_IMAGE)
	qemu-system-i386 -drive format=raw,file=$(OS_IMAGE) -display gtk 2>/dev/null \
	  || qemu-system-i386 -drive format=raw,file=$(OS_IMAGE)

# نسخهٔ سریع بدون پنجره (خروجی را در ترمینال نمی‌بینید؛ فقط تست smoke)
run-headless: $(OS_IMAGE)
	timeout 5 qemu-system-i386 -drive format=raw,file=$(OS_IMAGE) -display none \
	  -serial none || true

clean:
	rm -f $(OBJS) $(BOOT_BIN) $(KERNEL) kernel.elf $(OS_IMAGE)

.PHONY: all run run-headless clean
