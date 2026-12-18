-- مثال ۱۱: Routing System (#1) — با string matching
-- Lua الگوی `{id}` را با string.format/gsub مدیریت می‌کند.

local Router = {}
Router.__index = Router

function Router.new()
  return setmetatable({routes = {}}, Router)
end

-- تبدیل '/users/{id}' → regex ساده‌ی Lua: '/users/(+)'
local function compile(pattern)
  -- در Lua الگوی () در string.find گروه می‌گیرد
  local params = {}
  local compiled = pattern:gsub("{(%w+)}", function(name)
    params[#params + 1] = name
    return "(%S+)"                      -- هر چیزی غیر فاصله
  end)
  return compiled, params
end

local function add(self, method, pattern, handler)
  local compiled, params = compile(pattern)
  self.routes[#self.routes + 1] =
    {method = method, pattern = compiled, params = params, handler = handler}
  return self
end

function Router:get(p, h)    return add(self, "GET", p, h) end
function Router:post(p, h)   return add(self, "POST", p, h) end
function Router:put(p, h)    return add(self, "PUT", p, h) end
function Router:delete(p, h) return add(self, "DELETE", p, h) end

function Router:dispatch(method, path)
  for _, r in ipairs(self.routes) do
    if r.method == method then
      local captures = {path:match("^" .. r.pattern .. "/?$")}
      if captures[1] then                          -- match شد!
        local params = {}
        for i, name in ipairs(r.params) do
          params[name] = captures[i]
        end
        return r.handler(params)
      end
    end
  end
  return "❌ 404: " .. method .. " " .. path
end

-- ---------------- استفاده ----------------
local app = Router.new()
app:get("/users", function(p) return "[GET] لیست کاربران" end)
app:get("/users/{id}", function(p) return "[GET] کاربر " .. p.id end)
app:post("/users", function(p) return "[POST] ساخت کاربر" end)
app:delete("/users/{id}", function(p) return "[DELETE] حذف " .. p.id end)
app:get("/users/{id}/posts/{pid}", function(p)
  return string.format("پست %s از کاربر %s", p.pid, p.id)
end)

print(app:dispatch("GET", "/users"))
print(app:dispatch("GET", "/users/42"))
print(app:dispatch("POST", "/users"))
print(app:dispatch("DELETE", "/users/42"))
print(app:dispatch("GET", "/users/7/posts/15"))
print(app:dispatch("GET", "/none"))
