// Framework/RouteMapper.cs — کشف controller ها با reflection + تطبیق attribute routing

using System.Reflection;
using System.Text.RegularExpressions;

namespace MiniMvc.Framework;

/// <summary>
/// کاشف و تطبیق‌دهندهٔ مسیرها:
///  - اسکن assembly برای کلاس‌های ControllerBase با متدهای [HttpXxx("template")]
///  - تبدیل template به regex با گروه‌های نام‌دار (مثل {id})
///  - هر route: (method, regex, controllerType, actionInfo)
/// فراخوانی اکشن: ساخت controller از DI + ModelBinder + Invoke + نتیجه.
/// </summary>
public sealed class RouteMapper
{
    private sealed record ActionRoute(string Method, Regex Pattern, Type Controller, MethodInfo Action, string[] ParamNames);

    private readonly List<ActionRoute> _routes = [];

    /// <summary>انواع controller های کشف‌شده — برای ثبت خودکار در DI.</summary>
    public IEnumerable<Type> ControllerTypes => _routes.Select(r => r.Controller).Distinct();

    /// <summary>کشف همهٔ اکشن‌ها از assembly های داده‌شده.</summary>
    public void ScanControllers(params Assembly[] assemblies)
    {
        foreach (var asm in assemblies)
        {
            foreach (var type in asm.GetTypes())
            {
                if (!typeof(ControllerBase).IsAssignableFrom(type) || type.IsAbstract) continue;

                foreach (var method in type.GetMethods(BindingFlags.Public | BindingFlags.Instance | BindingFlags.DeclaredOnly))
                {
                    var attr = method.GetCustomAttributes<Attribute>()
                                     .OfType<IHttpMethodAttribute>()
                                     .FirstOrDefault();
                    if (attr is null) continue;

                    // template: از attribute، یا /Controller/Action قراردادی
                    var template = attr.Template;
                    if (string.IsNullOrWhiteSpace(template))
                    {
                        var controllerName = type.Name.EndsWith("Controller", StringComparison.Ordinal)
                            ? type.Name[..^"Controller".Length]
                            : type.Name;
                        template = $"/{controllerName}/{method.Name}";
                    }

                    var (regex, names) = CompileTemplate(template);
                    _routes.Add(new ActionRoute(attr.Method, regex, type, method, names));

                    Console.WriteLine($"  [route] {attr.Method,-6} {template,-24} → {type.Name}.{method.Name}()");
                }
            }
        }
    }

    private static (Regex, string[]) CompileTemplate(string template)
    {
        var names = new List<string>();
        var pattern = Regex.Replace(template, @"\{(\w+)(?::int)?\}", m =>
        {
            names.Add(m.Groups[1].Value);
            // {id:int} → فقط رقم؛ وگرنه هر چیز جز /
            var isInt = m.Value.Contains(":int");
            return isInt ? $"(?<{m.Groups[1].Value}>\\d+)" : $"(?<{m.Groups[1].Value}>[^/]+)";
        });
        return (new Regex($"^{pattern}/?$", RegexOptions.Compiled), [.. names]);
    }

    /// <summary>تطبیق و اجرای اکشن؛ false یعنی مسیری نبود (404 توسط pipeline مدیریت شود).</summary>
    public async Task<bool> DispatchAsync(HttpRequest request, HttpResponse response,
                                          ServiceProvider services, ViewEngine viewEngine, CancellationToken token)
    {
        foreach (var route in _routes)
        {
            if (route.Method != request.Method) continue;

            var m = route.Pattern.Match(request.Path);
            if (!m.Success) continue;

            // route values → request
            foreach (var name in route.ParamNames)
                request.RouteValues[name] = Uri.UnescapeDataString(m.Groups[name].Value);

            // ساخت controller با constructor injection از DI
            var controller = (ControllerBase)services.Resolve(route.Controller);
            controller.Views = viewEngine;

            // model binding: پارامترها از route/query/body
            var args = await ModelBinder.BindArgumentsAsync(route.Action, request, token);

            // invoke — نتیجهٔ اکشن
            var result = route.Action.Invoke(controller, args);
            switch (result)
            {
                case Task<HttpResponse> task:
                    var r = await task;
                    response.CopyFrom(r);
                    break;
                case Task task:
                    await task;          // اکشن بدون خروجی (مثل redirect مستقیم)
                    break;
                case HttpResponse direct:
                    response.CopyFrom(direct);
                    break;
                default:
                    // خروجی مدل → به‌صورت خودکار JSON (شبیه API controller های minimal)
                    if (result is not null)
                    {
                        response.SetBody(
                            System.Text.Json.JsonSerializer.Serialize(result, JsonOpts),
                            "application/json; charset=utf-8");
                    }
                    break;
            }
            return true;
        }
        return false;
    }

    private static readonly System.Text.Json.JsonSerializerOptions JsonOpts = new()
    {
        WriteIndented = true,
        Encoder = System.Text.Encodings.Web.JavaScriptEncoder.UnsafeRelaxedJsonEscaping,
    };
}
