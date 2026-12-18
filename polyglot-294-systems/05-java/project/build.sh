#!/usr/bin/env bash
# ساخت و اجرای پروژه minifw — از ریشه‌ی project/ اجرا کنید
set -eo pipefail
cd "$(dirname "$0")"
source /home/z/my-project/toolchain/env.sh
set -u

rm -rf out
mkdir -p out
javac -d out $(find src -name '*.java')
java -cp out minifw.Main demo-output.txt
