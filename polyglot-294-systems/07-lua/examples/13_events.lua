-- مثال ۱۳: Event Dispatcher (#12) + Observer (#13) + audit (#238)
local function event_bus()
  local listeners, audit = {}, {}
  local bus = {}
  function bus.on(event, fn)
    listeners[event] = listeners[event] or {}
    table.insert(listeners[event], fn)
  end
  function bus.dispatch(event, payload)
    audit[#audit + 1] = event
    for _, fn in ipairs(listeners[event] or {}) do fn(payload or {}) end
    -- wildcard "article.*":
    for pattern, fns in pairs(listeners) do
      if pattern:sub(-2) == ".*" and event:sub(1, #pattern - 1) == pattern:sub(1, -2) then
        for _, fn in ipairs(fns) do fn(payload or {}) end
      end
    end
  end
  function bus.history() return audit end
  return bus
end

local bus = event_bus()
bus.on("article.published", function(p) print("🔔 اعلان:", p.title) end)
bus.on("article.*", function(p) print("📊 آمار: رویداد مقاله") end)
bus.on("comment.created", function(p) print("💬 دیدگاه #", p.id) end)

bus.dispatch("article.published", {id = 1, title = "آموزش Lua"})
bus.dispatch("comment.created", {id = 5})

for _, e in ipairs(bus:history()) do print("•", e) end
