-- درس ۷: metatable — OOP در Lua (مهم‌ترین درس!)
-- کلاس = table + metatable با __index

local Article = {}
Article.__index = Article            -- وقتی فیلد پیدا نشود، این‌جا را نگاه کن

function Article.new(title)
  return setmetatable({title = title, views = 0}, Article)
end

function Article:read()              -- : یعنی self را می‌گیرد
  self.views = self.views + 1
  return self.views
end

function Article:summary()
  return string.format("«%s» — %d بازدید", self.title, self.views)
end

local a = Article.new("آموزش Lua")
a:read(); a:read()
print(a:summary())

-- operator overloading با __add:
local Money = {}
Money.__index = Money
function Money.new(n) return setmetatable({n = n}, Money) end
Money.__add = function(x, y) return Money.new(x.n + y.n) end
Money.__tostring = function(m) return m.n .. " IRR" end
print(tostring(Money.new(1000) + Money.new(2500)))     -- 3500 IRR
-- عبارت a:read() دقیقاً برابر Article.read(a) است.
