// main: نقطه‌ی ورود — بوت فریم‌ورک (Container + DI)، ثبت مسیرها،
// middlewareها و اجرای سناریوی کامل CMS به‌عنوان دمو.
// خروجی این برنامه در demo-output.txt ذخیره می‌شود.
package main

import (
	"fmt"
	"strconv"
	"strings"
	"time"

	"polyglot/minifw/auth"
	"polyglot/minifw/cms"
	"polyglot/minifw/core"
	"polyglot/minifw/repository"
)

func main() {
	fmt.Println("════════════════════════════════════════════════════════════════")
	fmt.Println("  MiniFW (Go) — مینی‌فریم‌ورک CMS با سیستم‌های فایل زمینه")
	fmt.Println("  فقط stdlib · بدون وابستگی خارجی · go 1.22+")
	fmt.Println("════════════════════════════════════════════════════════════════")

	// ─── بوت: Container (#7) + DI (#8) ───
	container := core.NewContainer()

	// سرویس‌ها با Singleton ثبت می‌شوند؛ وابستگی‌ها از Container resolve می‌گردند
	core.Singleton(container, func(c *core.Container) *core.Logger { return core.NewLogger() })
	core.Singleton(container, func(c *core.Container) *core.EventBus { return core.NewEventBus() })
	core.Singleton(container, func(c *core.Container) *core.JobQueue { return core.NewJobQueue(64) })
	core.Singleton(container, func(c *core.Container) repository.Repository[*auth.User] {
		return repository.NewInMemory[*auth.User]()
	})
	core.Singleton(container, func(c *core.Container) repository.Repository[*cms.Article] {
		return repository.NewInMemory[*cms.Article]()
	})
	core.Singleton(container, func(c *core.Container) repository.Repository[*cms.Comment] {
		return repository.NewInMemory[*cms.Comment]()
	})
	core.Singleton(container, func(c *core.Container) *auth.Service {
		users := core.Resolve[repository.Repository[*auth.User]](c)
		return auth.NewService(users)
	})
	core.Singleton(container, func(c *core.Container) *cms.ArticleService {
		arts := core.Resolve[repository.Repository[*cms.Article]](c)
		bus := core.Resolve[*core.EventBus](c)
		return cms.NewArticleService(arts, bus)
	})
	core.Singleton(container, func(c *core.Container) *cms.CommentService {
		comments := core.Resolve[repository.Repository[*cms.Comment]](c)
		arts := core.Resolve[repository.Repository[*cms.Article]](c)
		bus := core.Resolve[*core.EventBus](c)
		return cms.NewCommentService(comments, arts, bus)
	})

	logger := core.Resolve[*core.Logger](container)
	bus := core.Resolve[*core.EventBus](container)
	queue := core.Resolve[*core.JobQueue](container)
	authSvc := core.Resolve[*auth.Service](container)
	articles := core.Resolve[*cms.ArticleService](container)
	comments := core.Resolve[*cms.CommentService](container)

	// ─── Event Bus (#11-13): شنونده‌ها + اتصال رویداد → Job Queue ───
	busDone := bus.Run()
	bus.Listen("user.registered", func(e core.Event) {
		fmt.Printf("EVENT  📧 → ایمیل خوش‌آمد به %v\n", e.Payload["email"])
	})
	bus.Listen("article.published", func(e core.Event) {
		fmt.Printf("EVENT  🔔 → اعلان انتشار «%v» برای دنبال‌کنندگان\n", e.Payload["slug"])
	})
	bus.Listen("comment.moderated", func(e core.Event) {
		fmt.Printf("EVENT  📋 → گزارش مدیریت دیدگاه #%v (%v)\n", e.Payload["id"], e.Payload["status"])
	})
	// الگوی Queue Listener (#169): رویداد → کار سنگین در صف
	core.DrainEvents(bus, queue, "user.registered", "job.welcome.email")
	core.DrainEvents(bus, queue, "article.published", "job.notify.followers")
	attempts := 0
	queue.Handle("job.welcome.email", func(j core.Job) error {
		attempts++
		if attempts < 3 { // شبیه‌سازی خطای گذرا → Retry (#174)
			return fmt.Errorf("خطای موقت سرویس ایمیل")
		}
		fmt.Printf("QUEUE  ✅ job «job.welcome.email» برای %v ارسال شد (پس از %d تلاش)\n", j.Payload["email"], j.Attempts+1)
		return nil
	})
	queue.Handle("job.notify.followers", func(j core.Job) error {
		fmt.Printf("QUEUE  ✅ job «job.notify.followers» برای «%v» انجام شد\n", j.Payload["slug"])
		return nil
	})

	// ─── App + Middleware Pipeline (#5) ───
	rateLimiter := core.NewRateLimiter(100, 10*time.Second) // #39 (دمو ۳۰+ درخواست دارد؛ سقف ۱۰۰)
	app := &core.App{Router: core.NewRouter()}

	// authGate (#21): مسیرهای محافظت‌شده توکن می‌خواهند؛ بقیه عمومی‌اند
	isProtected := func(method, path string) bool {
		switch {
		case method == "GET" && (path == "/me" || strings.HasPrefix(path, "/admin")):
			return true
		case method == "POST" && (path == "/logout" || path == "/articles" || strings.HasPrefix(path, "/articles/")):
			return true
		case method == "PUT" || method == "DELETE" || method == "PATCH":
			return true
		}
		return false
	}
	requireAuth := func(req *core.Request, next func(*core.Request) *core.Response) *core.Response {
		if !isProtected(req.Method, req.Path) {
			return next(req) // مسیر عمومی — بدون توکن
		}
		if req.Token == "" {
			return core.JSON(401, core.ErrorBody("برای این عملیات باید وارد شوید", nil))
		}
		user, ok := authSvc.Authenticate(req.Token)
		if !ok {
			return core.JSON(401, core.ErrorBody("توکن نامعتبر یا منقضی است", nil))
		}
		req.Body["_user"] = user
		req.Body["_currentUserID"] = user.ID
		return next(req)
	}

	app.Pipeline = core.NewPipeline(
		logger.Middleware(),      // لاگ هر درخواست
		rateLimiter.Middleware(), // محدودساز نرخ
		requireAuth,              // احراز هویت مسیرهای محافظت‌شده
		core.SecurityHeaders(),   // هدرهای امنیتی + CORS
	)

	// ─── Validatorها (#134) ───
	registerValidator := core.NewValidator()
	registerValidator.Rule("name", core.Required("نام الزامی است"))
	registerValidator.Rule("email", core.Required("ایمیل الزامی است"))
	registerValidator.Rule("email", core.IsEmail())
	registerValidator.Rule("password", core.Required("گذرواژه الزامی است"))
	registerValidator.Rule("password", core.MinLen(6))

	articleValidator := core.NewValidator()
	articleValidator.Rule("title", core.Required("عنوان الزامی است"))
	articleValidator.Rule("title", core.MinLen(3))
	articleValidator.Rule("title", core.MaxLen(120))
	articleValidator.Rule("content", core.Required("محتوا الزامی است"))

	commentValidator := core.NewValidator()
	commentValidator.Rule("body", core.Required("متن دیدگاه الزامی است"))
	commentValidator.Rule("body", core.MinLen(2))

	// ─── ثبت مسیرها (#1) ───
	router := app.Router

	router.Post("/register", func(req *core.Request) *core.Response { // #24
		if errs := registerValidator.Validate(req.Body); errs.Any() {
			return core.JSON(422, core.ErrorBody("اعتبارسنجی ناموفق", errs))
		}
		role := auth.Role("reader")
		if r, ok := req.Body["role"].(string); ok {
			role = auth.Role(r)
		}
		u, err := authSvc.Register(req.Body["name"].(string), req.Body["email"].(string), req.Body["password"].(string), role)
		if err != nil {
			return core.JSON(409, core.ErrorBody(err.Error(), nil))
		}
		bus.Publish("user.registered", map[string]any{"email": u.Email, "userID": u.ID})
		return core.JSON(201, map[string]any{"message": "ثبت‌نام موفق", "user": publicUser(u)})
	})

	router.Post("/login", func(req *core.Request) *core.Response { // #23
		token, user, err := authSvc.Login(req.Body["email"].(string), req.Body["password"].(string))
		if err != nil {
			return core.JSON(401, core.ErrorBody(err.Error(), nil))
		}
		return core.JSON(200, map[string]any{"token": token, "user": publicUser(user)})
	})

	router.Post("/logout", func(req *core.Request) *core.Response { // #25
		authSvc.Logout(req.Token)
		return core.JSON(200, map[string]any{"message": "خروج انجام شد"})
	})

	router.Get("/me", func(req *core.Request) *core.Response {
		user := req.Body["_user"].(*auth.User)
		return core.JSON(200, map[string]any{"user": publicUser(user)})
	})

	router.Get("/articles", func(req *core.Request) *core.Response { // #138 Pagination
		page := 1
		if p, err := strconv.Atoi(req.Query["page"]); err == nil {
			page = p
		}
		items, meta := repository.Paginate(articles.ListPublished(), page, 5)
		return core.JSON(200, map[string]any{"data": publicArticles(items), "meta": meta})
	})

	router.Get("/articles/{id}", func(req *core.Request) *core.Response {
		id, _ := strconv.Atoi(req.Params["id"])
		a, err := articles.Get(id)
		if err != nil {
			return core.JSON(404, core.ErrorBody(err.Error(), nil))
		}
		return core.JSON(200, map[string]any{"article": publicArticle(a)})
	})

	router.Post("/articles", func(req *core.Request) *core.Response { // #57 + #69
		user := req.Body["_user"].(*auth.User)
		if !auth.Can(user, "article.create") {
			return core.JSON(403, core.ErrorBody("نقش شما اجازه‌ی ساخت مقاله ندارد", nil))
		}
		if errs := articleValidator.Validate(req.Body); errs.Any() {
			return core.JSON(422, core.ErrorBody("اعتبارسنجی ناموفق", errs))
		}
		a, _ := articles.Create(user.ID, req.Body["title"].(string), req.Body["content"].(string))
		return core.JSON(201, map[string]any{"article": publicArticle(a), "hint": "به‌صورت draft ذخیره شد"})
	})

	router.Put("/articles/{id}", func(req *core.Request) *core.Response { // #37 Policy
		id, _ := strconv.Atoi(req.Params["id"])
		user := req.Body["_user"].(*auth.User)
		owned, err := articles.RepoFindByID(id)
		if err != nil {
			return core.JSON(404, core.ErrorBody(err.Error(), nil))
		}
		if !auth.AuthorPolicy(owned.AuthorID)(user) {
			return core.JSON(403, core.ErrorBody("فقط نویسنده یا مدیر می‌تواند مقاله را ویرایش کند", nil))
		}
		a, err := articles.Update(id, req.Body["title"].(string), req.Body["content"].(string))
		if err != nil {
			return core.JSON(404, core.ErrorBody(err.Error(), nil))
		}
		return core.JSON(200, map[string]any{"article": publicArticle(a)})
	})

	router.Delete("/articles/{id}", func(req *core.Request) *core.Response { // #147
		id, _ := strconv.Atoi(req.Params["id"])
		user := req.Body["_user"].(*auth.User)
		owned, err := articles.RepoFindByID(id)
		if err != nil {
			return core.JSON(404, core.ErrorBody(err.Error(), nil))
		}
		if !auth.AuthorPolicy(owned.AuthorID)(user) {
			return core.JSON(403, core.ErrorBody("فقط نویسنده یا مدیر می‌تواند مقاله را حذف کند", nil))
		}
		if err := articles.SoftDelete(id); err != nil {
			return core.JSON(404, core.ErrorBody(err.Error(), nil))
		}
		return core.JSON(200, map[string]any{"message": "مقاله حذف منطقی شد (soft delete)"})
	})

	router.Post("/articles/{id}/like", func(req *core.Request) *core.Response { // #61
		id, _ := strconv.Atoi(req.Params["id"])
		user := req.Body["_user"].(*auth.User)
		if err := articles.Like(id, user.ID); err != nil {
			return core.JSON(404, core.ErrorBody(err.Error(), nil))
		}
		return core.JSON(200, map[string]any{"message": "لایک ثبت شد"})
	})

	router.Post("/articles/{id}/comments", func(req *core.Request) *core.Response { // #60
		id, _ := strconv.Atoi(req.Params["id"])
		user := req.Body["_user"].(*auth.User)
		if errs := commentValidator.Validate(req.Body); errs.Any() {
			return core.JSON(422, core.ErrorBody("اعتبارسنجی ناموفق", errs))
		}
		c, err := comments.Create(id, user.ID, req.Body["body"].(string))
		if err != nil {
			return core.JSON(404, core.ErrorBody(err.Error(), nil))
		}
		return core.JSON(201, map[string]any{"comment": publicComment(c), "hint": "در انتظار تأیید مدیر (pending)"})
	})

	router.Get("/articles/{id}/comments", func(req *core.Request) *core.Response {
		id, _ := strconv.Atoi(req.Params["id"])
		list := comments.ApprovedOf(id)
		return core.JSON(200, map[string]any{"data": publicComments(list)})
	})

	router.Patch("/comments/{id}/moderate", func(req *core.Request) *core.Response { // #66
		id, _ := strconv.Atoi(req.Params["id"])
		user := req.Body["_user"].(*auth.User)
		if !auth.AdminOnly(user) {
			return core.JSON(403, core.ErrorBody("مدیریت دیدگاه فقط با نقش admin مجاز است", nil))
		}
		decision, _ := req.Body["decision"].(string)
		c, err := comments.Moderate(id, decision)
		if err != nil {
			return core.JSON(404, core.ErrorBody(err.Error(), nil))
		}
		return core.JSON(200, map[string]any{"comment": publicComment(c)})
	})

	router.Get("/admin/dashboard", func(req *core.Request) *core.Response { // #54/#55
		user := req.Body["_user"].(*auth.User)
		if user.Role != auth.RoleAdmin && user.Role != auth.RoleWriter {
			return core.JSON(403, core.ErrorBody("داشبورد فقط برای نقش‌های مدیریتی است", nil))
		}
		users := core.Resolve[repository.Repository[*auth.User]](container)
		return core.JSON(200, map[string]any{
			"stats": map[string]any{
				"users":           users.Count(),
				"articles":        articles.CountAll(),
				"published":       len(articles.ListPublished()),
				"pendingComments": len(comments.Pending()),
			},
		})
	})

	router.Get("/health", func(req *core.Request) *core.Response { // #232
		return core.JSON(200, map[string]any{"status": "ok", "app": "MiniFW-Go", "time": time.Now().Format(time.RFC3339)})
	})

	// ─── صحنه‌ی سناریو: helper ارسال درخواست ───
	tokens := map[string]string{}
	send := func(who, method, path string, body map[string]any) *core.Response {
		req := &core.Request{Method: method, Path: path, Query: map[string]string{}, Body: map[string]any{}, IP: "127.0.0.1"}
		for k, v := range body {
			req.Body[k] = v
		}
		if t, ok := tokens[who]; ok {
			req.Token = t
		}
		return app.Handle(req)
	}
	login := func(email, pw string) string {
		res := send("", "POST", "/login", map[string]any{"email": email, "password": pw})
		token, _ := res.Body.(map[string]any)["token"].(string)
		return token
	}

	printResult := func(res *core.Response) {
		fmt.Printf("   → %d\n", res.Status)
		if res.Status >= 400 {
			fmt.Printf("   ← خطا: %v\n", res.Body)
		} else {
			fmt.Printf("   ← %v\n", res.Body)
		}
	}

	// ─── سناریوی end-to-end ───
	fmt.Println("\n── ۱) ثبت‌نام و ورود (Authentication #21-25) ──")
	fmt.Println("■ POST /register (نویسنده سارا)")
	printResult(send("", "POST", "/register", map[string]any{"name": "سارا احمدی", "email": "sara@mini.dev", "password": "secret123", "role": "writer"}))
	fmt.Println("■ POST /register (مدیر رضا)")
	printResult(send("", "POST", "/register", map[string]any{"name": "رضا مدیر", "email": "admin@mini.dev", "password": "admin123", "role": "admin"}))
	fmt.Println("■ POST /register (خواننده مینا)")
	printResult(send("", "POST", "/register", map[string]any{"name": "مینا رستمی", "email": "mina@mini.dev", "password": "reader123", "role": "reader"}))
	fmt.Println("■ POST /register (اعتبارسنجی ناموفق → 422)")
	printResult(send("", "POST", "/register", map[string]any{"name": "", "email": "بد", "password": "12"}))
	fmt.Println("■ POST /register (ایمیل تکراری → 409)")
	printResult(send("", "POST", "/register", map[string]any{"name": "سارا دوباره", "email": "sara@mini.dev", "password": "secret123", "role": "reader"}))

	fmt.Println("\n── ۲) ساخت مقاله (draft #69) و انتشار (#70) ──")
	tokens["sara"] = login("sara@mini.dev", "secret123")
	fmt.Println("■ POST /articles (سارا)")
	printResult(send("sara", "POST", "/articles", map[string]any{"title": "آموزش Go از صفر", "content": "Go زبان هم‌زمانی ساده‌ای دارد..."}))
	fmt.Println("■ POST /articles (خواننده → 403)")
	_ = send("", "POST", "/register", map[string]any{"name": "x", "email": "x@x.dev", "password": "xxxxxx"})
	tokens["reader"] = login("mina@mini.dev", "reader123")
	printResult(send("reader", "POST", "/articles", map[string]any{"title": "تلاش مینا", "content": "..."}))
	fmt.Println("■ POST /articles (بدون لاگین → 401)")
	printResult(send("", "POST", "/articles", map[string]any{"title": "بدون توکن", "content": "..."}))
	fmt.Println("■ (انتشار با سرویس → رویداد article.published + صف اعلان)")

	fmt.Println("\n── ۳) مشاهده، لایک و دیدگاه (#57 #61 #60) ──")
	fmt.Println("■ GET /articles/1 (پیش از انتشار → 404)")
	printResult(send("", "GET", "/articles/1", nil))
	articles.Publish(1, 1) // انتشار مستقیم برای سادگی دمو — رویداد article.published منتشر می‌شود
	fmt.Println("■ GET /articles/1 (بعد از انتشار)")
	printResult(send("", "GET", "/articles/1", nil))
	fmt.Println("■ POST /articles/1/like (مینا)")
	printResult(send("reader", "POST", "/articles/1/like", nil))
	fmt.Println("■ POST /articles/1/comments (مینا → pending)")
	printResult(send("reader", "POST", "/articles/1/comments", map[string]any{"body": "مقاله فوق‌العاده‌ای بود!"}))
	fmt.Println("■ GET /articles/1/comments (دیدگاه pending دیده نمی‌شود)")
	printResult(send("", "GET", "/articles/1/comments", nil))

	fmt.Println("\n── ۴) مدیریت: moderate فقط admin (#66) ──")
	tokens["admin"] = login("admin@mini.dev", "admin123")
	fmt.Println("■ PATCH /comments/1/moderate (سارا نویسنده → 403)")
	printResult(send("sara", "PATCH", "/comments/1/moderate", map[string]any{"decision": "approved"}))
	fmt.Println("■ PATCH /comments/1/moderate (مدیر → approved)")
	printResult(send("admin", "PATCH", "/comments/1/moderate", map[string]any{"decision": "approved"}))
	fmt.Println("■ GET /articles/1/comments (حالا دیده می‌شود)")
	printResult(send("", "GET", "/articles/1/comments", nil))

	fmt.Println("\n── ۵) ویرایش/حذف با Policy (#37 #147) ──")
	fmt.Println("■ PUT /articles/1 (مینا → 403)")
	printResult(send("reader", "PUT", "/articles/1", map[string]any{"title": "دستکاری", "content": "..."}))
	fmt.Println("■ PUT /articles/1 (سارا نویسنده → 200)")
	printResult(send("sara", "PUT", "/articles/1", map[string]any{"title": "آموزش Go از صفر تا انتها", "content": "نسخه دوم محتوا"}))
	fmt.Println("■ DELETE /articles/1 (سارا → 200 soft delete)")
	printResult(send("sara", "DELETE", "/articles/1", nil))
	fmt.Println("■ GET /articles/1 (بعد از حذف منطقی → 404)")
	printResult(send("", "GET", "/articles/1", nil))

	fmt.Println("\n── ۶) داشبورد ادمین و مسیر ناشناخته (#54 #55) ──")
	fmt.Println("■ GET /admin/dashboard (مدیر)")
	printResult(send("admin", "GET", "/admin/dashboard", nil))
	fmt.Println("■ GET /admin/dashboard (مینا reader → 403)")
	printResult(send("reader", "GET", "/admin/dashboard", nil))
	fmt.Println("■ GET /unknown (→ 404)")
	printResult(send("", "GET", "/unknown", nil))
	fmt.Println("■ GET /health (→ 200)")
	printResult(send("", "GET", "/health", nil))

	fmt.Println("\n── ۷) GET /me و خروج (#25) ──")
	fmt.Println("■ GET /me (سارا)")
	printResult(send("sara", "GET", "/me", nil))
	fmt.Println("■ POST /logout (سارا)")
	printResult(send("sara", "POST", "/logout", nil))
	fmt.Println("■ GET /me (بعد از خروج → 401)")
	printResult(send("sara", "GET", "/me", nil))

	// ─── پردازش صف کارها (#169-175) ───
	fmt.Println("\n── ۸) صف کارها: Worker اجرای jobهای عقب‌افتاده ──")
	queue.Work()

	// ─── پایان EventBus و جمع‌بندی ───
	bus.Stop()
	<-busDone

	fmt.Println("\n── ۹) ردپای رویدادها (Audit Trail #49) ──")
	for _, e := range bus.Audit {
		fmt.Printf("AUDIT  %-22s %v (payload: %v)\n", e.Name, e.Timestamp.Format("15:04:05"), e.Payload)
	}

	fmt.Println("\n── ۱۰) جدول لاگ درخواست‌ها (Logger #225) ──")
	fmt.Printf("%-8s %-36s %-7s %s\n", "METHOD", "PATH", "STATUS", "USER")
	for _, e := range logger.Entries {
		fmt.Printf("%-8s %-36s %-7d %d\n", e.Method, e.Path, e.Status, e.UserID)
	}

	// ─── سیستم‌های فعال ───
	fmt.Println("\n════════════════ سیستم‌های فعال (فایل زمینه) ══════════════════")
	systems := []string{
		"Routing #1 · Request #3 · Response #4 · Middleware #5 · Controller #6",
		"Service Container #7 · DI #8 · Config/Env (go.mod+flags) #9-10",
		"Event System #11 · Dispatcher #12 · Observer #13 · Lifecycle #14",
		"Exception/Recover #15 · Helper #17 · Service Provider (boot) #18",
		"Authentication #21 · Authorization #22 · Login #23 · Register #24 · Logout #25 · Token #28",
		"Role #35 · Permission #36 · Policy #37 · Gate #38 · Rate Limiter #39 · CORS #43 · Headers #44",
		"Admin Panel #54 · Dashboard #55 · Article #57 · Comment #60 · Like #61",
		"Moderation #66 · Draft #69 · Publishing #70 · Slug #72",
		"Repository #128 · Validation #134 · Pagination #138 · Soft Delete #147",
		"Queue #169 · Job #170 · Worker #171 · Retry #174 · Failed Jobs #175",
		"Event Bus #182 · Logger #225 · Health Check #232 · Audit Trail #238",
	}
	for _, s := range systems {
		fmt.Println("  ✔", s)
	}
	fmt.Printf("  تعداد مسیرهای ثبت‌شده: %d · تعداد رویدادها: %d · jobهای retry شده: %d\n",
		router.RoutesCount(), len(bus.Audit), queue.Retried)
	fmt.Println("════════════════════════════════════════════════════════════════")
	fmt.Println("دمو کامل شد — demo-output.txt همین خروجی است.")
}

// ─── خروجی عمومی مدل‌ها (فیلدهای خصوصی حذف می‌شوند — XSS-safe JSON #41) ───

func publicUser(u *auth.User) map[string]any {
	return map[string]any{"id": u.ID, "name": u.Name, "email": u.Email, "role": string(u.Role)}
}

func publicArticle(a *cms.Article) map[string]any {
	return map[string]any{
		"id": a.ID, "title": a.Title, "slug": a.Slug, "status": a.Status,
		"views": a.Views, "likes": a.Likes, "authorID": a.AuthorID,
	}
}

func publicArticles(list []*cms.Article) []map[string]any {
	out := []map[string]any{}
	for _, a := range list {
		out = append(out, publicArticle(a))
	}
	return out
}

func publicComment(c *cms.Comment) map[string]any {
	return map[string]any{"id": c.ID, "articleID": c.ArticleID, "userID": c.UserID, "status": c.Status}
}

func publicComments(list []*cms.Comment) []map[string]any {
	out := []map[string]any{}
	for _, c := range list {
		out = append(out, publicComment(c))
	}
	return out
}
