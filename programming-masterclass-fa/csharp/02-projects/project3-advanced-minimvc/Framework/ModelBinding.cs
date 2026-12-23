// Framework/ModelBinding.cs — binding پارامترهای متد controller: route + query + JSON body

using System.Reflection;
using System.Text.Json;

namespace MiniMvc.Framework;

/// <summary>
/// Model binder با reflection: پارامترهای متد اکشن را از سه منبع پر می‌کند:
///   1) route values (به نام پارامتر)
///   2) query string (اگر route نبود)
///   3) body JSON (اگر پارامتر complex type بود — کلاس/record)
/// تبدیل نوع: string → int/decimal/bool/DateTime با TryParse (بدون exception).
/// </summary>
public static class ModelBinder
{
    private static readonly Type[] SimpleTypes =
    [
        typeof(int), typeof(long), typeof(decimal), typeof(double), typeof(bool), typeof(Guid), typeof(string)
    ];

    public static async Task<object?[]> BindArgumentsAsync(MethodInfo action, HttpRequest request, CancellationToken token)
    {
        var parameters = action.GetParameters();
        var args = new object?[parameters.Length];

        for (int i = 0; i < parameters.Length; i++)
        {
            var p = parameters[i];

            // ۱) CancellationToken — مستقیم پاس بده (برای اکشن‌های async)
            if (p.ParameterType == typeof(CancellationToken))
            {
                args[i] = token;
                continue;
            }

            // ۲) complex type → از body (JSON) bind می‌شود
            if (!IsSimple(p.ParameterType))
            {
                args[i] = await BindComplexAsync(p, request);
                continue;
            }

            // ۳) ساده: اول route، بعد query
            var raw = request.RouteValues.TryGetValue(p.Name!, out var routeValue)
                      ? routeValue
                      : request.Query[p.Name!].FirstOrDefault();

            if (raw is null)
            {
                if (p.HasDefaultValue) args[i] = p.DefaultValue;
                else if (p.ParameterType == typeof(string)) args[i] = null;
                else throw new ValidationException([$"پارامتر {p.Name} الزامی است"]);
                continue;
            }

            args[i] = ConvertSimple(raw, p.ParameterType, p.Name!);
        }

        return args;
    }

    private static bool IsSimple(Type t) => SimpleTypes.Contains(t) ||
                                            (t.IsGenericType && t.GetGenericTypeDefinition() == typeof(Nullable<>));

    private static object? ConvertSimple(string raw, Type target, string name)
    {
        // Nullable<T> → T
        if (target.IsGenericType && target.GetGenericTypeDefinition() == typeof(Nullable<>))
            target = Nullable.GetUnderlyingType(target)!;

        // الگوی try-parse برای همهٔ تبدیل‌ها — بدون exception
        if (target == typeof(string)) return raw;
        if (target == typeof(int) && int.TryParse(raw, out var i)) return i;
        if (target == typeof(long) && long.TryParse(raw, out var l)) return l;
        if (target == typeof(decimal) && decimal.TryParse(raw, out var d)) return d;
        if (target == typeof(double) && double.TryParse(raw, out var dd)) return dd;
        if (target == typeof(bool) && bool.TryParse(raw, out var b)) return b;
        if (target == typeof(Guid) && Guid.TryParse(raw, out var g)) return g;

        throw new ValidationException([$"مقدار «{raw}» برای پارامتر {name} قابل تبدیل به {target.Name} نیست"]);
    }

    /// <summary>complex binding: JSON deserialize + validation با attribute ها.</summary>
    private static async Task<object?> BindComplexAsync(ParameterInfo p, HttpRequest request)
    {
        var body = await request.ReadBodyAsync();
        if (string.IsNullOrWhiteSpace(body))
            throw new ValidationException([$"body برای «{p.Name}» خالی است"]);

        object? model;
        try
        {
            model = JsonSerializer.Deserialize(body, p.ParameterType, JsonOpts);
        }
        catch (JsonException ex)
        {
            throw new ValidationException([$"JSON نامعتبر: {ex.Message}"]);
        }

        if (model is null)
            throw new ValidationException([$"body برای «{p.Name}» قابل خواندن نیست"]);

        // اعتبارسنجی با validation attributes
        var errors = Validator.ValidateObject(model);
        if (errors.Count > 0)
            throw new ValidationException(errors);

        return model;
    }

    private static readonly JsonSerializerOptions JsonOpts = new()
    {
        PropertyNameCaseInsensitive = true,                  // {"Title":..} == {"title":..}
        Encoder = System.Text.Encodings.Web.JavaScriptEncoder.UnsafeRelaxedJsonEscaping,
    };
}

/// <summary>
/// اعتبارسنجی مدل با attribute ها: [Required]/[MaxLength]/[MinLength]/[Range].
/// هر پراپرتیِ public writable بررسی می‌شود.
/// </summary>
public static class Validator
{
    public static List<string> ValidateObject(object model)
    {
        var errors = new List<string>();

        foreach (var prop in model.GetType().GetProperties(BindingFlags.Public | BindingFlags.Instance))
        {
            var value = prop.GetValue(model);

            foreach (var attr in prop.GetCustomAttributes<Attribute>(inherit: true))
            {
                switch (attr)
                {
                    case RequiredAttribute req when IsMissing(value):
                        errors.Add(req.ErrorOr($"فیلد {prop.Name} الزامی است"));
                        break;

                    case MaxLengthAttribute max when value is string s && s.Length > max.Length:
                        errors.Add(max.ErrorOr($"فیلد {prop.Name} حداکثر {max.Length} کاراکتر"));
                        break;

                    case MinLengthAttribute min when value is string s2 && s2.Length < min.Length:
                        errors.Add(min.ErrorOr($"فیلد {prop.Name} حداقل {min.Length} کاراکتر"));
                        break;

                    case RangeAttribute rng when value is IComparable cmp:
                        var lo = rng.Min.CompareTo(cmp);      // min <= value → >= 0
                        var hi = rng.Max.CompareTo(cmp);      // max >= value → >= 0
                        if (lo > 0 || hi < 0)
                            errors.Add(rng.ErrorOr($"فیلد {prop.Name} باید بین {rng.Min} و {rng.Max} باشد"));
                        break;
                }
            }
        }

        return errors;
    }

    private static bool IsMissing(object? v) => v is null ||
        (v is string s && string.IsNullOrWhiteSpace(s)) ||
        (v is Guid g && g == Guid.Empty);
}
