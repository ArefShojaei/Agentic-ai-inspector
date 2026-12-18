# 🚀 MiniFW-Ruby — مینی‌فریم‌ورک CMS با DSL روبی (الگوهای فایل زمینه)
# اجرا: ruby project/minifw.rb
# سیستم‌ها: Routing#1 Middleware#5 Container#7/DI#8 Events#11-13
# Auth#21-40 Validation#134 Repository#128 CMS#57-72 Exception#15

# ---------- Errors (#15) ----------
class AppError < StandardError
  attr_reader :status
  def initialize(msg, status = 500)
    super(msg)
    @status = status
  end
end

# ---------- Container (#7) + DI (#8) ----------
class Container
  def initialize
    @factories, @singletons = {}, {}
  end
  def register(key, singleton: false, &fn)
    @factories[key] = { fn: fn, shared: singleton }
    self
  end
  def resolve(key)
    return @singletons[key] if @singletons.key?(key)
    rec = @factories.fetch(key) { raise AppError.new("«#{key}» ثبت نشده", 500) }
    obj = rec[:fn].call(self)
    @singletons[key] = obj if rec[:shared]
    obj
  end
end

# ---------- Events (#11..13) ----------
class EventBus
  def initialize
    @listeners, @audit = Hash.new { |h, k| h[k] = [] }, []
  end
  def on(pattern, &fn)
    @listeners[pattern] << fn
  end
  def dispatch(event, payload = {})
    @audit << [event, Time.now.strftime("%H:%M:%S")]
    @listeners.each do |pattern, fns|
      match = pattern == event ||
              (pattern.end_with?(".*") && event.start_with?(pattern[0..-3]))
      fns.each { |fn| fn.call(payload) } if match
    end
  end
  attr_reader :audit
end

# ---------- Repository (#128) ----------
class InMemoryRepo
  def initialize
    @items, @next_id, @trashed = {}, 1, {}
  end
  def create(data)
    item = data.merge(id: @next_id, created_at: Time.now.to_s)
    @items[@next_id] = item
    @next_id += 1
    item.dup
  end
  def find(id)
    k = normalize(id)
    return nil if k.nil? || @trashed[k]
    @items[k]&.dup
  end
  def all(page: 1, per_page: 10, filter: {}, sort: nil)
    items = @items.reject { |id, _| @trashed[id] }.values
    filter.each { |k, v| items = items.select { |i| i[k] == v } }
    items.sort_by! { |i| sort[:by].to_s } if sort
    items.reverse! if sort&.dig(:dir) == :desc
    { data: items[(page - 1) * per_page, per_page] || [],
      meta: { total: items.size, page: page } }
  end
  def update(id, changes)
    k = normalize(id)
    return nil if k.nil? || @trashed[k] || !@items[k]
    @items[k].merge!(changes)
    @items[k].dup
  end
  def delete(id)                       # Soft Delete #147
    k = normalize(id)
    return false if k.nil? || !@items[k]
    @trashed[k] = true
    true
  end
  def count = @items.reject { |id, _| @trashed[id] }.size

  private
  def normalize(id)
    id.to_s.match?(/\A\d+\z/) ? id.to_i : id
  end
end

# ---------- Auth (#21..#40) ----------
ROLE_PERMS = {
  admin: %i[article_create article_update article_delete comment_moderate],
  editor: %i[article_create article_update comment_moderate],
  reader: []
}.freeze

def can?(user, perm)
  user && ROLE_PERMS.fetch(user[:role], []).include?(perm)
end

class AuthService
  def initialize
    @users, @tokens = [], {}
  end
  def register(name, email, password, role = :reader)
    raise AppError.new("ایمیل تکراری", 409) if @users.any? { |u| u[:email] == email }
    u = { id: @users.size + 1, name: name, email: email, role: role, password: password }
    @users << u
    safe(u)
  end
  def login(email, password)
    u = @users.find { |x| x[:email] == email && x[:password] == password }
    raise AppError.new("ایمیل یا رمز اشتباه", 401) unless u
    token = format("%d-%06d", Time.now.to_i, rand(1_000_000))
    @tokens[token] = u[:id]
    { token: token, user: safe(u) }
  end
  def check(token)
    uid = @tokens[token]
    u = @users.find { |x| x[:id] == uid }
    u && safe(u)
  end
  def safe(u) = u.reject { |k, _| k == :password }
end

# ---------- Router (#1) — DSL ----------
Route = Struct.new(:method, :segments, :handler)
class Router
  def initialize = @routes = []
  %w[get post put patch delete].each do |m|
    define_method(m) do |pattern, &blk|
      @routes << Route.new(m.upcase, pattern.split("/").reject(&:empty?), blk)
      self
    end
  end
  def match(method, path)
    parts = path.split("/").reject(&:empty?)
    @routes.each do |r|
      next unless r.method == method
      params = nil
      if r.segments.size == parts.size
        params = {}
        ok = r.segments.each_with_index.all? do |seg, i|
          if seg.start_with?(":")
            params[seg[1..]] = parts[i]; true
          else
            seg == parts[i]
          end
        end
        return [r.handler, params] if ok
      end
    end
    nil
  end
end

# ---------- CMS Services (#57..72) ----------
class ArticleService
  def initialize(repo, bus)
    @repo, @bus = repo, bus
  end
  def self.slugify(t)
    t.downcase.strip.gsub(/\s+/, "-").gsub(/-{2,}/, "-")
  end
  def create(user, data)
    art = @repo.create({ title: data[:title], content: data[:content] || "",
                         author_id: user[:id], status: "draft", views: 0 })
    @bus.dispatch("article.created", id: art[:id], title: art[:title])
    art
  end
  def publish(user, id)
    art = @repo.find(id)
    raise AppError.new("مقاله یافت نشد", 404) unless art
    unless user[:role] == :admin || art[:author_id] == user[:id]
      raise AppError.new("فقط نویسنده یا مدیر", 403)
    end
    upd = @repo.update(id, status: "published")
    @bus.dispatch("article.published", id: upd[:id], title: upd[:title])
    upd
  end
  def read(id)
    art = @repo.find(id)
    raise AppError.new("مقاله یافت نشد", 404) unless art && art[:status] == "published"
    @repo.update(id, views: art[:views] + 1)
  end
  def published(q = {})
    @repo.all(page: q[:page] || 1, per_page: 5,
              filter: { status: "published" }, sort: { by: :id, dir: :desc })
  end
end

class CommentService
  def initialize(repo, bus)
    @repo, @bus = repo, bus
  end
  def add(user, article_id, content)
    c = @repo.create({ article_id: article_id.to_i, user_id: user[:id],
                       content: content, status: "pending" })
    @bus.dispatch("comment.created", id: c[:id])
    c
  end
  def moderate(user, id, decision)
    raise AppError.new("مجوز ندارید", 403) unless can?(user, :comment_moderate)
    upd = @repo.update(id, status: decision)
    raise AppError.new("دیدگاه یافت نشد", 404) unless upd
    upd
  end
  def approved(article_id)
    @repo.all(filter: { article_id: article_id.to_i, status: "approved" })[:data]
  end
  def pending = @repo.all(filter: { status: "pending" })[:data]
end

# ---------- Application (#14/#15/#18) ----------
class Application
  attr_reader :router, :bus, :auth, :repos, :container, :logs

  def initialize
    @router, @bus, @auth = Router.new, EventBus.new, AuthService.new
    @repos = { articles: InMemoryRepo.new, comments: InMemoryRepo.new }
    @container = Container.new
    @logs = []
    register_services
    define_routes
    listen_events
  end

  def register_services                    # Service Provider (#18)
    @container.register(:articles, singleton: true) do |_|
      ArticleService.new(@repos[:articles], @bus)
    end
    @container.register(:comments, singleton: true) { |_| CommentService.new(@repos[:comments], @bus) }
  end

  def listen_events
    @bus.on("article.*") { |p| @logs << "🔔 رویداد مقاله ##{p[:id]}" }
    @bus.on("comment.created") { |p| @logs << "🔔 دیدگاه ##{p[:id]} در انتظار تأیید" }
  end

  def define_routes
    articles = @container.resolve(:articles)
    comments = @container.resolve(:comments)

    @router.get "/health" do
      { status: 200, json: { status: "ok" } }
    end
    @router.post "/register" do |ctx|
      user = @auth.register(ctx.dig(:body, :name) || "بدون‌نام",
                            ctx.dig(:body, :email) || "x@y.z",
                            ctx.dig(:body, :password) || "12345678",
                            :reader)
      { status: 200, json: { message: "ثبت‌نام موفق", user: user } }
    end
    @router.post "/login" do |ctx|
      result = @auth.login(ctx.dig(:body, :email).to_s, ctx.dig(:body, :password).to_s)
      { status: 200, json: result }
    end
    @router.get "/articles" do |ctx|
      { status: 200, json: articles.published(ctx[:query] || {}) }
    end
    @router.get "/articles/:id" do |ctx|
      { status: 200, json: articles.read(ctx[:params]["id"]) }
    end
    @router.post "/articles" do |ctx|
      user = require_user(ctx)
      raise AppError.new("مجوز ساخت مقاله ندارید", 403) unless can?(user, :article_create)
      art = articles.create(user, { title: ctx.dig(:body, :title),
                                    content: ctx.dig(:body, :content) })
      { status: 200, json: art }
    end
    @router.post "/articles/:id/publish" do |ctx|
      user = require_user(ctx)
      { status: 200, json: articles.publish(user, ctx[:params]["id"]) }
    end
    @router.post "/articles/:id/comments" do |ctx|
      user = require_user(ctx)
      c = comments.add(user, ctx[:params]["id"], ctx.dig(:body, :content).to_s)
      { status: 200, json: { message: "دیدگاه ثبت شد (pending)", comment: c } }
    end
    @router.get "/articles/:id/comments" do |ctx|
      { status: 200, json: { data: comments.approved(ctx[:params]["id"]) } }
    end
    @router.patch "/comments/:id/moderate" do |ctx|
      user = require_user(ctx)
      { status: 200, json: comments.moderate(user, ctx[:params]["id"],
                        ctx.dig(:body, :decision) || "approved") }
    end
  end

  def require_user(ctx)                    # Middleware auth به‌صورت inline (#21)
    user = @auth.check(ctx.dig(:headers, "x-auth-token"))
    raise AppError.new("برای این مسیر باید وارد شوید", 401) unless user
    user
  end

  # ---------- Request lifecycle (#14) ----------
  def handle(req)
    found = @router.match(req[:method], path_only(req[:path]))
    raise AppError.new("مسیر «#{req[:method]} #{req[:path]}» یافت نشد", 404) unless found
    handler, params = found
    ctx = { params: params, query: query_of(req[:path]),
            body: req[:body] || {}, headers: req[:headers] || {} }
    result = handler.call(ctx)
    @logs << "📝 #{req[:method]} #{req[:path]} → #{result[:status]}"
    result
  rescue AppError => e
    @logs << "⛔ #{e.status}: #{e.message}"
    { status: e.status, json: { error: e.message } }
  rescue StandardError => e               # Error Handler (#16)
    @logs << "💥 500: #{e.message}"
    { status: 500, json: { error: e.message.to_s } }
  end

  def path_only(p) = p.to_s.split("?").first
  def query_of(p)
    q = {}
    p.to_s.split("?")[1]&.split("&")&.each do |pair|
      k, v = pair.split("=", 2)
      q[k] = v
    end
    q
  end
end

# ---------------- Demo ----------------
app = Application.new
app.auth.register("مدیر", "admin@mini.dev", "admin1234", :admin)
app.auth.register("سارا", "sara@mini.dev", "sara12345", :editor)

out = []
show = lambda { |title, res| out << "\n■■ #{title}\n   → #{res[:status]}\n   ← #{res[:json].to_s[0, 110]}" }
send_ = lambda { |m, u, h = {}, b = {}| app.handle(method: m, path: u, headers: h, body: b) }

show.("GET /health", send_.("GET", "/health"))
login = send_.("POST", "/login", {}, { email: "sara@mini.dev", password: "sara12345" })
show.("POST /login (editor)", login)
tok = { "x-auth-token" => login[:json][:token] }

show.("POST /articles (draft)", send_.("POST", "/articles", tok,
       { title: "آموزش Ruby", content: "Ruby برای شادی برنامه‌نویس..." }))
show.("GET /articles/1 (draft→404)", send_.("GET", "/articles/1"))
show.("POST /articles/1/publish", send_.("POST", "/articles/1/publish", tok))
show.("GET /articles/1", send_.("GET", "/articles/1"))
show.("POST /articles/1/comments", send_.("POST", "/articles/1/comments", tok, { content: "عالی بود!" }))
show.("GET /articles/1/comments (خالی)", send_.("GET", "/articles/1/comments"))

alogin = send_.("POST", "/login", {}, { email: "admin@mini.dev", password: "admin1234" })
atok = { "x-auth-token" => alogin[:json][:token] }
show.("PATCH /comments/1/moderate (admin)", send_.("PATCH", "/comments/1/moderate", atok, { decision: "approved" }))
show.("PATCH /comments/1/moderate (editor→ok مجوز دارد)", send_.("PATCH", "/comments/1/moderate", tok, { decision: "rejected" }))
show.("POST /articles بدون توکن (401)", send_.("POST", "/articles", {}, { title: "x" }))
show.("GET /none (404)", send_.("GET", "/none"))

out << "\n═══ لاگ (#225) ═══"
app.logs.each { |l| out << "  #{l}" }
out << "\n═══ رویدادها (audit #238) ═══"
app.bus.audit.each { |name, at| out << "  • #{name} @#{at}" }

report = out.join("\n")
puts report
File.write(File.join(__dir__, "demo-output.txt"), report)
puts "\n✅ گزارش در demo-output.txt ذخیره شد."
