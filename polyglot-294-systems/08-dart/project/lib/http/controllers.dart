// http/controllers.dart — Controller System (#6)
// منطق هر مسیر: validation → policy → service → response.

library;

import 'message.dart';
import '../core/application.dart';
import '../core/events.dart';
import '../core/queue.dart';
import '../core/repository.dart';
import '../routing/router.dart';
import '../validation/validator.dart';
import '../auth/auth.dart';
import '../cms/models.dart';

typedef Handler = Response Function(Request, Map<String, String>);

/// ثبت همه‌ی مسیرها روی router (نقش Service Provider #18).
void registerRoutes(Application app) {
  var r = app.router;

  // ── سلام/سلامت (#232) ──
  r.get('/health', (req, p) {
    return Response.json({'status': 'ok', 'app': app.config.str('app.name')});
  });

  // ── Auth: ثبت‌نام (#24) و ورود (#23) ──
  r.post('/register', (req, p) {
    Validator.validate(req.body, {
      'name': [Validator.required(), Validator.minLen(3)],
      'email': [Validator.required(), Validator.isEmail()],
      'password': [Validator.required(), Validator.minLen(6)],
      'role': [Validator.inList(['reader', 'editor', 'admin'])],
    });
    var auth = app.make<AuthService>();
    var user = auth.register(
      req.body['name'] as String,
      req.body['email'] as String,
      req.body['password'] as String,
      role: (req.body['role'] ?? 'reader') as String,
    );
    app.make<EventBus>().emit('user.registered', user.toMap());
    return Response.json({'message': 'ثبت‌نام موفق', 'user': user.toMap()});
  });

  r.post('/login', (req, p) {
    var auth = app.make<AuthService>();
    var token = auth.login(req.body['email'] as String, req.body['password'] as String);
    var user = auth.userByToken(token)!;
    app.logger.audit('user.login', 'user#${user.id}', 'ورود موفق (${user.role})');
    return Response.json({'token': token, 'user': user.toMap()});
  });

  r.post('/logout', (req, p) {
    app.make<AuthService>().logout(req.bearerToken);
    return Response.json({'message': 'خروج انجام شد'});
  });

  // ── دسته‌ها (Category #58) ──
  r.get('/categories', (req, p) {
    var page = app.make<CategoryRepository>().all();
    return Response.json({'data': page.map((c) => c.toMap()).toList()});
  });

  r.post('/categories', (req, p) {
    var user = _authed(app, req);
    Validator.validate(req.body, {'name': [Validator.required(), Validator.minLen(2)]});
    var cat = app.make<CategoryRepository>().save(Category(req.body['name'] as String));
    return Response.json(cat.toMap(), 201);
  });

  // ── مقاله‌ها (Article #57) ──
  r.get('/articles', (req, p) {
    var repo = app.make<ArticleRepository>();
    var page = repo.paginate(
      page: int.tryParse(p['page'] ?? '1') ?? 1,
      perPage: 3,
      where: (a) =>
          a.isPublished &&
          (p['search'] == null || a.title.contains(p['search']!)) &&
          (p['category'] == null || a.categoryId == int.tryParse(p['category']!)),
      sortBy: (a, b) => b.createdAt.compareTo(a.createdAt),
    );
    return Response.json({
      'data': page.items.map((a) => a.toMap()).toList(),
      'meta': page.meta(),
    });
  });

  r.get('/articles/{id}', (req, p) {
    var a = app.make<ArticleRepository>().find(int.tryParse(p['id']!));
    if (a == null || !a.isPublished) throw NotFoundException('مقاله پیدا نشد');
    a.views++; // شمارش بازدید
    return Response.json(a.toMap());
  });

  r.post('/articles', (req, p) {
    var user = _authed(app, req);
    if (!Gate.can(app.make<AuthService>(), user, 'article.create')) {
      throw ForbiddenException();
    }
    Validator.validate(req.body, {
      'title': [Validator.required(), Validator.minLen(5), Validator.maxLen(120)],
      'content': [Validator.required(), Validator.minLen(20)],
    });
    var repo = app.make<ArticleRepository>();
    var article = Article(
      req.body['title'] as String,
      req.body['content'] as String,
      user.id,
      categoryId: req.body['categoryId'] as int?,
    );
    repo.save(article);
    app.logger.audit('article.created', 'user#${user.id}', '«${article.title}» (draft)');
    return Response.json(article.toMap(), 201);
  });

  r.put('/articles/{id}', (req, p) {
    var user = _authed(app, req);
    var repo = app.make<ArticleRepository>();
    var article = repo.find(int.tryParse(p['id']!));
    if (article == null) throw NotFoundException('مقاله پیدا نشد');
    // Policy (#37): فقط نویسنده یا ادمین:
    if (!ArticlePolicy.update(user, article.toMap())) {
      throw ForbiddenException('فقط نویسنده یا ادمین می‌تواند ویرایش کند');
    }
    if (req.body.containsKey('title') && (req.body['title'] as String).isNotEmpty) {
      article.title = req.body['title'] as String;
      article.slug = slugify(article.title); // Slug (#72)
    }
    if (req.body.containsKey('content')) article.content = req.body['content'] as String;
    repo.save(article);
    return Response.json(article.toMap());
  });

  r.post('/articles/{id}/publish', (req, p) {
    var user = _authed(app, req);
    var repo = app.make<ArticleRepository>();
    var article = repo.find(int.tryParse(p['id']!));
    if (article == null) throw NotFoundException('مقاله پیدا نشد');
    if (!ArticlePolicy.publish(user, article.toMap())) throw ForbiddenException();
    article.status = 'published'; // Publishing (#70)
    repo.save(article);
    app.make<EventBus>().emit('article.published',
        {'id': article.id, 'title': article.title, 'authorId': user.id});
    return Response.json({'message': 'منتشر شد', 'slug': article.slug});
  });

  r.delete('/articles/{id}', (req, p) {
    var user = _authed(app, req);
    var repo = app.make<ArticleRepository>();
    var article = repo.find(int.tryParse(p['id']!));
    if (article == null) throw NotFoundException('مقاله پیدا نشد');
    if (!ArticlePolicy.delete(user, article.toMap())) {
      throw ForbiddenException('حذف مقاله فقط برای ادمین مجاز است');
    }
    repo.softDelete(article.id!); // Soft Delete (#147)
    app.make<EventBus>()
        .emit('article.deleted', {'id': article.id, 'userId': user.id});
    return Response.json({'message': 'مقاله حذف (منطقی) شد'});
  });

  // ── لایک (#61) ──
  r.post('/articles/{id}/like', (req, p) {
    var user = _authed(app, req);
    var repo = app.make<ArticleRepository>();
    var article = repo.find(int.tryParse(p['id']!));
    if (article == null || !article.isPublished) throw NotFoundException('مقاله پیدا نشد');
    var liked = article.likedBy.contains(user.id);
    liked ? article.likedBy.remove(user.id) : article.likedBy.add(user.id);
    return Response.json({'likes': article.likedBy.length, 'liked': !liked});
  });

  // ── دیدگاه‌ها (Comment #60) + Moderation (#66) ──
  r.get('/articles/{id}/comments', (req, p) {
    var list = app.make<CommentRepository>()
        .all()
        .where((c) => c.articleId == int.tryParse(p['id']!) && c.status == 'approved')
        .map((c) => c.toMap())
        .toList();
    return Response.json({'data': list});
  });

  r.post('/articles/{id}/comments', (req, p) {
    var user = _authed(app, req);
    Validator.validate(req.body, {'content': [Validator.required(), Validator.minLen(3)]});
    var repo = app.make<CommentRepository>();
    var comment = Comment(
      int.tryParse(p['id']!)!,
      user.id,
      req.body['content'] as String,
    ); // pending تا تأیید مدیر
    repo.save(comment);
    return Response.json({'message': 'دیدگاه ثبت شد و در انتظار تأیید است', 'id': comment.id}, 201);
  });

  r.patch('/comments/{id}/moderate', (req, p) {
    var user = _authed(app, req);
    if (!ArticlePolicy.moderate(user)) {
      throw ForbiddenException('تأیید دیدگاه فقط برای ادمین/ویراستار');
    }
    Validator.validate(req.body, {'decision': [Validator.inList(['approve', 'reject'])]});
    var repo = app.make<CommentRepository>();
    var comment = repo.find(int.tryParse(p['id']!));
    if (comment == null) throw NotFoundException('دیدگاه پیدا نشد');
    comment.status = req.body['decision'] == 'approve' ? 'approved' : 'rejected';
    repo.save(comment);
    app.make<EventBus>().emit('comment.moderated',
        {'id': comment.id, 'status': comment.status, 'moderatorId': user.id});
    return Response.json({'id': comment.id, 'status': comment.status});
  });

  // ── داشبورد ادمین (Admin Panel #54, Dashboard #55) ──
  r.get('/admin/dashboard', (req, p) {
    var user = _authed(app, req);
    if (user.role != 'admin') throw ForbiddenException('فقط ادمین');
    var articles = app.make<ArticleRepository>();
    var comments = app.make<CommentRepository>();
    return Response.json({
      'totalArticles': articles.all(includeDeleted: true).length,
      'published': articles.all().where((a) => a.isPublished).length,
      'pendingComments': comments.all().where((c) => c.status == 'pending').length,
      'totalViews': articles.all().fold(0, (s, a) => s + a.views),
    });
  });

  // ── سرویس ناپایدار برای نمایش Queue+Retry (#174) ──
  r.post('/admin/ping-flaky', (req, p) {
    var user = _authed(app, req);
    if (user.role != 'admin') throw ForbiddenException('فقط ادمین');
    app.make<Queue>().push('flaky.service', {});
    return Response.json({'message': 'job به صف اضافه شد'});
  });
}

/// استخراج کاربر جاری یا 401.
User _authed(Application app, Request req) =>
    app.make<AuthService>().userByTokenOrFail(req.bearerToken);
