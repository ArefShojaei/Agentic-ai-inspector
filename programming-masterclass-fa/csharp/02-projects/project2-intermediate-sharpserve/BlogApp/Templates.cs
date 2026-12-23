// BlogApp/Templates.cs — قالب‌های HTML موتور {{ }} — لیست، جزئیات، فرم، خطا

namespace SharpServe.BlogApp;

/// <summary>
/// همهٔ قالب‌های HTML برنامهٔ دمو — با سینتکس {{name}} / {{#if}} / {{#each}}.
/// جدا از کد تا ویرایششان بدون کامپایل ممکن باشد (شبیه view واقعی).
/// </summary>
public static class Templates
{
    public const string Layout = """
        <!doctype html>
        <html lang="fa" dir="rtl">
        <head>
          <meta charset="utf-8">
          <title>{{title}} — SharpBlog</title>
          <style>
            body { font-family: system-ui, sans-serif; max-width: 720px; margin: 2rem auto; direction: rtl; }
            header { border-bottom: 2px solid #e2e8f0; padding-bottom: .5rem; }
            .post { border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem; margin: 1rem 0; }
            .tag { background: #edf2f7; border-radius: 4px; padding: 0 .4rem; font-size: .8rem; }
            nav a { margin-left: .8rem; }
            .meta { color: #718096; font-size: .85rem; }
          </style>
        </head>
        <body>
          <header>
            <h1>📖 SharpBlog</h1>
            <nav>
              <a href="/">خانه</a>
              <a href="/about">درباره</a>
              <a href="/api/posts">JSON API</a>
              <a href="/posts/new">پست جدید</a>
            </nav>
          </header>
          <main>
          {{{content}}}
          </main>
          <footer class="meta">ساخته‌شده با SharpServe — HttpListener خالص، بدون ASP.NET</footer>
        </body>
        </html>
        """;

    public const string PostList = """
        {{#if posts}}
          {{#each posts}}
          <article class="post">
            <h2><a href="/posts/{{slug}}">{{title}}</a></h2>
            <p>{{excerpt}}</p>
            <p class="meta">
              ✍ {{author}} — {{publishedAt}} —
              {{#each tags}}<span class="tag">{{this}}</span> {{/each}}
            </p>
          </article>
          {{/each}}
        {{/if}}
        {{#if empty}}
          <p>هنوز پستی نیست — اولین را <a href="/posts/new">ایجاد کنید</a>.</p>
        {{/if}}
        """;

    public const string PostDetail = """
        <article>
          <h2>{{post.title}}</h2>
          <p class="meta">
            ✍ {{post.author}} — {{post.publishedAt}} —
            {{#each post.tags}}<span class="tag">{{this}}</span> {{/each}}
          </p>
          <p>{{post.body}}</p>
          <p><a href="/">← بازگشت به فهرست</a></p>
        </article>
        """;

    public const string PostForm = """
        <h2>پست جدید</h2>
        <form method="post" action="/posts">
          <p><label>عنوان<br><input name="title" size="50" required></label></p>
          <p><label>نویسنده<br><input name="author" size="30" required></label></p>
          <p><label>متن<br><textarea name="body" rows="6" cols="60" required></textarea></label></p>
          <p><label>تگ‌ها (با کاما)<br><input name="tags" size="40"></label></p>
          <p><button type="submit">انتشار</button></p>
        </form>
        {{#if errors}}
          <ul style="color:#c53030">
          {{#each errors}}<li>{{this}}</li>{{/each}}
          </ul>
        {{/if}}
        """;

    public const string About = """
        <article>
          <h2>دربارهٔ SharpServe</h2>
          <p>این وب‌سایت روی یک وب‌سرور دست‌ساز اجرا می‌شود: HttpListener + router + template engine + middleware —
             همه در حدود ۷۰۰ خط C# بدون هیچ پکیج خارجی.</p>
          <p>HTTP method های پشتیبانی‌شده: GET و POST. فرمت پاسخ: HTML (قالب‌محور) و JSON (API).</p>
        </article>
        """;
}
