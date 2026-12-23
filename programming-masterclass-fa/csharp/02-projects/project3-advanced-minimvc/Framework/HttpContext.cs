// Framework/HttpContext.cs — پیام‌های درخواست/پاسخ فریم‌ورک (شبیه ASP.NET Core-lite)

using System.Net;
using System.Text;
using System.Text.Json;

namespace MiniMvc.Framework;

/// <summary>درخواست نرمال‌شده: route values + query + body خوانده‌شده.</summary>
public sealed class HttpRequest
{
    public required HttpListenerRequest Raw { get; init; }
    public required string Path { get; init; }
    public required string Method { get; init; }

    /// <summary>مقادیر route param ها (تولیدشده توسط attribute routing).</summary>
    public required RouteValueDictionary RouteValues { get; init; }

    public ILookup<string, string> Query { get; init; } = null!;

    public async Task<string> ReadBodyAsync()
    {
        using var reader = new StreamReader(Raw.InputStream, Encoding.UTF8);
        return await reader.ReadToEndAsync();
    }

    public async Task<Dictionary<string, string>> ReadFormAsync()
    {
        var body = await ReadBodyAsync();
        return body.Split('&', StringSplitOptions.RemoveEmptyEntries)
                   .Select(p => p.Split('=', 2))
                   .ToDictionary(kv => Uri.UnescapeDataString(kv[0]),
                                 kv => kv.Length > 1 ? Uri.UnescapeDataString(kv[1].Replace('+', ' ')) : "",
                                 StringComparer.OrdinalIgnoreCase);
    }
}

/// <summary>پاسخ فریم‌ورک — helper ها Ok/NotFound/Json/View اینجا روی آن کار می‌کنند.</summary>
public sealed class HttpResponse
{
    public int StatusCode { get; set; } = 200;
    public string ContentType { get; set; } = "text/html; charset=utf-8";
    public Dictionary<string, string> Headers { get; } = [];
    public byte[]? Body { get; set; }
    public bool Started { get; private set; }

    public static implicit operator ValueTask<HttpResponse>(HttpResponse r) => ValueTask.FromResult(r);

    public void SetBody(string text, string contentType)
    {
        ContentType = contentType;
        Body = Encoding.UTF8.GetBytes(text);
    }

    /// <summary>کپی کامل وضعیت از پاسخ دیگر (استفادهٔ فریم‌ورک هنگام dispatch).</summary>
    public void CopyFrom(HttpResponse source)
    {
        StatusCode = source.StatusCode;
        ContentType = source.ContentType;
        Body = source.Body;
        foreach (var (k, v) in source.Headers) Headers[k] = v;
    }

    public HttpResponse Redirect(string location, int status = 302)
    {
        StatusCode = status;
        Headers["Location"] = location;
        Body = [];
        return this;                            // fluent — برای استفاده در expression
    }

    /// <summary>نوشتن نهایی روی HttpListenerResponse — فقط یک بار.</summary>
    public async Task FlushAsync(HttpListenerResponse raw)
    {
        if (Started) return;
        Started = true;

        raw.StatusCode = StatusCode;
        raw.ContentType = ContentType;
        foreach (var (k, v) in Headers) raw.AddHeader(k, v);
        if (Body is { Length: > 0 })
        {
            raw.ContentLength64 = Body.Length;
            await raw.OutputStream.WriteAsync(Body);
        }
    }
}

/// <summary>route values — culture-invariant dictionary سبک.</summary>
public sealed class RouteValueDictionary : Dictionary<string, string> { }

/// <summary>نتایج استاندارد HTTP برای ControllerBase helpers.</summary>
public sealed class HttpResponseMessage
{
    public static HttpResponse Text(string body, int status = 200) => new()
    {
        StatusCode = status,
        Body = Encoding.UTF8.GetBytes(body),
        ContentType = "text/plain; charset=utf-8",
    };

    public static HttpResponse Json(object model, int status = 200) => new()
    {
        StatusCode = status,
        Body = JsonSerializer.SerializeToUtf8Bytes(model, JsonOpts),
        ContentType = "application/json; charset=utf-8",
    };

    public static HttpResponse Html(string html, int status = 200) => new()
    {
        StatusCode = status,
        Body = Encoding.UTF8.GetBytes(html),
        ContentType = "text/html; charset=utf-8",
    };

    private static readonly JsonSerializerOptions JsonOpts = new()
    {
        WriteIndented = true,
        Encoder = System.Text.Encodings.Web.JavaScriptEncoder.UnsafeRelaxedJsonEscaping,
    };
}
