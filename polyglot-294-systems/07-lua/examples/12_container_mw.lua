-- مثال ۱۲: Service Container (#7) + Middleware (#5) — با closure
-- اجرا: lua examples/12_container_mw.lua

-- ---------------- Container ----------------
-- جدولی از factoryها؛ resolve خودِ container را به factory پاس می‌دهد (DI).
local function new_container()
  local factories, singletons = {}, {}
  local container
  container = {
    bind = function(_, key, factory)
      factories[key] = { fn = factory, shared = false }
    end,
    singleton = function(_, key, factory)
      factories[key] = { fn = factory, shared = true }
    end,
    resolve = function(_, key)
      if singletons[key] then return singletons[key] end
      local rec = factories[key]
      if not rec then error('binding «' .. key .. '» ثبت نشده', 2) end
      local obj = rec.fn(container)      -- ← تزریق container (DI #8)
      if rec.shared then singletons[key] = obj end
      return obj
    end,
  }
  return container
end

local c = new_container()
c.singleton(c, 'repo', function()
  local items = { [1] = { name = 'سارا' } }
  return { find = function(_, id) return items[id] end }
end)
c.bind(c, 'users', function(container)
  local repo = container.resolve(container, 'repo')   -- DI — تزریق وابستگی
  return {
    get = function(_, id)
      local u = repo.find(repo, id)
      if not u then error('کاربر یافت نشد', 2) end
      return u
    end,
  }
end)

local users = c.resolve(c, 'users')
print(users.get(users, 1).name)
print(c.resolve(c, 'users') == users)          -- false: bind = نمونه‌ی جدید
local repo1 = c.resolve(c, 'repo')
print(c.resolve(c, 'repo') == repo1)           -- true: singleton

-- ---------------- Middleware onion (#5) ----------------
local function pipeline(mws)
  return function(ctx, core)
    local function dispatch(i)
      if i <= #mws then
        return mws[i](ctx, function() return dispatch(i + 1) end)
      end
      return core(ctx)
    end
    return dispatch(1)
  end
end

local logger = function(ctx, next)
  local res = next()
  print(string.format('📝 %s %s → %s', ctx.method, ctx.path, ctx.status))
  return res
end

local auth = function(ctx, next)
  if not ctx.token then
    ctx.status = 401
    return '⛔ ورود لازم است'
  end
  ctx.user = { name = 'سارا', role = 'editor' }
  return next()
end

local handle = pipeline({ logger, auth })
local core = function(ctx)
  ctx.status = 200
  return '✅ سلام ' .. ctx.user.name
end

print(handle({ method = 'GET', path = '/panel', token = 'abc' }, core))
print(handle({ method = 'GET', path = '/panel' }, core))
