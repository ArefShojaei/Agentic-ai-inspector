-- درس ۳: شرط و حلقه — while/repeat/for/numeric for
local age = 20
if age >= 18 then
  print("بزرگسال")
elseif age >= 13 then
  print("نوجوان")
else
  print("کودک")
end

-- numeric for:
for i = 1, 5 do io.write(i, " ") end print()
for i = 10, 1, -2 do io.write(i, " ") end print()

-- generic for (روی table با pairs/ipairs):
local t = {10, 20, 30}
for i, v in ipairs(t) do print(i, v) end      -- فقط بخش آرایه

local user = {name = "سارا", role = "admin"}
for k, v in pairs(user) do print(k, "=", v) end

-- while / repeat:
local n = 3
while n > 0 do n = n - 1 end
repeat n = n + 1 until n >= 3
print("n =", n)
