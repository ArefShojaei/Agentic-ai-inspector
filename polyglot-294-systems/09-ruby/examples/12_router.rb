# مثال ۱۲: Routing System (#1) — DSL روبی: app.get '/users/:id' do ... end
class Router
  Route = Struct.new(:method, :segments, :handler)

  def initialize
    @routes = []
  end

  # DSL: متدها را داینامیک می‌سازیم — get/post/put/delete
  %w[get post put patch delete].each do |m|
    define_method(m) do |pattern, &block|
      add_route(m.upcase, pattern, block)
      self                         # chainable
    end
  end

  def add_route(method, pattern, handler)
    segments = pattern.split("/").reject(&:empty?)
    @routes << Route.new(method, segments, handler)
  end

  def dispatch(method, path)
    parts = path.split("/").reject(&:empty?)
    @routes.each do |route|
      next unless route.method == method
      params = match(route.segments, parts)
      return route.handler.call(params) if params
    end
    "❌ 404: #{method} #{path}"
  end

  private

  def match(segments, parts)
    return nil unless segments.size == parts.size
    params = {}
    segments.each_with_index do |seg, i|
      if seg.start_with?(":")
        params[seg[1..]] = parts[i]
      elsif seg != parts[i]
        return nil
      end
    end
    params
  end
end

app = Router.new
app.get "/users" do |p|
  "[GET] لیست کاربران"
end
app.get "/users/:id" do |p|
  "[GET] کاربر #{p['id']}"
end
app.post "/users" do |p|
  "[POST] ساخت کاربر"
end
app.delete "/users/:id" do |p|
  "[DELETE] حذف #{p['id']}"
end

puts app.dispatch("GET", "/users")
puts app.dispatch("GET", "/users/42")
puts app.dispatch("POST", "/users")
puts app.dispatch("DELETE", "/users/42")
puts app.dispatch("GET", "/none")
