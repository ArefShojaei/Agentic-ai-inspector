-- درس ۴: توابع — first-class، closure، multiple returns، varargs
-- توابع مقدارند (first-class):
local function add(a, b) return a + b end
local mul = function(a, b) return a * b end
print(add(2, 3), mul(4, 5))

-- multiple returns:
local function minmax(t)
  local mn, mx = t[1], t[1]
  for _, v in ipairs(t) do
    if v < mn then mn = v end
    if v > mx then mx = v end
  end
  return mn, mx
end
print(minmax({5, 2, 9, 1}))

-- closure — شمارنده:
local function counter()
  local count = 0
  return function() count = count + 1 return count end
end
local next_ = counter()
print(next_(), next_(), next_())          -- 1 2 3

-- varargs:
local function sum(...)
  local s = 0
  for _, v in pairs({...}) do s = s + v end
  return s
end
print(sum(1, 2, 3, 4))
