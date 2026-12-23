// SampleApp/Controllers/PostsController.cs — CRUD کامل بلاگ: view ها + JSON API

using MiniMvc.Framework;
using MiniMvc.SampleApp.Models;

namespace MiniMvc.SampleApp.Controllers;

/// <summary>
/// Controller بلاگ — هر قابلیت فریم‌ورک اینجا دیده می‌شود:
///  - route param با {id} و قید :int
///  - model binding از body (CreatePostRequest)
///  - validation exception → 400 خودکار توسط فریم‌ورک
///  - async اکشن با Task&lt;HttpResponse&gt;
///  - متد DELETE (API کامل)
/// </summary>
public class PostsController(PostRepository repo) : ControllerBase
{
    private readonly PostRepository _repo = repo;

    // ─── صفحات HTML ───

    [HttpGet("/posts")]
    public HttpResponse List()
    {
        var model = new PostsListViewModel { Posts = [.. _repo.All] };
        return View("Posts/Index", model);
    }

    [HttpGet("/posts/{id:int}")]
    public HttpResponse Details(int id)
    {
        // id با model binding از route value تبدیل شده — اگر نبود 404 می‌دهیم
        var post = _repo.Find(id);
        if (post is null)
            return NotFound(new { error = "not_found", id });

        return View("Posts/Details", post);
    }

    [HttpGet("/posts/create")]
    public HttpResponse CreateForm() => View("Posts/Create", new CreatePostRequest());

    // ─── JSON API ───

    [HttpGet("/api/posts")]
    public async Task<HttpResponse> ApiList()
    {
        // شبیه‌سازی I/O async با Task.Delay — نشان‌دادن async action
        await Task.Delay(5);
        return Json(new { count = _repo.All.Count, posts = _repo.All });
    }

    [HttpGet("/api/posts/{id:int}")]
    public HttpResponse ApiGet(int id)
    {
        var post = _repo.Find(id);
        return post is null
            ? NotFound(new { error = "not_found", id })
            : Ok(post);
    }

    /// <summary>ایجاد پست — CreatePostRequest از JSON body bind و validate می‌شود.</summary>
    /// <remarks>async نیست چون کاری برای await ندارد — Task.FromResult کافی است (فصل ۱۰: async بدون await = CS1998).</remarks>
    [HttpPost("/api/posts")]
    public Task<HttpResponse> ApiCreate(CreatePostRequest request)
    {
        // اگر اینجا رسیده‌ایم یعنی validation پاس شده (ValidationException → 400 خودکار)
        var post = _repo.Add(request.Title, request.Body, request.Author, request.Tags);
        return Task.FromResult(Json(post, 201));
    }

    [HttpDelete("/api/posts/{id:int}")]
    public HttpResponse ApiDelete(int id)
    {
        var removed = _repo.Remove(id);
        return removed ? NoContent() : NotFound(new { error = "not_found", id });
    }

    [HttpPut("/api/posts/{id:int}")]
    public HttpResponse ApiUpdate(int id, UpdatePostRequest request)
    {
        var post = _repo.Find(id);
        if (post is null) return NotFound(new { error = "not_found", id });

        post.Title = request.Title ?? post.Title;
        post.Body = request.Body ?? post.Body;
        return Ok(post);
    }
}

/// <summary>مدل‌های ورودی API.</summary>
public class UpdatePostRequest
{
    public string? Title { get; set; }
    public string? Body { get; set; }
}

public class PostsListViewModel
{
    public List<Post> Posts { get; set; } = [];
}
