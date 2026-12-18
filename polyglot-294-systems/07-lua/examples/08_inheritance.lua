-- درس ۸: وراثت — metatable زنجیره‌ای (همان الگوی Repository فایل زمینه)

local BaseRepo = {}
BaseRepo.__index = BaseRepo

function BaseRepo.new(cls)
  local self = setmetatable({}, cls or BaseRepo)
  self.items = {}
  self.next_id = 1
  return self
end

function BaseRepo:create(data)
  local item = {id = self.next_id, createdAt = os.date("!%FT%T")}
  for k, v in pairs(data) do item[k] = v end
  self.items[item.id] = item
  self.next_id = self.next_id + 1
  return item
end

function BaseRepo:find(id) return self.items[id] end
function BaseRepo:all()
  local out = {}
  for _, v in pairs(self.items) do out[#out + 1] = v end
  return out
end

-- زیرکلاس: metatableِ __index به کلاس والد اشاره می‌کند:
local ArticleRepo = {}
ArticleRepo.__index = ArticleRepo
setmetatable(ArticleRepo, {__index = BaseRepo})      -- وراثت!

function ArticleRepo.new()
  return BaseRepo.new(ArticleRepo)
end

-- متد مخصوص زیرکلاس:
function ArticleRepo:published()
  local out = {}
  for _, a in pairs(self.items) do
    if a.status == "published" then out[#out + 1] = a end
  end
  return out
end

local repo = ArticleRepo.new()
repo:create({title = "Lua OOP", status = "published"})
repo:create({title = "Draft", status = "draft"})
print(#repo:all(), #repo:published())
print(repo:find(1).title)
