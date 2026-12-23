// Core/HttpContextShim.cs — abstraction سبک روی HttpListenerContext برای middleware ها

using System.Net;
using System.Text;

namespace SharpServe.Core;

/// <summary>
/// درخواست/پاسخِ نرمال‌شده — همهٔ middleware ها و router با این کار می‌کنند
/// تا وابستگی مستقیم به HttpListener نداشته باشیم (قابل تعویض بودن).
/// </summary>
public sealed class RequestContext
{
    public required HttpListenerRequest Request { get; init; }
    public required HttpListenerResponse Response { get; init; }

    public string Method => Request.HttpMethod;              // GET/POST/…
    public string Path => Request.Url!.AbsolutePath;         // /posts/3
    public ILookup<string, string> Query { get; init; } = null!;

    // وضعیت pipeline — middleware بعدی می‌تواند ببیند چه گذاشته شده
    public Dictionary<string, object> Items { get; } = [];

    public bool ResponseStarted { get; set; }

    public async Task WriteTextAsync(string body, string contentType = "text/plain; charset=utf-8", int status = 200)
    {
        ResponseStarted = true;
        var bytes = Encoding.UTF8.GetBytes(body);
        Response.StatusCode = status;
        Response.ContentType = contentType;
        Response.ContentLength64 = bytes.Length;
        await Response.OutputStream.WriteAsync(bytes);
    }

    public async Task WriteJsonAsync(object model, int status = 200)
    {
        // System.Text.Json — بدون هیچ پکیج خارجی
        var json = System.Text.Json.JsonSerializer.Serialize(model, JsonOpts);
        await WriteTextAsync(json, "application/json; charset=utf-8", status);
    }

    private static readonly System.Text.Json.JsonSerializerOptions JsonOpts = new()
    {
        WriteIndented = true,
        Encoder = System.Text.Encodings.Web.JavaScriptEncoder.UnsafeRelaxedJsonEscaping,  // فارسی بدون \u
    };
}

/// <summary>delegate مشترک همهٔ middleware ها: next → ادامهٔ زنجیره.</summary>
public delegate Task Middleware(RequestContext ctx, Func<Task> next);

/// <summary>خطای HTTP با status — برای 404/400/… بدون آلوده‌کردن try/catch ها.</summary>
public class HttpException(int status, string message) : Exception(message)
{
    public int Status { get; } = status;
}
