#!/usr/bin/env bash
# run_tests.sh — تست CLI jsonlite با فایل‌های نمونه
# استفاده: bash tests/run_tests.sh ./jsonlite
set -u
BIN="${1:-./jsonlite}"
DIR="$(cd "$(dirname "$0")" && pwd)"
pass=0; fail=0

ok()   { echo "  PASS: $1"; pass=$((pass+1)); }
bad()  { echo "  FAIL: $1"; fail=$((fail+1)); }

echo "== تست‌های پارس معتبر =="
for f in "$DIR"/valid_*.json; do
    if "$BIN" check "$f" >/dev/null 2>&1; then ok "$(basename "$f")"; else bad "$(basename "$f") باید معتبر باشد"; fi
done

echo "== تست‌های پارس نامعتبر (باید خطا بدهد) =="
for f in "$DIR"/invalid_*.json; do
    if "$BIN" check "$f" >/dev/null 2>&1; then bad "$(basename "$f") باید رد شود"; else ok "$(basename "$f")"; fi
done

echo "== round-trip: pretty سپس دوباره پارس =="
"$BIN" pretty "$DIR/valid_full.json" 4 > /tmp/jsonlite_rt.json 2>/dev/null
if "$BIN" check /tmp/jsonlite_rt.json >/dev/null 2>&1; then ok "round-trip pretty"; else bad "round-trip pretty"; fi
"$BIN" compact "$DIR/valid_full.json" > /tmp/jsonlite_rc.json 2>/dev/null
if "$BIN" check /tmp/jsonlite_rc.json >/dev/null 2>&1; then ok "round-trip compact"; else bad "round-trip compact"; fi

echo "== مسیرها (get) =="
t() {  # t <desc> <file> <path> <expected>
    out="$("$BIN" get "$2" "$3" 2>/dev/null)"
    if [ "$out" = "$4" ]; then ok "$1"; else bad "$1 (got: '$out')"; fi
}
t "string path"     "$DIR/valid_full.json" "user.name"        "Sara Ahmadi"
t "array index"     "$DIR/valid_full.json" "tags[1]"          "cpp"
t "deep path"       "$DIR/valid_full.json" "user.address.city" "Tehran"
t "number get"      "$DIR/valid_full.json" "user.age"         "30"
t "bool get"        "$DIR/valid_full.json" "active"           "true"
t "null get"        "$DIR/valid_full.json" "meta.missing"     "null"
t "nested array"    "$DIR/valid_full.json" "matrix[2][0]"     "7"
t "object get"      "$DIR/valid_full.json" "user"             '{"name":"Sara Ahmadi","age":30,"address":{"city":"Tehran","zip":"1234567890"}}'

echo "== type =="
tt() {
    out="$("$BIN" type "$2" "$3" 2>/dev/null)"
    if [ "$out" = "$4" ]; then ok "$1"; else bad "$1 (got: '$out')"; fi
}
tt "type string"  "$DIR/valid_full.json" "user.name" "string"
tt "type number"  "$DIR/valid_full.json" "user.age"  "number"
tt "type array"   "$DIR/valid_full.json" "tags"      "array"
tt "type object"  "$DIR/valid_full.json" "user"      "object"
tt "type bool"    "$DIR/valid_full.json" "active"    "bool"
tt "type null"    "$DIR/valid_full.json" "meta.missing" "null"

echo "== مسیر ناموجود باید exit code غیرصفر بدهد =="
if "$BIN" get "$DIR/valid_full.json" "no.such.path" >/dev/null 2>&1; then
    bad "missing path exit code"; else ok "missing path exit code"; fi

echo
echo "نتیجه: $pass پاس / $fail خطا"
[ "$fail" -eq 0 ]
