; =====================================================================
; boot/boot.asm — bootloader دو مرحله‌ای Mini OS (پروژهٔ ۳ بستهٔ آموزشی C)
;
; نقشهٔ disk image (به‌صورت hard disk خام به QEMU وصل می‌شود، DL=0x80):
;   sector 0      : stage1 (این فایل، 512B) — BIOS در 0x7C00 اجرایش می‌کند
;   sectors 1..16 : stage2 (ادامهٔ همین فایل) — به 0x7E00 لود می‌شود
;   sectors 17..48: kernel.bin (حداکثر 16KB) — به 0x10000 لود می‌شود
;
; مرحلهٔ ۱: setup سگمنت‌ها، خواندن stage2 با int 13h (AH=02)، پرش به آن
; مرحلهٔ ۲: خواندن kernel، فعال‌سازی A20، load GDT، ورود به protected
;           mode و فراخوانی kmain در 0x10000
;
; کامپایل: nasm -f bin boot.asm -o boot.bin
; =====================================================================

[BITS 16]
[ORG 0x7C00]

; ---------------------------------------------------------------------
; STAGE 1 — real mode، در 0x7C00
; ---------------------------------------------------------------------
start:
    cli                             ; interrupts off during setup
    xor ax, ax
    mov ds, ax
    mov es, ax
    mov ss, ax
    mov sp, 0x7C00                  ; stack below stage1
    sti

    mov si, msg_s1
    call print_bios

    ; ---- خواندن ۱۶ سکتور (stage2) به ES:BX = 0000:7E00 ----
    mov ah, 0x02                    ; int 13h: read sectors (CHS)
    mov al, 16                      ; count (sectors 2..17)
    mov ch, 0                       ; cylinder 0
    mov cl, 2                       ; sector 2 (1-based; after stage1)
    mov dh, 0                       ; head 0
    mov dl, 0x80                    ; first hard disk (our raw image)
    mov bx, 0x7E00                  ; buffer offset (ES=0)
    int 0x13
    jc  disk_error

    mov si, msg_s1b
    call print_bios

    jmp 0x0000:0x7E00               ; far jump → stage2

; ---------------------------------------------------------------------
; STAGE 2 — real mode، در 0x7E00 (ادامهٔ همان فایل، پس آدرس‌ها سازگارند)
; ---------------------------------------------------------------------
stage2:
    cli
    mov si, msg_s2
    call print_bios

    ; ---- خواندن کرنل: ۳۲ سکتور از سکتور ۱۷ به 0x10000 (ES:BX=1000:0000) ----
    mov ax, 0x1000
    mov es, ax
    xor bx, bx
    mov ah, 0x02
    mov al, 32                      ; 32 sectors = 16KB max kernel size
    mov ch, 0
    mov cl, 17                      ; sectors 17..48 — داخل track 0 (63spt IDE) می‌مانیم
    mov dh, 0
    mov dl, 0x80                    ; first hard disk
    int 0x13
    jc  disk_error

    xor ax, ax
    mov es, ax                      ; restore ES

    mov si, msg_s2b
    call print_bios

    ; ---- فعال‌سازی خط A20 (fast A20 gate) ----
    in  al, 0x92
    or  al, 2
    out 0x92, al

    ; ---- load GDT ----
    lgdt [gdt_descriptor]

    ; ---- ورود به protected mode ----
    mov eax, cr0
    or  eax, 1                      ; PE = protection enable
    mov cr0, eax
    jmp 0x08:pm_entry               ; far jump: CS ← code selector (0x08)

; ---- چاپ رشتهٔ C-style با BIOS teletype (int 10h) ----
print_bios:
    lodsb                           ; AL = [DS:SI], SI++
    or  al, al
    jz  .done
    mov ah, 0x0E
    mov bh, 0
    mov bl, 0x07
    int 0x10
    jmp print_bios
.done:
    ret

disk_error:
    mov si, msg_err
    call print_bios
.halt:
    hlt
    jmp .halt

msg_s1:  db "[stage1] Mini OS boot", 13, 10, 0
msg_s1b: db "[stage1] stage2 loaded", 13, 10, 0
msg_s2:  db "[stage2] loading kernel...", 13, 10, 0
msg_s2b: db "[stage2] entering protected mode", 13, 10, 0
msg_err: db "DISK ERROR", 13, 10, 0

; pad stage1 to 510 bytes + boot signature
times 510-($-$$) db 0
dw 0xAA55

; ---------------------------------------------------------------------
; GDT — flat memory model: null / code / data (ring 0)
; ---------------------------------------------------------------------
align 8
gdt_start:
    dq 0                            ; 0x00: null descriptor
gdt_code:                           ; 0x08: code selector
    dw 0xFFFF                       ; limit low
    dw 0x0000                       ; base low
    db 0x00                         ; base mid
    db 10011010b                    ; access: present, ring0, code, exec, readable
    db 11001111b                    ; flags: 4KB gran, 32-bit; limit high
    db 0x00                         ; base high
gdt_data:                           ; 0x10: data selector
    dw 0xFFFF
    dw 0x0000
    db 0x00
    db 10010010b                    ; access: present, ring0, data, writable
    db 11001111b
    db 0x00
gdt_end:

gdt_descriptor:
    dw gdt_end - gdt_start - 1
    dd gdt_start

; ---------------------------------------------------------------------
; 32-BIT PROTECTED MODE — ورود کرنل C
; ---------------------------------------------------------------------
[BITS 32]
pm_entry:
    mov ax, 0x10                    ; data selector
    mov ds, ax
    mov es, ax
    mov fs, ax
    mov gs, ax
    mov ss, ax
    mov esp, 0x90000                ; kernel stack

    call 0x10000                    ; kmain (کرنل در 0x10000 لینک شده)

.hang:
    cli
    hlt
    jmp .hang

; stage1+stage2 = 16 sectors = 8192 bytes
times 8192-($-$$) db 0
