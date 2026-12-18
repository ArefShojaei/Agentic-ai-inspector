# مثال ۱۴: Middleware (#5) — onion با block
class Pipeline
  def initialize
    @stack = []
  end

  def use(&mw)
    @stack << mw
    self
  end

  def handle(ctx, &core)
    dispatch = lambda do |i|
      if i < @stack.size
        @stack[i].call(ctx) { dispatch.call(i + 1) }
      else
        core.call(ctx)
      end
    end
    dispatch.call(0)
  end
end

logger = lambda do |ctx, &next_blk|
  result = next_blk.call
  puts "📝 #{ctx[:method]} #{ctx[:path]} → #{ctx[:status]}"
  result
end

auth = lambda do |ctx, &next_blk|
  if ctx[:token].nil?
    ctx[:status] = 401
    "⛔ ورود لازم است"
  else
    ctx[:user] = { name: "سارا", role: "editor" }
    next_blk.call
  end
end

staff_only = lambda do |ctx, &next_blk|
  if ctx.dig(:user, :role) != "admin"
    ctx[:status] = 403
    "⛔ نقش کافی نیست"
  else
    next_blk.call
  end
end

pipe = Pipeline.new.use(&logger).use(&auth).use(&staff_only)
core = lambda { |ctx| ctx[:status] = 200; "✅ داشبورد #{ctx.dig(:user, :name)}" }

puts pipe.handle({ method: "GET", path: "/admin", token: "t" }, &core)
puts pipe.handle({ method: "GET", path: "/admin", token: nil }, &core)
puts pipe.handle({ method: "GET", path: "/admin", token: "t" }, &core)  # editor → 403
