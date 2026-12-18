-- درس ۹: خطا — error/assert/pcall (پایه‌ی Exception Handler #15)
local function find_article(id)
  if id <= 0 then
    error({code = 422, msg = "شناسه باید مثبت باشد"}, 2)   -- object error
  end
  if id > 100 then
    error({code = 404, msg = "مقاله یافت نشد"}, 2)
  end
  return {id = id, title = "مقاله " .. id}
end

for _, id in ipairs({5, 0, 150}) do
  local ok, result = pcall(find_article, id)          -- try/catch بومی Lua
  if ok then
    print("✅", result.title)
  else
    -- result همان چیزی است که error پرتاب کرده:
    print("⛔", result.code, result.msg)
  end
end

-- assert — وقتی شرط نقض شود error می‌دهد:
local v = assert(tonumber("42"), "عدد نامعتبر")
print(v)

-- xpcall با traceback (مثل stack trace):
local ok2, err2 = xpcall(function() error("boom") end, debug.traceback)
print(ok2, type(err2))     -- false string (شامل traceback)
