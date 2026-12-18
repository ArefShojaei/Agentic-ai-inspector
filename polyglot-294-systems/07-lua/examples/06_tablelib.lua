-- درس ۶: کتابخانه‌ی table/string — sort/concat/format
local users = {
  {name = "علی", age = 30},
  {name = "سارا", age = 25},
  {name = "مینا", age = 28},
}

-- sort با comparator:
table.sort(users, function(a, b) return a.age < b.age end)
for _, u in ipairs(users) do print(u.name, u.age) end

-- map/filter به‌صورت دستی (Lua کتابخانه‌ی functional ندارد — خودمان می‌سازیم):
local function map(t, fn)
  local out = {}
  for i, v in ipairs(t) do out[i] = fn(v) end
  return out
end
local function filter(t, pred)
  local out = {}
  for _, v in ipairs(t) do if pred(v) then out[#out + 1] = v end end
  return out
end

local names = map(users, function(u) return u.name end)
local adults = filter(users, function(u) return u.age >= 28 end)
print(table.concat(names, ", "), #adults)

-- string.format:
print(string.format("%s — %d ساله", users[1].name, users[1].age))
-- string.find/match/sub/gsub:
print(("hello world"):upper())
print(("a,b,c"):gsub(",", " | "))
print(("key=value"):match("(%w+)=(%w+)"))
