// Core/Router.cs — مسیریابی: method + pattern با route params مثل /posts/{id}

using System.Text.RegularExpressions;

namespace SharpServe.Core;

/// <summary>
/// Router ساده اما واقعی: ثبت مسیر با pattern، تطبیق با regex،
/// استخراج route params و اجرای handler.
/// </summary>
public sealed class Router
{
    private readonly List<Route> _routes = [];

    private sealed record Route(string Method, Regex Pattern, string[] ParamNames, Func<RequestContext, Task> Handler);

    // ثبت مسیر — template مثل "/posts/{id}"
    public void Map(string method, string template, Func<RequestContext, Task> handler)
    {
        var names = new List<string>();
        // هر {name} → گروه regex با نام؛ بقیهٔ کاراکترها escape می‌شوند
        var pattern = Regex.Replace(template, @"\{(\w+)\}", m =>
        {
            names.Add(m.Groups[1].Value);
            return $"(?<{m.Groups[1].Value}>[^/]+)";
        });

        _routes.Add(new Route(method.ToUpperInvariant(),
                              new Regex($"^{pattern}/?$", RegexOptions.Compiled),
                              [.. names], handler));
    }

    public void Get(string template, Func<RequestContext, Task> h)    => Map("GET", template, h);
    public void Post(string template, Func<RequestContext, Task> h)   => Map("POST", template, h);

    /// <summary>
    /// تطبیق درخواست با مسیرها؛ اگر match شد handler اجرا می‌شود
    /// و params در ctx.Items["routeParams"] قرار می‌گیرد.
    /// </summary>
    public async Task<bool> HandleAsync(RequestContext ctx)
    {
        foreach (var route in _routes)
        {
            if (route.Method != ctx.Method) continue;

            var m = route.Pattern.Match(ctx.Path);
            if (!m.Success) continue;

            // استخراج route params → dictionary
            var parameters = route.ParamNames.ToDictionary(n => n, n => Uri.UnescapeDataString(m.Groups[n].Value));
            ctx.Items["routeParams"] = parameters;

            await route.Handler(ctx);
            return true;
        }
        return false;
    }
}

public static class RouteParamsExtensions
{
    /// <summary>دسترسی امن به route param با type-check (الگوی TryGetValue + TryParse).</summary>
    public static int? RouteInt(this RequestContext ctx, string name)
    {
        if (ctx.Items.TryGetValue("routeParams", out var obj) && obj is Dictionary<string, string> p &&
            p.TryGetValue(name, out var raw) && int.TryParse(raw, out var value))
            return value;
        return null;
    }

    public static string? RouteString(this RequestContext ctx, string name)
    {
        if (ctx.Items.TryGetValue("routeParams", out var obj) && obj is Dictionary<string, string> p &&
            p.TryGetValue(name, out var raw))
            return raw;
        return null;
    }
}
