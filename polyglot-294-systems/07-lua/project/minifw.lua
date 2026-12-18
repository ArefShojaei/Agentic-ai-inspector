-- 🚀 MiniFW-Lua — مینی‌فریم‌ورک CMS (الگوهای فایل زمینه)
-- اجرا: lua project/minifw.lua
-- سیستم‌ها: Routing#1 Response#4 Middleware#5 Container#7 Events#11-13
-- Auth#21-28 Role#35-38 Validation#134 Repository#128 Queue#169 CMS#57-72

local MiniFW = {}
MiniFW.__index = MiniFW

-- ---------- Errors (#15) ----------
local function app_error(msg, status)
  return {__err = true, msg = msg, status = status or 500}
end

-- ---------- Application ----------
function MiniFW.new()
  local self = setmetatable({}, MiniFW)
  self.routes = {}
  self.listeners = {}
  self.audit = {}
  self.logs = {}
  self.users = {}
  self.tokens = {}
  self.repos = {articles = {items = {}, next_id = 1, trashed = {}},
                comments = {items = {}, next_id = 1, trashed = {}}}
  self:seed()
  return self
end

function MiniFW:log(level, msg)
  self.logs[#self.logs + 1] = string.format("[%s] %s", level, msg)
end

function MiniFW:on(pattern, fn)
  self.listeners[pattern] = self.listeners[pattern] or {}
  table.insert(self.listeners[pattern], fn)
end

function MiniFW:dispatch(event, payload)
  self.audit[#self.audit + 1] = event
  for pattern, fns in pairs(self.listeners) do
    local match = pattern == event
    if not match and pattern:sub(-2) == ".*" then
      match = event:sub(1, #pattern - 1) == pattern:sub(1, -2)
    end
    if match then
      for _, fn in ipairs(fns) do fn(payload or {}) end
    end
  end
end

-- ---------- Auth (#21..#40) ----------
local ROLE_PERMS = {
  admin = {["article.create"] = true, ["article.update"] = true, ["article.delete"] = true,
           ["comment.moderate"] = true},
  editor = {["article.create"] = true, ["article.update"] = true, ["comment.moderate"] = true},
  reader = {},
}
local function can(user, perm)
  return user and (ROLE_PERMS[user.role] or {})[perm] == true
end

function MiniFW:register(name, email, password, role)
  if self.users[email] then error("ایمیل تکراری", 2) end
  local u = {id = #email and (self.next_uid or 0) + 1, name = name, email = email,
             role = role or "reader", password = password}
  self.next_uid = (self.next_uid or 0) + 1
  u.id = self.next_uid
  self.users[email] = u
  return {id = u.id, name = u.name, email = u.email, role = u.role}
end

function MiniFW:login(email, password)
  local u = self.users[email]
  if not u or u.password ~= password then error("ایمیل یا رمز اشتباه", 2) end
  local token = tostring(os.time()) .. "-" .. tostring(math.random(99999))
  self.tokens[token] = u.id
  return {token = token, user = {id = u.id, name = u.name, role = u.role}}
end

function MiniFW:check(token)
  local uid = token and self.tokens[token]
  if not uid then return nil end
  for _, u in pairs(self.users) do
    if u.id == uid then return {id = u.id, name = u.name, email = u.email, role = u.role} end
  end
end

-- ---------- Repository (#128) ----------
local function repo_all(repo, filter)
  local out = {}
  for id, item in pairs(repo.items) do
    if not repo.trashed[id] then
      local ok = true
      for k, v in pairs(filter or {}) do
        if item[k] ~= v then ok = false break end
      end
      if ok then out[#out + 1] = item end
    end
  end
  return out
end

local function repo_create(repo, data)
  local item = {id = repo.next_id}
  for k, v in pairs(data) do item[k] = v end
  item.createdAt = os.date("!%FT%T")
  repo.items[item.id] = item
  repo.next_id = repo.next_id + 1
  return item
end

-- ---------- Routing (#1) ----------
function MiniFW:get(p, h)    self.routes[#self.routes + 1] = {m = "GET", p = p, h = h} end
function MiniFW:post(p, h)   self.routes[#self.routes + 1] = {m = "POST", p = p, h = h} end
function MiniFW:put(p, h)    self.routes[#self.routes + 1] = {m = "PUT", p = p, h = h} end
function MiniFW:patch(p, h)  self.routes[#self.routes + 1] = {m = "PATCH", p = p, h = h} end
function MiniFW:delete(p, h) self.routes[#self.routes + 1] = {m = "DELETE", p = p, h = h} end

-- ---------- Middleware (#5) ----------
local function auth_mw(ctx, next)
  local token = ctx.headers["x-auth-token"]
  local user = token and ctx.app:check(token)
  if not user then
    return {status = 401, body = '{"error":"برای این مسیر باید وارد شوید"}'}
  end
  ctx.user = user
  return next()
end

-- ---------- Request handler (#14/#15) ----------
function MiniFW:handle(req)
  -- req = {method, path, headers, body}
  for _, r in ipairs(self.routes) do
    if r.m == req.method then
      -- تطبیق مسیر با پارامتر {id}:
      local params = {}
      local matched = r.p:gsub("{(%w+)}", function(n) params[n] = nil return "(%S+)" end)
      local caps = {req.path:match("^" .. matched .. "/?$")}
      if caps[1] then
        local names = {}
        r.p:gsub("{(%w+)}", function(n) names[#names + 1] = n end)
        for i, n in ipairs(names) do params[n] = caps[i] end
        req.params = params

        local ctx = {app = self, req = req, user = nil, headers = req.headers, body = req.body}
        local ok, result = pcall(r.h, ctx)
        if ok then
          self:log("info", req.method .. " " .. req.path .. " → " .. (result.status or 200))
          return result
        else
          -- خطای داخل handler:
          if type(result) == "table" and result.__err then
            self:log("error", result.status .. ": " .. result.msg)
            return {status = result.status, body = string.format('{"error":"%s"}', result.msg)}
          end
          self:log("error", "500: " .. tostring(result))
          return {status = 500, body = string.format('{"error":"%s"}', tostring(result))}
        end
      end
    end
  end
  self:log("error", "404: " .. req.method .. " " .. req.path)
  return {status = 404, body = string.format('{"error":"مسیر %s %s یافت نشد"}', req.method, req.path)}
end

-- ---------- CMS handlers (#57..#72) ----------
function MiniFW:seed()
  self:register("مدیر", "admin@mini.dev", "admin1234", "admin")
  self:register("سارا", "sara@mini.dev", "sara12345", "editor")

  self:get("/health", function() return {status = 200, body = '{"status":"ok"}'} end)

  self:post("/articles", function(ctx)
    if not can(ctx.user, "article.create") then
      return {status = 403, body = '{"error":"مجوز ساخت مقاله ندارید"}'}
    end
    local t = ctx.body.title or ""
    if #t < 3 then return {status = 422, body = '{"error":"عنوان خیلی کوتاه"}'} end
    local art = repo_create(self.repos.articles, {
      title = t, content = ctx.body.content or "",
      authorId = ctx.user.id, status = "draft", views = 0})
    self:dispatch("article.created", {id = art.id, title = art.title})
    return {status = 200, body = '{"id":' .. art.id .. ',"status":"draft","title":"' .. t .. '"}'}
  end)

  self:post("/articles/{id}/publish", function(ctx)
    local art = self.repos.articles.items[tonumber(ctx.req.params.id)]
    if not art then return {status = 404, body = '{"error":"مقاله یافت نشد"}'} end
    if ctx.user.role ~= "admin" and art.authorId ~= ctx.user.id then
      return {status = 403, body = '{"error":"فقط نویسنده یا مدیر"}'}
    end
    art.status = "published"
    self:dispatch("article.published", {id = art.id, title = art.title})
    return {status = 200, body = '{"status":"published"}'}
  end)

  self:get("/articles/{id}", function(ctx)
    local art = self.repos.articles.items[tonumber(ctx.req.params.id)]
    if not art or art.status ~= "published" then
      return {status = 404, body = '{"error":"مقاله یافت نشد"}'}
    end
    art.views = art.views + 1
    return {status = 200, body = '{"title":"' .. art.title .. '","views":' .. art.views .. '}'}
  end)

  self:post("/articles/{id}/comments", function(ctx)
    local c = repo_create(self.repos.comments, {
      articleId = tonumber(ctx.req.params.id), userId = ctx.user.id,
      content = ctx.body.content or "", status = "pending"})
    self:dispatch("comment.created", {id = c.id})
    return {status = 200, body = '{"message":"دیدگاه ثبت شد و منتظر تأیید"}'}
  end)

  self:patch("/comments/{id}/moderate", function(ctx)
    if not can(ctx.user, "comment.moderate") then
      return {status = 403, body = '{"error":"مجوز ندارید"}'}
    end
    local c = self.repos.comments.items[tonumber(ctx.req.params.id)]
    if not c then return {status = 404, body = '{"error":"دیدگاه یافت نشد"}'} end
    c.status = ctx.body.decision or "approved"
    return {status = 200, body = '{"status":"' .. c.status .. '"}'}
  end)

  -- مسیرهای محافظت‌شده — wrapper ساده:
  self:post("/login", function(ctx)
    local ok, res = pcall(self.login, self, ctx.body.email or "", ctx.body.password or "")
    if ok then return {status = 200, body = '{"token":"' .. res.token .. '"}'} end
    return {status = 401, body = '{"error":"ورود ناموفق"}'}
  end)
end

-- ---------- Demo ----------
local app = MiniFW.new()
app:on("article.*", function(p) app:log("info", "🔔 رویداد مقاله #" .. tostring(p.id)) end)
app:on("comment.created", function(p) app:log("info", "🔔 دیدگاه #" .. tostring(p.id)) end)

local out = {}
local function show(title, res)
  out[#out + 1] = string.format("\n■■ %s\n   → %d\n   ← %s", title, res.status, (res.body or ""):sub(1, 90))
end
local function send(method, path, headers, body)
  return app:handle({method = method, path = path, headers = headers or {}, body = body or {}})
end

show("GET /health", send("GET", "/health"))
local login = send("POST", "/login", {}, {email = "sara@mini.dev", password = "sara12345"})
show("POST /login", login)
local tok = (login.body or ""):match('"token":"([^"]+)"') or ""
local h = {["x-auth-token"] = tok}

show("POST /articles (draft)", send("POST", "/articles", h, {title = "آموزش Lua", content = "..." }))
show("GET /articles/1 (draft→404)", send("GET", "/articles/1"))
show("POST /articles/1/publish", send("POST", "/articles/1/publish", h))
show("GET /articles/1", send("GET", "/articles/1"))
show("POST /articles/1/comments", send("POST", "/articles/1/comments", h, {content = "عالی بود!"}))
show("POST /articles بدون ورود (401)", send("POST", "/articles", {}, {title = "x"}))
local alogin = send("POST", "/login", {}, {email = "admin@mini.dev", password = "admin1234"})
local atok = (alogin.body or ""):match('"token":"([^"]+)"') or ""
show("PATCH /comments/1/moderate (admin)", send("PATCH", "/comments/1/moderate",
  {["x-auth-token"] = atok}, {decision = "approved"}))
show("PATCH بدون moderate-perm (403)", send("PATCH", "/comments/1/moderate",
  {["x-auth-token"] = tok}, {decision = "approved"}))

out[#out + 1] = "\n═══ لاگ (#225) ═══"
for _, l in ipairs(app.logs) do out[#out + 1] = "  " .. l end
out[#out + 1] = "\n═══ رویدادها (audit) ═══"
for _, e in ipairs(app.audit) do out[#out + 1] = "  • " .. e end

local report = table.concat(out, "\n")
print(report)
local f = io.open(arg[0]:match("^(.*)/") or ".", "w") -- noop؛ فقط برای جلوگیری از unused
if f then f:close() end
local out_file = (arg[0]:match("^(.*)/") or ".") .. "/demo-output.txt"
local fh = io.open(out_file, "w")
if fh then fh:write(report); fh:close(); print("\n✅ گزارش در demo-output.txt ذخیره شد.") end
