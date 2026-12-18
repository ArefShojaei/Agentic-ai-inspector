-- درس ۲: متغیرها و انواع — nil/number/string/boolean/function/table
local name = "سارا"
local age = 25
local flag = true
local nothing = nil          -- فقط nil و false «نادرست»‌اند؛ 0 و "" درست‌اند!
print(type(name), type(age), type(flag), type(nothing))

print(10 / 4)                -- 2.5 — همه‌ی numberها double هستند
print("a" .. "b")            -- اتصال با ..
print(#"hello")              -- طول با #
print(10 == 10.0)            -- true

-- tostring/tonumber:
print(tonumber("42") + 1, tostring(99) .. "!")
