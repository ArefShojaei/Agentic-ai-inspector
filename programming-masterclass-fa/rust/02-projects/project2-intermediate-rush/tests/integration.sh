#!/usr/bin/env bash
# ─────────────────────────────────────────────────────────────────────────────
# integration test برای rush — شل را با ورودی pipe تغذیه می‌کنیم و خروجی‌ها را
# با grep بررسی می‌کنیم. اجرا:  bash tests/integration.sh
# ─────────────────────────────────────────────────────────────────────────────
set -u

HERE="$(cd "$(dirname "$0")" && pwd)"
RUSH="${RUSH:-$HERE/../target/debug/rush}"

if [ ! -x "$RUSH" ]; then
    echo "❌ باینری rush پیدا نشد — اول: cargo build"
    exit 1
fi

TMP="$(mktemp -d)"
export RUSH_HISTORY="$TMP/hist"
export RUSH_TEST_ENV="integration-value"

FAILED=0
PASSED=0

# helper: اجرای چند خط در شل و بررسی اینکه expected در خروجی هست
check() {
    local desc="$1"; shift
    local expected="$1"; shift
    local input="$1"
    local out
    out="$(printf '%s\n' "$input" | "$RUSH" 2>/dev/null)"
    if grep -qF -- "$expected" <<<"$out"; then
        PASSED=$((PASSED+1))
        echo "  ✔ $desc"
    else
        FAILED=$((FAILED+1))
        echo "  ✘ $desc"
        echo "     انتظار: «$expected» در خروجی: $out"
    fi
}

# ─── ۱. echo و فرمان‌های داخلی ───
check "echo ساده"            "سلام دنیا"        "echo سلام دنیا"
check "echo چند کلمه"        "a b c"             "echo a b c"
check "pwd بعد از cd"        "$TMP"              "cd $TMP"$'\n'"pwd"
check "export قابل مشاهده"   "integration-value" "echo \$RUSH_TEST_ENV"
check "status بعد از false"  "کد خروج: 1"        "false"$'\n'"status"

# ─── ۲. pipeline ───
check "echo | cat"           "piped-data"        "echo piped-data | cat"
check "سه‌مرحله‌ای"           "three-stage"       "echo three-stage | cat | cat | cat"
check "pipe با wc"           "3"                 "echo 1 2 3 | wc -w"

# ─── ۳. عملگرهای && و || ───
check "&& اجرای دومی"        "second-ran"        "true && echo second-ran"
check "&& عدم اجرا"          ""                  "false && echo باید-نیاید-بیاید" # خروجی خالی
check "|| اجرای دومی"        "fallback"          "false || echo fallback"
check "|| عدم اجرا"          ""                  "true || echo باید-نیاید-بیاید"

# ─── ۴. quote و escape ───
check "تک‌کوتِیشن literal"    '$HOME'             "echo '\$HOME'"
check "دابل‌کوتِیشن بسط"      "$RUSH_TEST_ENV"    "echo \"\$RUSH_TEST_ENV\""
check "escape فاصله"         "one word"          "echo one\\ word" # یک آرگومان با فاصله

# ─── ۵. redirect ───
printf '%s\n' "echo redirect-test > $TMP/out.txt" | "$RUSH" >/dev/null 2>&1
if grep -q "redirect-test" "$TMP/out.txt" 2>/dev/null; then
    PASSED=$((PASSED+1)); echo "  ✔ redirect خروجی به فایل"
else
    FAILED=$((FAILED+1)); echo "  ✘ redirect خروجی به فایل"
fi

printf 'line1\nline2\n' > "$TMP/in.txt"
out="$(printf '%s\n' "cat < $TMP/in.txt" | "$RUSH" 2>/dev/null)"
if grep -q "line2" <<<"$out"; then
    PASSED=$((PASSED+1)); echo "  ✔ redirect ورودی از فایل"
else
    FAILED=$((FAILED+1)); echo "  ✘ redirect ورودی از فایل"
fi

printf '%s\n' "echo one > $TMP/app.txt" "echo two >> $TMP/app.txt" | "$RUSH" >/dev/null 2>&1
if [ "$(wc -l < "$TMP/app.txt")" -eq 2 ]; then
    PASSED=$((PASSED+1)); echo "  ✔ >> الحاق"
else
    FAILED=$((FAILED+1)); echo "  ✘ >> الحاق"
fi

# ─── ۶. $? بسط ───
check "بسط \$?"              "code=0"            "true"$'\n'"echo code=\$?"

# ─── ۷. تاریخچه ───
out="$(printf 'ls-unique-line-1\nls-unique-line-2\nhistory\n' | "$RUSH" 2>/dev/null)"
if grep -q "ls-unique-line-2" <<<"$out"; then
    PASSED=$((PASSED+1)); echo "  ✔ history نمایش می‌دهد"
else
    FAILED=$((FAILED+1)); echo "  ✘ history نمایش می‌دهد"
fi

# ─── ۸. کد خروج ───
printf 'exit 42\n' | "$RUSH" >/dev/null 2>&1
if [ "$?" -eq 42 ]; then
    PASSED=$((PASSED+1)); echo "  ✔ exit با کد دلخواه"
else
    FAILED=$((FAILED+1)); echo "  ✘ exit با کد دلخواه"
fi

printf 'no-such-command-xyz\n' | "$RUSH" >/dev/null 2>&1
if [ "$?" -eq 127 ]; then
    PASSED=$((PASSED+1)); echo "  ✔ 127 برای فرمان ناشناخته"
else
    FAILED=$((FAILED+1)); echo "  ✘ 127 برای فرمان ناشناخته"
fi

# ─── جمع‌بندی ───
echo
echo "──────────────────────────────"
echo "  گذشت: $PASSED   شکست: $FAILED"
echo "──────────────────────────────"

rm -rf "$TMP"
[ "$FAILED" -eq 0 ] && echo "✅ همهٔ تست‌های integration سبز هستند" || { echo "❌ شکست وجود دارد"; exit 1; }
