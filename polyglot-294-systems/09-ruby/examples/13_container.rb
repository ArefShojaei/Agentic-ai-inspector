# مثال ۱۳: Service Container (#7) + DI (#8) — با block
class Container
  def initialize
    @factories = {}
    @singletons = {}
  end

  # DSL: register(:repo) { InMemoryRepo.new }   /   register(:svc, singleton: true) { ... }
  def register(key, singleton: false, &factory)
    @factories[key] = { fn: factory, shared: singleton }
    self
  end

  def resolve(key)
    return @singletons[key] if @singletons.key?(key)
    rec = @factories.fetch(key) { raise KeyError, "«#{key}» ثبت نشده" }
    obj = rec[:fn].call(self)          # خود container به block می‌رسد (DI)
    @singletons[key] = obj if rec[:shared]
    obj
  end
end

class Repo
  def find(id) = id == 1 ? { name: "سارا" } : nil
end

class UserService
  def initialize(repo)                 # تزریق از constructor
    @repo = repo
  end
  def get(id)
    @repo.find(id) or raise "کاربر یافت نشد"
  end
end

c = Container.new
c.register(:repo, singleton: true) { Repo.new }
c.register(:users, singleton: true) { |cc| UserService.new(cc.resolve(:repo)) }

puts c.resolve(:users).get(1)
puts(c.resolve(:users).equal?(c.resolve(:users)) ? "singleton ✓" : "?!")

begin
  c.resolve(:missing)
rescue KeyError => e
  puts "خطا: #{e.message}"
end
