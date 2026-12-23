// BlogApp/BlogController.cs — نقاط انتهایی دموی بلاگ: صفحات HTML + JSON API

using System.Text.Json;
using SharpServe.Core;

namespace SharpServe.BlogApp;

/// <summary>
/// «کنترلرِ» ساده — در پروژهٔ ۳ همین الگو با attribute routing و
/// class-based controller عمومی می‌شود. اینجا روال‌های handler مستقیم است.
/// </summary>
public static class BlogEndpoints
{
    public static void MapAll(SharpServer app)
    {
        // ── صفحات HTML ──
        app.MapGet("/", ListPage);
        app.MapGet("/about", AboutPage);
        app.MapGet("/posts/{slug}", DetailPage);
        app.MapGet("/posts/new", NewPostPage);
        app.MapPost("/posts", CreatePost);

        // ── JSON API ──
        app.MapGet("/api/posts", ApiList);
        app.MapGet("/api/posts/{id}", ApiGet);
        app.MapPost("/api/posts", ApiCreate);
    }

    // ═══ صفحات HTML (template engine) ═══

    static async Task ListPage(RequestContext ctx)
    {
        // مدلِ view: anonymous object — template با reflection می‌خواندش
        var model = new
        {
            posts = Db.Posts.Select(p => new
            {
                p.Title, p.Slug, p.Excerpt, p.Author,
                publishedAt = p.PublishedAt.ToString("yyyy/MM/dd"),
                tags = p.Tags,
            }),
            empty = Db.Posts.Count == 0,
        };

        var content = TemplateEngine.Render(Templates.PostList, model);
        await ctx.WriteTextAsync(Wrap("فهرست پست‌ها", content), "text/html; charset=utf-8");
    }

    static async Task AboutPage(RequestContext ctx)
    {
        var content = TemplateEngine.Render(Templates.About, new { });
        await ctx.WriteTextAsync(Wrap("درباره", content), "text/html; charset=utf-8");
    }

    static async Task DetailPage(RequestContext ctx)
    {
        var slug = ctx.RouteString("slug") ?? "";
        var post = Db.Posts.FirstOrDefault(p => p.Slug == slug);
        if (post is null)
            throw new HttpException(404, $"پستی با slug «{slug}» نیست");

        var model = new
        {
            post = new
            {
                post.Title, post.Body, post.Author,
                publishedAt = post.PublishedAt.ToString("yyyy/MM/dd"),
                post.Tags,
            },
        };
        var content = TemplateEngine.Render(Templates.PostDetail, model);
        await ctx.WriteTextAsync(Wrap(post.Title, content), "text/html; charset=utf-8");
    }

    static async Task NewPostPage(RequestContext ctx)
    {
        var content = TemplateEngine.Render(Templates.PostForm, new { errors = Array.Empty<string>() });
        await ctx.WriteTextAsync(Wrap("پست جدید", content), "text/html; charset=utf-8");
    }

    static async Task CreatePost(RequestContext ctx)
    {
        // خواندن form-urlencoded — دستی، چون از ASP.NET خبری نیست
        var form = await ReadFormAsync(ctx);

        var input = new CreatePostInput(
            form.GetValueOrDefault("title", ""),
            form.GetValueOrDefault("body", ""),
            form.GetValueOrDefault("author", ""),
            SplitTags(form.GetValueOrDefault("tags", "")));

        // validation — خطاها دوباره به فرم برمی‌گردند (بدون exception)
        var errors = Validator.Validate(input);
        if (errors.Count > 0)
        {
            var html = TemplateEngine.Render(Templates.PostForm, new { errors });
            await ctx.WriteTextAsync(Wrap("خطا در فرم", html), "text/html; charset=utf-8", status: 400);
            return;
        }

        Db.Add(input.Title, input.Body, input.Author, input.Tags);
        // redirect بعد از POST — الگوی Post/Redirect/Get
        ctx.ResponseStarted = true;
        ctx.Response.StatusCode = 303;
        ctx.Response.RedirectLocation = "/";
        ctx.Response.Close();
    }

    // ═══ JSON API ═══

    static async Task ApiList(RequestContext ctx)
    {
        var tag = ctx.Query["tag"].FirstOrDefault();
        var posts = tag is null
            ? Db.Posts
            : Db.Posts.Where(p => p.Tags.Contains(tag, StringComparer.OrdinalIgnoreCase)).ToList();

        await ctx.WriteJsonAsync(new { count = posts.Count, posts });
    }

    static async Task ApiGet(RequestContext ctx)
    {
        var id = ctx.RouteInt("id")
                 ?? throw new HttpException(400, "id باید عدد باشد");

        var post = Db.Posts.FirstOrDefault(p => p.Id == id)
                   ?? throw new HttpException(404, $"پست #{id} نیست");

        await ctx.WriteJsonAsync(post);
    }

    static async Task ApiCreate(RequestContext ctx)
    {
        // body JSON → مدل (binding دستی)
        CreatePostInput? input;
        try
        {
            input = await JsonSerializer.DeserializeAsync<CreatePostInput>(ctx.Request.InputStream);
        }
        catch (JsonException)
        {
            throw new HttpException(400, "JSON نامعتبر");
        }

        if (input is null)
            throw new HttpException(400, "body خالی");

        var errors = Validator.Validate(input);
        if (errors.Count > 0)
        {
            await ctx.WriteJsonAsync(new { error = "validation", details = errors }, status: 422);
            return;
        }

        var post = Db.Add(input.Title, input.Body, input.Author, input.Tags);
        await ctx.WriteJsonAsync(post, status: 201);
    }

    // ═══ ابزارها ═══

    static string Wrap(string title, string content)
    {
        // قاب‌بندی داخل layout: content رندرشده جای {{content}} می‌نشیند
        return TemplateEngine.Render(Templates.Layout, new { title, content });
    }

    static async Task<Dictionary<string, string>> ReadFormAsync(RequestContext ctx)
    {
        using var reader = new StreamReader(ctx.Request.InputStream, System.Text.Encoding.UTF8);
        var body = await reader.ReadToEndAsync();

        return body.Split('&', StringSplitOptions.RemoveEmptyEntries)
                   .Select(p => p.Split('=', 2))
                   .ToDictionary(kv => Uri.UnescapeDataString(kv[0]),
                                 kv => kv.Length > 1 ? Uri.UnescapeDataString(kv[1].Replace('+', ' ')) : "",
                                 StringComparer.OrdinalIgnoreCase);
    }

    static List<string> SplitTags(string raw) =>
        raw.Split(',', StringSplitOptions.RemoveEmptyEntries | StringSplitOptions.TrimEntries).ToList();
}
