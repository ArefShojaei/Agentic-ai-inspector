// Framework/ViewEngine.cs — ViewEngine اختصاصی: Razor-lite با layout و @model و foreach

using System.Reflection;
using System.Text;
using System.Text.RegularExpressions;

namespace MiniMvc.Framework;

/// <summary>
/// موتور view شبیه Razor اما بسیار کوچک (Razor-lite):
///
///   @layout Shared/Layout        → directive (خط کامل نادیده گرفته می‌شود)
///   @model SomeType               → directive اطلاعاتی
///   @Model.Title                  → مقدار پراپرتی (HTML-escaped)
///   @Model.Posts.Count            → مسیر نقطه‌ای
///   @@                            → literal «@»
///   @{ ... code ... }             → بلوک کد: RenderBody()، var x = Model.Y;
///   @foreach (var x in Model.Items) { ... @x.Name ... } → تکرار
///
/// اجرا «تفسیری» است (بدون کامپایل runtime با Roslyn): قالب به قطعات
/// text/expression/code پارس و با reflection روی مدل اجرا می‌شود —
/// الگوی آموزشی برای فهمِ اینکه Razor واقعاً چه می‌کند.
/// </summary>
public sealed partial class ViewEngine
{
    private readonly string _viewsRoot;

    public ViewEngine(string viewsRoot) => _viewsRoot = viewsRoot;

    /// <summary>رندر view با مدل strongly-typed و layout خودکار (thread-safe با lock).</summary>
    public string RenderView(string viewName, object? model)
    {
        lock (_renderLock)     // _locals مشترک است — رندر هم‌زمان نباشد
        {
            var path = FindView(viewName);
            if (path is null)
                throw new FileNotFoundException($"view «{viewName}» در {_viewsRoot} پیدا نشد");

            var template = File.ReadAllText(path);
            var body = RenderTemplate(template, model);

            // layout الگوی Razor: اول view رندر می‌شود، بعد داخل RenderBody() جای layout می‌نشیند
            var layoutDirective = LayoutDirective().Match(template);
            if (layoutDirective.Success)
            {
                var layoutPath = FindView(layoutDirective.Groups[1].Value);
                if (layoutPath is not null)
                {
                    var layoutTemplate = File.ReadAllText(layoutPath);
                    return RenderTemplate(layoutTemplate, model, body);
                }
            }
            return body;
        }
    }

    private readonly object _renderLock = new();

    private string? FindView(string name)
    {
        var candidates = new[]
        {
            Path.Combine(_viewsRoot, name),
            Path.Combine(_viewsRoot, name + ".cshtml"),
            Path.Combine(_viewsRoot, name + ".view"),
        };
        return candidates.FirstOrDefault(File.Exists);
    }

    // ═══ مرحلهٔ ۱: parse تِمپلیت به قطعات text/code/expression ═══

    [GeneratedRegex(@"@model\s+([\w<>,\.\s]+)")]
    private static partial Regex ModelDirective();

    [GeneratedRegex(@"@layout\s+([\w\-\./]+)")]
    private static partial Regex LayoutDirective();

    /// <summary>ترجمه و اجرای قالب Razor-lite (تفسیری، بدون کامپایل runtime).</summary>
    internal string RenderTemplate(string template, object? model, string? renderBody = null)
    {
        var output = new StringBuilder();
        var pos = 0;

        while (pos < template.Length)
        {
            // متن HTML خام تا علامت @
            var at = template.IndexOf('@', pos);
            if (at < 0) { output.Append(template[pos..]); break; }

            // @@ → literal @
            if (at + 1 < template.Length && template[at + 1] == '@')
            {
                output.Append(template[pos..at]).Append('@');
                pos = at + 2;
                continue;
            }

            output.Append(template[pos..at]);

            // @{ ... } بلوک کد تفسیری
            if (at + 1 < template.Length && template[at + 1] == '{')
            {
                var depth = 1;
                var scan = at + 2;
                while (scan < template.Length && depth > 0)
                {
                    if (template[scan] == '{') depth++;
                    else if (template[scan] == '}') depth--;
                    scan++;
                }
                var code = template[(at + 2)..(scan - 1)];
                RunCodeBlock(code, model, output, renderBody);
                pos = scan;
                continue;
            }

            // @model / @layout directives → کل خط نادیده گرفته می‌شود
            if (template[at..].StartsWith("@model ") || template[at..].StartsWith("@layout ") || template[at..].StartsWith("@model\n") || template[at..].StartsWith("@layout\n"))
            {
                var eol = template.IndexOf('\n', at);
                pos = eol < 0 ? template.Length : eol + 1;
                continue;
            }

            // @foreach (var x in Model.X) { ... }  → تکرار ساخت‌یافته
            var m = ForeachRegex().Match(template[at..]);
            if (m.Success)
            {
                pos = RunForeach(template, at, m, model, output);
                continue;
            }

            // @Model.Prop.Path → expression
            var em = ExprRegex().Match(template[at..]);
            if (em.Success)
            {
                output.Append(EscapeValue(Evaluate(em.Groups[1].Value, model)));
                pos = at + em.Length;
                continue;
            }

            // @item — نام تکی (متغیر محلی از foreach)
            var vm = SimpleNameRegex().Match(template[at..]);
            if (vm.Success)
            {
                output.Append(EscapeValue(Evaluate(vm.Groups[1].Value, model)));
                pos = at + vm.Length;
                continue;
            }

            // @ غیرقابل شناسایی → literal
            output.Append('@');
            pos = at + 1;
        }

        return output.ToString();
    }

    // ── اجرای بلوک کد @{ ... }: فقط var/if/foreach ساده ──
    private void RunCodeBlock(string code, object? model, StringBuilder output, string? renderBody)
    {
        var lines = code.Split('\n');
        foreach (var rawLine in lines)
        {
            var line = rawLine.Trim();
            if (line.Length == 0 || line.StartsWith("//")) continue;

            if (line.StartsWith("RenderBody()"))
            {
                output.Append(renderBody ?? "");
                continue;
            }

            if (line.StartsWith("var "))
            {
                // var x = Model.Y;  → ذخیره در متغیرهای محلی
                var assign = Regex.Match(line, @"var\s+(\w+)\s*=\s*(.+?);");
                if (assign.Success)
                {
                    var name = assign.Groups[1].Value;
                    var value = Evaluate(assign.Groups[2].Value, model);
                    _locals[name] = value;
                }
                continue;
            }

            // fallback: عبارت منفرد مثل Model.X
            var em = Regex.Match(line, @"^(Model\.[\w\.]+|\w+)$");
            if (em.Success)
            {
                output.Append(EscapeValue(Evaluate(em.Groups[1].Value, model)));
            }
        }
    }

    private readonly Dictionary<string, object?> _locals = [];

    // ── اجرای @foreach ──
    private int RunForeach(string template, int at, Match m, object? model, StringBuilder output)
    {
        // پیداکردن { متعادل بعد از سرِ foreach
        var open = template.IndexOf('{', at + m.Length - 1);
        var depth = 1;
        var scan = open + 1;
        while (scan < template.Length && depth > 0)
        {
            if (template[scan] == '{') depth++;
            else if (template[scan] == '}') depth--;
            scan++;
        }
        var body = template[(open + 1)..(scan - 1)];

        var varName = m.Groups[2].Value;                     // متغیر حلقه
        var collection = Evaluate(m.Groups[3].Value, model); // قابل شمارش

        if (collection is IEnumerable<object?> items)   // string در الگو نمی‌آید چون IEnumerable<object> نیست
        {
            foreach (var item in items)
            {
                _locals[varName] = item;
                output.Append(RenderTemplate(body, model, null));
            }
            _locals.Remove(varName);
        }

        return scan;
    }

    // ── ارزیابی expression: Model.A.B، متغیر محلی، یا ترکیبی مثل post.Id ──
    private object? Evaluate(string expr, object? model)
    {
        expr = expr.Trim().TrimEnd(';');
        var parts = expr.Split('.');

        // شروع با متغیر محلی؟ (post.Id → local["post"].Id)
        object? current;
        int start;

        if (_locals.TryGetValue(parts[0], out var local))
        {
            current = local;
            start = 1;
        }
        else
        {
            current = model;
            start = 0;
        }

        for (int i = start; i < parts.Length; i++)
        {
            var part = parts[i];
            if (part == "Model") continue;               // Model.x → ریشه

            if (current is null) return null;

            var prop = current.GetType().GetProperty(part,
                BindingFlags.Public | BindingFlags.Instance | BindingFlags.IgnoreCase);
            current = prop?.GetValue(current);
        }
        return current;
    }

    private static string EscapeValue(object? v)
    {
        var s = v?.ToString() ?? "";
        return s.Replace("&", "&amp;").Replace("<", "&lt;").Replace(">", "&gt;").Replace("\"", "&quot;");
    }

    [GeneratedRegex(@"\A@foreach\s*\(\s*(var)\s+(\w+)\s+in\s+(.+?)\s*\)")]
    private static partial Regex ForeachRegex();

    [GeneratedRegex(@"\A@((?:Model\.)?[\w][\w\.]*)")]
    private static partial Regex ExprRegex();

    [GeneratedRegex(@"\A@(\w+)")]
    private static partial Regex SimpleNameRegex();
}
