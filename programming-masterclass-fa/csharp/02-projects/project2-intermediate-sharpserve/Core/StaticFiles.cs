// Core/StaticFiles.cs — سرو فایل‌های استاتیک با MIME map دستی

using System.Net;

namespace SharpServe.Core;

/// <summary>
/// سرو فایل استاتیک از ریشهٔ wwwroot با MIME detection ساده.
/// از dot-dot traversal جلوگیری می‌شود (path sanitization).
/// </summary>
public sealed class StaticFileMiddleware(string root)
{
    private static readonly Dictionary<string, string> Mime = new(StringComparer.OrdinalIgnoreCase)
    {
        [".html"] = "text/html; charset=utf-8",
        [".css"]  = "text/css; charset=utf-8",
        [".js"]   = "application/javascript; charset=utf-8",
        [".json"] = "application/json; charset=utf-8",
        [".txt"]  = "text/plain; charset=utf-8",
        [".svg"]  = "image/svg+xml",
        [".png"]  = "image/png",
        [".jpg"]  = "image/jpeg",
        [".ico"]  = "image/x-icon",
        [".woff2"]= "font/woff2",
    };

    public async Task<bool> TryServeAsync(RequestContext ctx)
    {
        var rel = ctx.Path.TrimStart('/');

        // امنیت: مسیرهای normalize شده نباید از ریشه بیرون بزنند
        var safe = Path.GetFullPath(Path.Combine(root, rel));
        if (!safe.StartsWith(Path.GetFullPath(root), StringComparison.Ordinal))
            throw new HttpException(403, "مسیر مجاز نیست");

        if (!File.Exists(safe))
            return false;                                // با 404 ادامهٔ pipeline

        var ext = Path.GetExtension(safe);
        var bytes = await File.ReadAllBytesAsync(safe);   // async I/O

        ctx.Response.StatusCode = 200;
        ctx.Response.ContentType = Mime.GetValueOrDefault(ext, "application/octet-stream");
        ctx.Response.ContentLength64 = bytes.Length;
        ctx.Response.AddHeader("Cache-Control", "public, max-age=60");
        await ctx.Response.OutputStream.WriteAsync(bytes);
        return true;
    }
}
