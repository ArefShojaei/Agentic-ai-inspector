// Framework/ControllerBase.cs — کلاس پایهٔ controller با helper ها (شبیه ASP.NET)

namespace MiniMvc.Framework;

/// <summary>
/// پایهٔ همهٔ controller ها — helper های خروجی:
///   Ok / NotFound / BadRequest / View / Json / Redirect
/// اکشن‌ها می‌توانند HttpResponse برگردانند.
/// </summary>
public abstract class ControllerBase
{
    /// <summary>فریم‌ورک موقع invocation تزریق می‌کند (setter injection برای simplicity).</summary>
    public ViewEngine Views { get; internal set; } = null!;

    public HttpResponse Ok(object? body = null) =>
        body is null ? HttpResponseMessage.Text("OK") : HttpResponseMessage.Json(body);

    public HttpResponse NotFound(object? body = null) =>
        body is null ? HttpResponseMessage.Text("یافت نشد", 404) : HttpResponseMessage.Json(body, 404);

    public HttpResponse BadRequest(object body) => HttpResponseMessage.Json(body, 400);

    public HttpResponse NoContent() => new() { StatusCode = 204, Body = [] };

    /// <summary>رندر view با مدل — نام view به‌صورت پیش‌فرض = نام اکشن.</summary>
    public HttpResponse View(string? viewName = null, object? model = null)
    {
        // اگر viewName ندادیم: ControllerName/ActionName قرارداد ASP.NET
        viewName ??= ResolveDefaultViewName();
        var html = Views.RenderView(viewName, model);
        return HttpResponseMessage.Html(html);
    }

    public HttpResponse Json(object model, int status = 200) => HttpResponseMessage.Json(model, status);

    public HttpResponse Redirect(string url) => new HttpResponse().Redirect(url);

    // Controller/Action name از نوع concrete استخراج می‌شود
    private string ResolveDefaultViewName()
    {
        var controller = GetType().Name;
        controller = controller.EndsWith("Controller", StringComparison.Ordinal)
            ? controller[..^"Controller".Length]
            : controller;
        return controller;     // فریم‌ورک در ViewEngine با پوشهٔ هم‌نام جست‌وجو می‌کند
    }
}
