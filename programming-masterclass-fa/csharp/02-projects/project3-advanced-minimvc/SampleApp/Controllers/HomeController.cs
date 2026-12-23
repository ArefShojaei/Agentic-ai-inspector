// SampleApp/Controllers/HomeController.cs — صفحهٔ اصلی و درباره

using MiniMvc.Framework;
using MiniMvc.SampleApp.Models;

namespace MiniMvc.SampleApp.Controllers;

/// <summary>
/// Controller صفحه‌های عمومی — نشان می‌دهد:
///  - attribute routing با template
///  - View() با مدل strongly-typed
///  - constructor injection از DI
/// </summary>
public class HomeController(PostRepository repo, ILogger logger) : ControllerBase
{
    // وابستگی‌ها از constructor — فریم‌ورک با DI پرشان می‌کند
    private readonly PostRepository _repo = repo;
    private readonly ILogger _logger = logger;

    [HttpGet("/")]
    public HttpResponse Index()
    {
        _logger.Log("HomeController.Index اجرا شد");
        var model = new HomeViewModel
        {
            Posts = [.. _repo.All.Take(5)],
            TotalPosts = _repo.All.Count,
        };
        return View("Home/Index", model);
    }

    [HttpGet("/about")]
    public HttpResponse About() => View("Home/About");

    /// <summary>سلام JSON — برای تست binding سادهٔ query.</summary>
    [HttpGet("/hello")]
    public HttpResponse Hello(string name = "مهمان", int times = 1)
    {
        // name و times از query string bind می‌شوند: /hello?name=سارا&times=3
        return Json(new { greeting = string.Concat(Enumerable.Repeat($"سلام {name}! ", times)) });
    }
}

/// <summary>مدل view صفحهٔ اصلی.</summary>
public class HomeViewModel
{
    public List<Post> Posts { get; set; } = [];
    public int TotalPosts { get; set; }
}
