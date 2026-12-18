-- درس ۱۰: coroutine — async ارزان بومی Lua (پایه‌ی Queue #169)
-- تولیدکننده:
local function producer()
  return coroutine.create(function()
    for i = 1, 3 do
      coroutine.yield("job-" .. i)     -- هر yield = یک آیتم
    end
  end)
end

local co = producer()
print(coroutine.resume(co))    -- true  job-1
print(coroutine.resume(co))    -- true  job-2
print(coroutine.resume(co))    -- true  job-3
print(coroutine.resume(co))    -- false  (تمام)

-- Worker با coroutine — پردازش jobها:
-- توجه: coroutine.status فقط با coroutine.create کار می‌کند (نه wrap)؛
-- پس از wrap استفاده می‌کنیم و پایان را با مقدار sentinel می‌فهمیم:
local jobs = {"email", "report", "cleanup"}
local worker = coroutine.wrap(function()
  for _, name in ipairs(jobs) do
    print("  ⚙️ اجرای", name)
    coroutine.yield("done:" .. name)
  end
  return nil                    -- پایان
end)
while true do
  local done = worker()         -- تا برگشت nil ادامه می‌دهیم
  if done == nil then break end
  print("  ✅ " .. done .. " تمام شد")
end
print("همه jobها انجام شد")
