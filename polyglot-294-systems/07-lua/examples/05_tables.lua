-- درس ۵: table — تنها ساختار داده (list + dict + record)
local list = {10, 20, 30}                -- 1-based!!
print(list[1], #list)                     -- 10 3

local user = {                            -- record / dict
  name = "سارا", role = "editor",
  profile = { email = "s@x.co" },         -- تو در تو
}
print(user.name, user["role"], user.profile.email)

-- ساخت پویا:
user.age = 25
user["new-key"] = "با فاصله"
print(user.age, user["new-key"])

-- table.insert/remove:
table.insert(list, 40)
table.insert(list, 1, 5)                  -- insert at index
table.remove(list, 1)
print(#list, table.concat(list, "-"))

-- آرایه‌ی تو در تو (مثل JSON):
local json_like = {
  users = { {id=1, name="a"}, {id=2, name="b"} },
  total = 2,
}
print(json_like.users[2].name, json_like.total)
