#!/usr/bin/env bash
# run_tests.sh — اجرای همهٔ تست‌های زبان Toy و مقایسه با خروجی مورد انتظار
# استفاده: bash tests/run_tests.sh [path-to-toycc]
set -u
BIN="${1:-./toycc}"
DIR="$(cd "$(dirname "$0")" && pwd)"

pass=0; fail=0
for toy in "$DIR"/*.toy; do
    name="$(basename "$toy" .toy)"
    expected="$DIR/$name.expected"
    [ -f "$expected" ] || continue
    actual="$("$BIN" "$toy" 2>&1)"
    if [ "$actual" = "$(cat "$expected")" ]; then
        echo "  PASS: $name"
        pass=$((pass+1))
    else
        echo "  FAIL: $name"
        diff <(cat "$expected") <(printf '%s\n' "$actual") | head -10
        fail=$((fail+1))
    fi
done

# خطای کامپایل باید exit code != 0 بدهد
bad="$(mktemp /tmp/toy_bad_XXXX.toy)"
printf 'var = ;\n' > "$bad"
if "$BIN" "$bad" >/dev/null 2>&1; then
    echo "  FAIL: syntax error exit code"
    fail=$((fail+1))
else
    echo "  PASS: syntax error exit code"
    pass=$((pass+1))
fi
rm -f "$bad"

# REPL: چند خط pipe می‌شود و باید خروجی درست بدهد
repl_out="$(printf 'var x = 40;\nprint x + 2;\nfun f(n){ return n*3; }\nprint f(4);\n:quit\n' | "$BIN" 2>&1)"
if printf '%s' "$repl_out" | grep -q "42" && printf '%s' "$repl_out" | grep -q "12"; then
    echo "  PASS: REPL session"
    pass=$((pass+1))
else
    echo "  FAIL: REPL session"
    echo "$repl_out" | head -10
    fail=$((fail+1))
fi

# --dump باید bytecode چاپ کند و با خروج موفق تمام شود
if "$BIN" --dump "$DIR/01_hello.toy" >/dev/null 2>&1; then
    echo "  PASS: --dump bytecode"
    pass=$((pass+1))
else
    echo "  FAIL: --dump bytecode"
    fail=$((fail+1))
fi

echo "نتیجه: $pass پاس / $fail خطا"
[ "$fail" -eq 0 ]
